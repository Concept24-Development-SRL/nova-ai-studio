<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\AiStudioLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VisionController extends AiStudioController
{
    /**
     * Analyze an uploaded image using a vision-capable model via OpenRouter.
     * Accepts a base64 data URL only (standalone — no media gallery dependency).
     */
    public function analyze(Request $request): JsonResponse
    {
        set_time_limit(0);

        $allowedModels = $this->getAllowedVisionModelIds();
        $model         = $request->input('model', '');

        if (! in_array($model, $allowedModels)) {
            return response()->json(['success' => false, 'message' => 'Invalid model'], 422);
        }

        $imageDataUrl = $request->input('image', '');

        if (empty($imageDataUrl) || ! str_starts_with($imageDataUrl, 'data:image/')) {
            return response()->json(['success' => false, 'message' => 'Imaginea este obligatorie'], 422);
        }

        if (strlen($imageDataUrl) > 14_000_000) {
            return response()->json(['success' => false, 'message' => 'Imaginea este prea mare (max ~10MB)'], 422);
        }

        $prompt = mb_substr(strip_tags($request->input('prompt', '')), 0, 1000);
        if (empty($prompt)) {
            $prompt = 'Descrie imaginea in detaliu. Concentreaza-te pe detaliile tehnice, forma, culoare, materiale vizibile, caracteristici estetice și orice detalii relevante. Nu formata descrierea in HTML sau Markdown.';
        }

        $defaultMaxTokens = config('nova-ai-studio.vision_models.max_completion_tokens', 1000);
        $maxTokens        = min(max((int) $request->input('max_tokens', $defaultMaxTokens), 100), 4000);

        try {
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout(config('nova-ai-studio.timeout_text', 30))
                ->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model'    => $model,
                    'messages' => [
                        [
                            'role'    => 'user',
                            'content' => [
                                ['type' => 'text',      'text'      => $prompt],
                                ['type' => 'image_url', 'image_url' => ['url' => $imageDataUrl]],
                            ],
                        ],
                    ],
                    'max_completion_tokens' => $maxTokens,
                    'temperature'           => 0.3,
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $analysis = trim($response->json('choices.0.message.content', ''));
            $cost     = $this->extractCost($response);

            if (empty($analysis)) {
                throw new \RuntimeException('Modelul nu a returnat nicio descriere.');
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }

        $this->logUsage(AiStudioLog::ACTION_VISION_ANALYSIS, $model, $cost ?? null);
        $this->invalidateCreditsCache();

        return response()->json([
            'success'  => true,
            'analysis' => $analysis,
            'cost'     => $cost ?? null,
        ]);
    }
}
