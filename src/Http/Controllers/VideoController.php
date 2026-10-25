<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\AiStudioLog;
use Concept24\NovaAiStudio\Models\VideoJob;
use Concept24\NovaAiStudio\Support\BrandProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VideoController extends AiStudioController
{
    /**
     * List the current user's video jobs (newest first).
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();

        $jobs = VideoJob::query()
            ->forUser($user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'jobs'    => $jobs,
        ]);
    }

    /**
     * Submit a video generation request to OpenRouter.
     */
    public function generate(Request $request): JsonResponse
    {
        $allowedModels = collect(config('nova-ai-studio.video_generation.models', []));
        $modelConfig   = $allowedModels->firstWhere('id', $request->input('model'));

        if (! $modelConfig) {
            return response()->json(['success' => false, 'message' => 'Invalid model'], 422);
        }

        $prompt = mb_substr(strip_tags($request->input('prompt', '')), 0, 1000);
        if (empty($prompt)) {
            return response()->json(['success' => false, 'message' => 'Prompt is required'], 422);
        }

        $duration    = $request->input('duration');
        $resolution  = $request->input('resolution');
        $aspectRatio = $request->input('aspect_ratio');

        if ($duration && ! in_array((int) $duration, $modelConfig['durations'] ?? [])) {
            return response()->json(['success' => false, 'message' => 'Invalid duration for this model'], 422);
        }

        if ($resolution && ! in_array($resolution, $modelConfig['resolutions'] ?? [])) {
            return response()->json(['success' => false, 'message' => 'Invalid resolution for this model'], 422);
        }

        if ($aspectRatio && ! in_array($aspectRatio, $modelConfig['aspect_ratios'] ?? [])) {
            return response()->json(['success' => false, 'message' => 'Invalid aspect ratio for this model'], 422);
        }

        $generateAudio = (bool) $request->input('generate_audio', false);

        // Build the OpenRouter payload
        $payload = [
            'model'  => $modelConfig['id'],
            'prompt' => BrandProfile::appendTo($prompt, BrandProfile::VIDEO),
        ];

        if ($duration) {
            $payload['duration'] = (int) $duration;
        }

        if ($resolution) {
            $payload['resolution'] = $resolution;
        }

        if ($aspectRatio) {
            $payload['aspect_ratio'] = $aspectRatio;
        }

        if ($generateAudio && ($modelConfig['supports_audio'] ?? false)) {
            $payload['generate_audio'] = true;
        }

        if ($request->filled('seed')) {
            $payload['seed'] = (int) $request->input('seed');
        }

        // Input references (image-to-video)
        $maxRefs         = $modelConfig['max_input_references'] ?? 0;
        $inputReferences = [];

        if ($maxRefs > 0 && $request->has('input_references')) {
            $refs = array_slice((array) $request->input('input_references', []), 0, $maxRefs);
            foreach ($refs as $ref) {
                if (is_string($ref) && (str_starts_with($ref, 'data:image/') || str_starts_with($ref, 'https://'))) {
                    $inputReferences[] = [
                        'type'      => 'image_url',
                        'image_url' => ['url' => $ref],
                    ];
                }
            }

            if (! empty($inputReferences)) {
                $payload['input_references'] = $inputReferences;
            }
        }

        try {
            $timeout  = config('nova-ai-studio.video_generation.timeout', 30);
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout($timeout)
                ->post('https://openrouter.ai/api/alpha/videos', $payload);

            if (! $response->successful()) {
                $errorMessage = $response->json('error.message')
                    ?? $response->json('error')
                    ?? 'OpenRouter API request failed: '.$response->status();

                throw new \RuntimeException(is_string($errorMessage) ? $errorMessage : json_encode($errorMessage));
            }

            $jobId = $response->json('id');
            if (empty($jobId)) {
                throw new \RuntimeException('OpenRouter did not return a job ID.');
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }

        $user = auth()->user();

        $videoJob = VideoJob::create([
            'user_id'            => $user?->id,
            'user_email'         => $user?->email,
            'openrouter_job_id'  => $jobId,
            'model'              => $modelConfig['id'],
            'prompt'             => $prompt,
            'status'             => $response->json('status', 'pending'),
            'duration'           => $duration ? (int) $duration : null,
            'resolution'         => $resolution ?: null,
            'aspect_ratio'       => $aspectRatio ?: null,
            'generate_audio'     => $generateAudio,
        ]);

        $this->logUsage(AiStudioLog::ACTION_VIDEO_GENERATION, $modelConfig['id'], null);

        return response()->json([
            'success' => true,
            'job'     => $videoJob,
        ]);
    }

    /**
     * Poll OpenRouter for the status of a video generation job.
     */
    public function status(string $jobId): JsonResponse
    {
        $user     = auth()->user();
        $videoJob = VideoJob::query()
            ->forUser($user->id)
            ->where('openrouter_job_id', $jobId)
            ->first();

        if (! $videoJob) {
            return response()->json(['success' => false, 'message' => 'Job not found'], 404);
        }

        // If already in a terminal state, return from DB without calling OpenRouter
        if (in_array($videoJob->status, ['completed', 'failed', 'cancelled', 'expired'])) {
            return response()->json([
                'success' => true,
                'job'     => $videoJob,
            ]);
        }

        try {
            $timeout  = config('nova-ai-studio.video_generation.timeout', 30);
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout($timeout)
                ->get("https://openrouter.ai/api/alpha/videos/{$jobId}");

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter status check failed: '.$response->status());
            }

            $data      = $response->json();
            $newStatus = $data['status'] ?? $videoJob->status;

            $updates = ['status' => $newStatus];

            if ($newStatus === 'completed') {
                $urls = $data['unsigned_urls'] ?? [];
                if (! empty($urls)) {
                    $updates['video_url'] = $urls[0];
                }

                $cost = $data['usage']['cost'] ?? null;
                if (is_numeric($cost)) {
                    $updates['cost'] = round((float) $cost, 8);
                }
            }

            if ($newStatus === 'failed') {
                $updates['error'] = $data['error'] ?? 'Unknown error';
            }

            $videoJob->update($updates);

            // If completed, update the AiStudioLog cost and refresh credits
            if ($newStatus === 'completed' && isset($updates['cost'])) {
                $this->updateVideoLogCost($videoJob->model, $updates['cost']);
                $this->invalidateCreditsCache();
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => true,
                'job'     => $videoJob,
                'warning' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'job'     => $videoJob->fresh(),
        ]);
    }

    /**
     * Proxy-download the video content from OpenRouter.
     */
    public function download(string $jobId): StreamedResponse|JsonResponse
    {
        $user     = auth()->user();
        $videoJob = VideoJob::query()
            ->forUser($user->id)
            ->where('openrouter_job_id', $jobId)
            ->where('status', 'completed')
            ->first();

        if (! $videoJob) {
            return response()->json(['success' => false, 'message' => 'Job not found or not completed'], 404);
        }

        $url      = "https://openrouter.ai/api/alpha/videos/{$jobId}/content?index=0";
        $apiKey   = config('nova-ai-studio.openrouter_api_key');
        $filename = "video-{$jobId}.mp4";

        return response()->streamDownload(function () use ($url, $apiKey) {
            $response = Http::withToken($apiKey)
                ->timeout(300)
                ->withOptions(['stream' => true])
                ->get($url);

            if ($response->successful()) {
                echo $response->body();
            }
        }, $filename, [
            'Content-Type' => 'video/mp4',
        ]);
    }

    /**
     * Delete a video job belonging to the current user.
     */
    public function destroy(string $jobId): JsonResponse
    {
        $user = auth()->user();

        $videoJob = VideoJob::query()
            ->forUser($user->id)
            ->where('openrouter_job_id', $jobId)
            ->first();

        if (! $videoJob) {
            return response()->json(['success' => false, 'message' => 'Job not found'], 404);
        }

        $videoJob->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Delete all video jobs belonging to the current user.
     */
    public function destroyAll(): JsonResponse
    {
        $user = auth()->user();

        VideoJob::query()->forUser($user->id)->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Update the most recent video generation log entry with the final cost.
     */
    private function updateVideoLogCost(string $model, float $cost): void
    {
        try {
            AiStudioLog::query()
                ->where('action_type', AiStudioLog::ACTION_VIDEO_GENERATION)
                ->where('model_llm', $model)
                ->where('cost', 0)
                ->orderByDesc('created_at')
                ->limit(1)
                ->update(['cost' => $cost]);
        } catch (\Throwable) {
            // Non-critical
        }
    }
}