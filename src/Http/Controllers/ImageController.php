<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ImageController extends AiStudioController
{
    /**
     * Generate an image using OpenRouter (Google Gemini or OpenAI GPT).
     */
    public function generate(Request $request): JsonResponse
    {
        $allowedIds = $this->getAllowedImageModelIds();
        $model      = $request->input('model', '');

        if (! in_array($model, $allowedIds)) {
            return response()->json(['success' => false, 'message' => 'Invalid model'], 422);
        }

        $prompt = mb_substr(strip_tags($request->input('prompt', '')), 0, 1000);
        if (empty($prompt)) {
            return response()->json(['success' => false, 'message' => 'Prompt is required'], 422);
        }

        $allowedAspectRatios = config('nova-ai-studio.image_generation.aspect_ratios', []);
        $allowedSizes        = config('nova-ai-studio.image_generation.sizes', []);

        $aspectRatio = $request->input('aspect_ratio', '');
        if ($aspectRatio && ! in_array($aspectRatio, $allowedAspectRatios)) {
            return response()->json(['success' => false, 'message' => 'Invalid aspect ratio'], 422);
        }

        $imageSize = $request->input('image_size', '');
        if ($imageSize && ! in_array($imageSize, $allowedSizes)) {
            return response()->json(['success' => false, 'message' => 'Invalid image size'], 422);
        }

        $modelData  = collect($this->getAllowedImageModels())->firstWhere('id', $model);
        $modalities = in_array('text', $modelData['modalities'] ?? [])
            ? ['image', 'text']
            : ['image'];

        $sourceImage = $request->input('source_image');
        if (! empty($sourceImage) && str_starts_with($sourceImage, 'data:image/')) {
            $messageContent = [
                ['type' => 'image_url', 'image_url' => ['url' => $sourceImage]],
                ['type' => 'text',      'text'      => $prompt],
            ];
        } else {
            $messageContent = $prompt;
        }

        $payload = [
            'model'      => $model,
            'messages'   => [['role' => 'user', 'content' => $messageContent]],
            'modalities' => $modalities,
        ];

        $imageConfig = array_filter([
            'aspect_ratio' => $aspectRatio ?: null,
            'image_size'   => $imageSize ?: null,
        ]);

        if (! empty($imageConfig)) {
            $payload['image_generation'] = $imageConfig;
        }

        try {
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout(config('nova-ai-studio.timeout_image', 180))
                ->post('https://openrouter.ai/api/v1/chat/completions', $payload);

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $content = $response->json('choices.0.message.content');
            $cost    = $this->extractCost($response);

            $imageUrl = null;

            if (is_string($content) && str_starts_with($content, 'data:image/')) {
                $imageUrl = $content;
            } elseif (is_array($content)) {
                foreach ($content as $block) {
                    if (($block['type'] ?? '') === 'image_url') {
                        $imageUrl = $block['image_url']['url'] ?? null;
                        break;
                    }
                }
            }

            if (empty($imageUrl)) {
                throw new \RuntimeException('Modelul nu a returnat nicio imagine.');
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }

        $this->invalidateCreditsCache();

        return response()->json([
            'success'   => true,
            'image_url' => $imageUrl,
            'cost'      => $cost ?? null,
        ]);
    }
}
