<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\AiStudioLog;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AiStudioController
{
    /**
     * Check if the API key is configured and valid.
     */
    public function getStatus(): JsonResponse
    {
        $apiKey = config('nova-ai-studio.openrouter_api_key');

        if (empty($apiKey)) {
            return response()->json([
                'success' => true,
                'status'  => 'missing',
                'message' => 'OPENROUTER_API_KEY is not configured. Add it to your .env file.',
            ]);
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(10)
                ->get('https://openrouter.ai/api/v1/credits');

            if (! $response->successful()) {
                return response()->json([
                    'success' => true,
                    'status'  => 'invalid',
                    'message' => 'OPENROUTER_API_KEY is invalid or the API returned an error (HTTP '.$response->status().').',
                ]);
            }

            return response()->json([
                'success' => true,
                'status'  => 'ok',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => true,
                'status'  => 'error',
                'message' => 'Could not connect to OpenRouter API: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Fetch filtered text models from OpenRouter API.
     */
    public function getModels(): JsonResponse
    {
        try {
            $models = $this->fetchFilteredModels();

            return response()->json([
                'success' => true,
                'models'  => $models,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fetch and filter text models from OpenRouter, cached for 1 hour.
     *
     * @return array<string, array<int, array{id: string, name: string}>>
     */
    protected function fetchFilteredModels(): array
    {
        return Cache::remember('nova_ai_studio_models', 3600, function () {
            $apiKey = config('nova-ai-studio.openrouter_api_key');

            if (empty($apiKey)) {
                throw new \RuntimeException('OPENROUTER_API_KEY is not configured.');
            }

            $response = Http::withToken($apiKey)
                ->timeout(config('nova-ai-studio.timeout_text', 30))
                ->get('https://openrouter.ai/api/v1/models');

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $allModels = $response->json('data', []);

            $allowedProviders = config('nova-ai-studio.text_models.providers', []);
            $providerOrder    = array_flip($allowedProviders);

            $filtered = collect($allModels)
                ->filter(function (array $model) use ($allowedProviders) {
                    $outputModalities = data_get($model, 'architecture.output_modalities', []);
                    if ($outputModalities !== ['text']) {
                        return false;
                    }

                    $id       = $model['id']         ?? '';
                    $provider = explode('/', $id)[0] ?? '';

                    return in_array($provider, $allowedProviders);
                })
                ->sortByDesc('created')
                ->groupBy(fn (array $model) => explode('/', $model['id'])[0])
                ->map(fn ($group, $provider) => $this->selectModelsForProvider($provider, $group))
                ->sortBy(fn ($models, $provider) => $providerOrder[$provider] ?? 99)
                ->all();

            return $filtered;
        });
    }

    /**
     * Select models per provider by picking the latest model from each defined family.
     *
     * @param  Collection<int, array<string, mixed>>  $models
     * @return array<int, array{id: string, name: string}>
     */
    private function selectModelsForProvider(string $provider, Collection $models): array
    {
        $families = config('nova-ai-studio.text_models.families.'.$provider, []);
        $selected = [];

        foreach ($families as $family) {
            $match = $models->first(fn ($m) => $this->modelBelongsToFamily($provider, $m['id'], $family));

            if ($match) {
                $selected[] = [
                    'id'   => $match['id'],
                    'name' => $match['name'].$this->formatPricing($match['pricing'] ?? null),
                    'cost' => (float) ($match['pricing']['prompt'] ?? 0),
                ];
            }
        }

        usort($selected, fn ($a, $b) => $b['cost'] <=> $a['cost']);

        return array_map(fn ($m) => ['id' => $m['id'], 'name' => $m['name']], $selected);
    }

    /**
     * Determine if a model ID belongs to a given family for a provider.
     */
    private function modelBelongsToFamily(string $provider, string $id, string $family): bool
    {
        $id = strtolower($id);

        return match ($provider) {
            'openai' => match ($family) {
                'mini'     => str_contains($id, 'gpt-') && str_contains($id, 'mini') && ! str_contains($id, 'audio'),
                'standard' => str_contains($id, 'gpt-') && ! str_contains($id, 'mini')
                                                        && ! str_contains($id, 'nano') && ! str_contains($id, 'pro')
                                                        && ! str_contains($id, 'codex') && ! str_contains($id, 'chat')
                                                        && ! str_contains($id, 'preview') && ! str_contains($id, 'instruct')
                                                        && ! str_contains($id, 'audio') && ! str_contains($id, 'realtime'),
                default => false,
            },
            'google' => match ($family) {
                'flash-lite-preview' => str_contains($id, 'flash') && str_contains($id, 'lite') && str_contains($id, 'preview'),
                'flash-preview'      => str_contains($id, 'flash') && str_contains($id, 'preview') && ! str_contains($id, 'lite'),
                'pro-preview'        => str_contains($id, 'pro')   && str_contains($id, 'preview') && ! str_contains($id, 'flash') && ! str_contains($id, 'custom') && ! str_contains($id, 'tool'),
                default              => false,
            },
            'anthropic'  => str_contains($id, $family),
            'perplexity' => match ($family) {
                'sonar-base'          => str_contains($id, 'sonar') && ! str_contains($id, 'pro') && ! str_contains($id, 'deep') && ! str_contains($id, 'research') && ! str_contains($id, 'search') && ! str_contains($id, 'reasoning'),
                'sonar-pro'           => str_contains($id, 'sonar') && str_contains($id, 'pro') && ! str_contains($id, 'deep') && ! str_contains($id, 'research') && ! str_contains($id, 'search'),
                'sonar-deep-research' => str_contains($id, 'sonar') && (str_contains($id, 'deep') || str_contains($id, 'research')),
                'sonar-pro-search'    => str_contains($id, 'sonar') && str_contains($id, 'pro') && str_contains($id, 'search'),
                default               => false,
            },
            'x-ai'  => match ($family) {
                'grok-fast' => str_contains($id, 'grok') && str_contains($id, 'fast') && ! str_contains($id, 'mini'),
                default     => false,
            },
            default => false,
        };
    }

    /**
     * Format pricing into a human-readable string: " ($5.00 / $15.00 per 1M)".
     *
     * @param  array<string, string>|null  $pricing
     */
    protected function formatPricing(?array $pricing): string
    {
        if (empty($pricing)) {
            return '';
        }

        $prompt     = isset($pricing['prompt']) ? round((float) $pricing['prompt'] * 1_000_000, 2) : null;
        $completion = isset($pricing['completion']) ? round((float) $pricing['completion'] * 1_000_000, 2) : null;

        if ($prompt === null && $completion === null) {
            return '';
        }

        $promptStr     = $prompt     !== null ? '$'.number_format($prompt, 2) : '?';
        $completionStr = $completion !== null ? '$'.number_format($completion, 2) : '?';

        return " ({$promptStr} / {$completionStr} per 1M)";
    }

    /**
     * Get flat list of allowed text model IDs.
     *
     * @return string[]
     */
    protected function getAllowedModelIds(): array
    {
        try {
            return collect($this->fetchFilteredModels())->flatten(1)->pluck('id')->all();
        } catch (\Exception) {
            return [];
        }
    }

    /**
     * Fetch vision-capable models from OpenRouter.
     */
    public function getVisionModels(): JsonResponse
    {
        try {
            $models = $this->fetchFilteredVisionModels();

            return response()->json([
                'success' => true,
                'models'  => $models,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fetch and filter vision models from OpenRouter, cached for 1 hour.
     *
     * @return array<string, array<int, array{id: string, name: string}>>
     */
    protected function fetchFilteredVisionModels(): array
    {
        return Cache::remember('nova_ai_studio_vision_models', 3600, function () {
            $apiKey = config('nova-ai-studio.openrouter_api_key');

            if (empty($apiKey)) {
                throw new \RuntimeException('OPENROUTER_API_KEY is not configured.');
            }

            $response = Http::withToken($apiKey)
                ->timeout(config('nova-ai-studio.timeout_text', 30))
                ->get('https://openrouter.ai/api/v1/models?input_modalities=image&output_modalities=text');

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $allModels       = $response->json('data', []);
            $visionProviders = config('nova-ai-studio.vision_models.providers', []);
            $providerOrder   = array_flip($visionProviders);

            return collect($allModels)
                ->filter(function (array $model) use ($visionProviders) {
                    $id       = $model['id']         ?? '';
                    $provider = explode('/', $id)[0] ?? '';

                    return in_array($provider, $visionProviders);
                })
                ->sortByDesc('created')
                ->groupBy(fn (array $model) => explode('/', $model['id'])[0])
                ->map(fn ($group, $provider) => $this->selectVisionModelsForProvider($provider, $group))
                ->filter(fn (array $models) => ! empty($models))
                ->sortBy(fn ($models, $provider) => $providerOrder[$provider] ?? 99)
                ->all();
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $models
     * @return array<int, array{id: string, name: string}>
     */
    private function selectVisionModelsForProvider(string $provider, Collection $models): array
    {
        $families = config('nova-ai-studio.vision_models.families.'.$provider, []);
        $selected = [];

        foreach ($families as $family) {
            $match = $models->first(fn ($m) => $this->modelBelongsToVisionFamily($provider, $m['id'], $family));

            if ($match) {
                $selected[] = [
                    'id'   => $match['id'],
                    'name' => $match['name'].$this->formatPricing($match['pricing'] ?? null),
                    'cost' => (float) ($match['pricing']['prompt'] ?? 0),
                ];
            }
        }

        usort($selected, fn ($a, $b) => $b['cost'] <=> $a['cost']);

        return array_map(fn ($m) => ['id' => $m['id'], 'name' => $m['name']], $selected);
    }

    private function modelBelongsToVisionFamily(string $provider, string $id, string $family): bool
    {
        $id = strtolower($id);

        return match ($provider) {
            'google' => match ($family) {
                'gemini-flash-preview' => str_contains($id, 'flash') && str_contains($id, 'preview') && ! str_contains($id, 'image') && ! str_contains($id, 'lite') && ! str_contains($id, 'nano'),
                default                => false,
            },
            'openai' => match ($family) {
                'gpt-full' => str_contains($id, 'gpt') && ! str_contains($id, 'mini') && ! str_contains($id, 'nano') && ! str_contains($id, 'pro') && ! str_contains($id, 'instruct') && ! str_contains($id, 'realtime') && ! str_contains($id, 'audio'),
                default    => false,
            },
            'x-ai' => match ($family) {
                'grok-fast' => str_contains($id, 'grok') && str_contains($id, 'fast'),
                default     => false,
            },
            'anthropic' => match ($family) {
                'claude-sonnet' => str_contains($id, 'claude') && str_contains($id, 'sonnet'),
                'claude-opus'   => str_contains($id, 'claude') && str_contains($id, 'opus'),
                default         => false,
            },
            default => false,
        };
    }

    /**
     * @return string[]
     */
    protected function getAllowedVisionModelIds(): array
    {
        try {
            return collect($this->fetchFilteredVisionModels())->flatten(1)->pluck('id')->all();
        } catch (\Exception) {
            return [];
        }
    }

    protected function getDefaultVisionModel(): string
    {
        $preferred = config('nova-ai-studio.vision_models.default_model', 'google/gemini-3-flash-preview');

        try {
            $allIds = $this->getAllowedVisionModelIds();

            if (in_array($preferred, $allIds)) {
                return $preferred;
            }

            if (! empty($allIds)) {
                return $allIds[0];
            }
        } catch (\Exception) {
        }

        return $preferred;
    }

    /**
     * Return video generation models from config (hardcoded, no API call).
     */
    public function getVideoModels(): JsonResponse
    {
        $models = config('nova-ai-studio.video_generation.models', []);

        return response()->json([
            'success' => true,
            'models'  => $models,
        ]);
    }

    /**
     * Fetch image generation models from OpenRouter.
     */
    public function getImageModels(): JsonResponse
    {
        try {
            $models = $this->fetchFilteredImageModels();

            return response()->json([
                'success'       => true,
                'models'        => $models,
                'aspect_ratios' => config('nova-ai-studio.image_generation.aspect_ratios', []),
                'sizes'         => config('nova-ai-studio.image_generation.sizes', []),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @return array<int, array{id: string, name: string, modalities: string[]}>
     */
    protected function fetchFilteredImageModels(): array
    {
        return Cache::remember('nova_ai_studio_image_models', 3600, function () {
            $apiKey = config('nova-ai-studio.openrouter_api_key');

            if (empty($apiKey)) {
                throw new \RuntimeException('OPENROUTER_API_KEY is not configured.');
            }

            $response = Http::withToken($apiKey)
                ->timeout(config('nova-ai-studio.timeout_text', 30))
                ->get('https://openrouter.ai/api/v1/models?output_modalities=image');

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $allModels        = $response->json('data', []);
            $imageProviders   = config('nova-ai-studio.image_generation.providers', ['google', 'openai']);
            $openaiIdContains = config('nova-ai-studio.image_generation.openai_id_contains', 'gpt');
            $providerPriority = config('nova-ai-studio.image_generation.provider_priority', ['google' => 0, 'openai' => 1]);

            return collect($allModels)
                ->filter(function (array $model) use ($imageProviders, $openaiIdContains) {
                    $outputModalities = data_get($model, 'architecture.output_modalities', []);
                    $id               = $model['id']         ?? '';
                    $provider         = explode('/', $id)[0] ?? '';

                    if (! in_array('image', $outputModalities)) {
                        return false;
                    }

                    if (! in_array($provider, $imageProviders)) {
                        return false;
                    }

                    if ($provider === 'openai' && ! str_contains($id, $openaiIdContains)) {
                        return false;
                    }

                    return true;
                })
                ->sortByDesc('created')
                ->sortBy(function (array $model) use ($providerPriority) {
                    $provider = explode('/', $model['id'] ?? '')[0] ?? '';

                    return ($providerPriority[$provider] ?? 99).'_'.$provider;
                })
                ->values()
                ->map(function (array $model) {
                    $id              = $model['id'];
                    $defaultMax      = (int) config('nova-ai-studio.image_generation.max_source_images.default', 3);
                    $perModel        = (array) config('nova-ai-studio.image_generation.max_source_images.per_model', []);
                    $maxSourceImages = (int) ($perModel[$id] ?? $defaultMax);

                    return [
                        'id'                => $id,
                        'name'              => $model['name'].$this->formatPricing($model['pricing'] ?? null),
                        'modalities'        => data_get($model, 'architecture.output_modalities', ['image']),
                        'max_source_images' => $maxSourceImages,
                    ];
                })
                ->all();
        });
    }

    /**
     * @return array<int, array{id: string, name: string, modalities: string[]}>
     */
    protected function getAllowedImageModels(): array
    {
        try {
            return $this->fetchFilteredImageModels();
        } catch (\Exception) {
            return [];
        }
    }

    /**
     * @return string[]
     */
    protected function getAllowedImageModelIds(): array
    {
        return array_column($this->getAllowedImageModels(), 'id');
    }

    /**
     * Get remaining OpenRouter credits, cached for 60 seconds.
     */
    public function getCredits(): JsonResponse
    {
        $remaining = Cache::remember('nova_ai_studio_credits', 60, function () {
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout(10)
                ->get('https://openrouter.ai/api/v1/credits');

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json('data');

            return round(($data['total_credits'] ?? 0) - ($data['total_usage'] ?? 0), 4);
        });

        if ($remaining === null) {
            return response()->json(['success' => false], 500);
        }

        return response()->json(['success' => true, 'credits' => $remaining]);
    }

    /**
     * Invalidate the cached credits so the next fetch returns a fresh value.
     */
    protected function invalidateCreditsCache(): void
    {
        Cache::forget('nova_ai_studio_credits');
    }

    /**
     * Extract operation cost from an OpenRouter response.
     */
    protected function extractCost(Response $response): ?float
    {
        $cost = $response->json('usage.cost');

        return is_numeric($cost) ? round((float) $cost, 6) : null;
    }

    /**
     * Log an AI operation to nova_ai_studio_logs.
     *
     * Creates the record immediately (credit_left = null), then registers a
     * terminating callback that fires AFTER the HTTP response is sent to the
     * client.  That callback fetches fresh credits from OpenRouter, updates
     * the log row, and refreshes the credits cache — adding zero latency to
     * the user-facing request.
     *
     * Non-critical — all failures are silently swallowed.
     */
    protected function logUsage(string $actionType, string $modelLlm, ?float $cost): void
    {
        try {
            $user = auth()->user();

            $log = AiStudioLog::create([
                'cost'        => $cost ?? 0.0,
                'credit_left' => null,
                'action_type' => $actionType,
                'model_llm'   => $modelLlm,
                'user_id'     => $user?->id,
                'user_email'  => $user?->email,
            ]);

            $logId  = $log->id;
            $apiKey = config('nova-ai-studio.openrouter_api_key');

            // Run after the response is sent — no latency impact
            app()->terminating(static function () use ($logId, $apiKey): void {
                try {
                    $response = Http::withToken($apiKey)
                        ->timeout(8)
                        ->get('https://openrouter.ai/api/v1/credits');

                    if (! $response->successful()) {
                        return;
                    }

                    $data       = $response->json('data');
                    $creditLeft = round(($data['total_credits'] ?? 0) - ($data['total_usage'] ?? 0), 4);

                    AiStudioLog::where('id', $logId)
                        ->update(['credit_left' => $creditLeft]);

                    // Also refresh the Nova credits cache so the UI badge updates fast
                    Cache::put('nova_ai_studio_credits', $creditLeft, 60);
                } catch (\Throwable) {
                    // Non-critical
                }
            });
        } catch (\Throwable) {
            // Logging is non-critical — never break the main flow
        }
    }
}
