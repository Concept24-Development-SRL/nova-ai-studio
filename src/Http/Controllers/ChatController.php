<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\AiStudioLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends AiStudioController
{
    /**
     * Send a chat message and receive a complete (non-streamed) response.
     *
     * POST /nova-vendor/nova-ai-studio/chat/send
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $this->validateChatRequest($request);
        $messages  = $this->buildMessages($validated['messages'], $validated['system_prompt'] ?? null);

        try {
            if ($validated['web_search']) {
                ['input' => $input, 'instructions' => $instructions] = $this->buildResponsesApiInput($messages);

                $payload = [
                    'model'             => $validated['model'],
                    'input'             => $input,
                    'plugins'           => [$this->buildWebSearchPlugin()],
                    'max_output_tokens' => $validated['max_tokens'],
                ];
                if ($instructions) {
                    $payload['instructions'] = $instructions;
                }

                $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                    ->timeout(config('nova-ai-studio.timeout_text', 60))
                    ->post('https://openrouter.ai/api/v1/responses', $payload);

                if (! $response->successful()) {
                    throw new \RuntimeException('OpenRouter Responses API request failed: '.$response->status());
                }

                $content = trim($response->json('output.0.content.0.text', ''));
                $cost    = $this->extractCost($response);
            } else {
                $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                    ->timeout(config('nova-ai-studio.timeout_text', 60))
                    ->post('https://openrouter.ai/api/v1/chat/completions', [
                        'model'                 => $validated['model'],
                        'messages'              => $messages,
                        'temperature'           => $validated['temperature'],
                        'max_completion_tokens' => $validated['max_tokens'],
                    ]);

                if (! $response->successful()) {
                    throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
                }

                $content = trim($response->json('choices.0.message.content', ''));
                $cost    = $this->extractCost($response);
            }

            if (empty($content)) {
                throw new \RuntimeException('Modelul nu a returnat niciun răspuns.');
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        $this->logUsage(AiStudioLog::ACTION_CHAT, $validated['model'], $cost ?? null);
        $this->invalidateCreditsCache();

        return response()->json([
            'success' => true,
            'message' => $content,
            'cost'    => $cost ?? null,
            'model'   => $validated['model'],
        ]);
    }

    /**
     * Stream a chat response via Server-Sent Events.
     *
     * POST /nova-vendor/nova-ai-studio/chat/stream
     */
    public function stream(Request $request): StreamedResponse
    {
        $validated = $this->validateChatRequest($request);
        $messages  = $this->buildMessages($validated['messages'], $validated['system_prompt'] ?? null);

        return response()->stream(function () use ($validated, $messages) {
            set_time_limit(0);
            // Disable output buffering for real-time streaming
            @ini_set('output_buffering', '0');
            @ini_set('implicit_flush', '1');
            @ob_implicit_flush(true);

            $totalCost = 0.0;

            if ($validated['web_search']) {
                ['input' => $input, 'instructions' => $instructions] = $this->buildResponsesApiInput($messages);

                $apiPayload = [
                    'model'             => $validated['model'],
                    'input'             => $input,
                    'plugins'           => [$this->buildWebSearchPlugin()],
                    'stream'            => true,
                    'max_output_tokens' => $validated['max_tokens'],
                ];
                if ($instructions) {
                    $apiPayload['instructions'] = $instructions;
                }

                $endpoint      = 'https://openrouter.ai/api/v1/responses';
                $writeFunction = function ($ch, $data) use (&$totalCost) {
                    $lines = explode("\n", $data);

                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (! str_starts_with($line, 'data: ')) {
                            continue;
                        }

                        $raw = substr($line, 6);
                        if ($raw === '[DONE]') {
                            echo 'data: '.json_encode(['type' => 'done'])."\n\n";
                            @ob_flush();
                            flush();

                            return strlen($data);
                        }

                        $decoded = json_decode($raw, true);
                        if (! is_array($decoded)) {
                            continue;
                        }

                        $eventType = $decoded['type'] ?? '';

                        // Text delta — Responses API streaming
                        if ($eventType === 'response.output_text.delta') {
                            $delta = $decoded['delta'] ?? null;
                            if ($delta !== null) {
                                echo 'data: '.json_encode(['type' => 'delta', 'content' => $delta])."\n\n";
                                @ob_flush();
                                flush();
                            }
                        }

                        // Completion — extract cost
                        if ($eventType === 'response.completed') {
                            $cost = $decoded['response']['usage']['cost'] ?? null;
                            if (is_numeric($cost)) {
                                $totalCost += (float) $cost;
                                echo 'data: '.json_encode(['type' => 'cost', 'cost' => round((float) $cost, 6)])."\n\n";
                                @ob_flush();
                                flush();
                            }
                            echo 'data: '.json_encode(['type' => 'done'])."\n\n";
                            @ob_flush();
                            flush();
                        }
                    }

                    return strlen($data);
                };
            } else {
                $apiPayload = [
                    'model'                 => $validated['model'],
                    'messages'              => $messages,
                    'stream'                => true,
                    'temperature'           => $validated['temperature'],
                    'max_completion_tokens' => $validated['max_tokens'],
                ];

                $endpoint      = 'https://openrouter.ai/api/v1/chat/completions';
                $writeFunction = function ($ch, $data) use (&$totalCost) {
                    $lines = explode("\n", $data);

                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (! str_starts_with($line, 'data: ')) {
                            continue;
                        }

                        $payload = substr($line, 6);
                        if ($payload === '[DONE]') {
                            echo 'data: '.json_encode(['type' => 'done'])."\n\n";
                            @ob_flush();
                            flush();

                            return strlen($data);
                        }

                        $decoded = json_decode($payload, true);
                        if (! is_array($decoded)) {
                            continue;
                        }

                        $delta = $decoded['choices'][0]['delta']['content'] ?? null;
                        if ($delta !== null) {
                            echo 'data: '.json_encode(['type' => 'delta', 'content' => $delta])."\n\n";
                            @ob_flush();
                            flush();
                        }

                        $cost = $decoded['usage']['cost'] ?? null;
                        if (is_numeric($cost)) {
                            $totalCost += (float) $cost;
                            echo 'data: '.json_encode(['type' => 'cost', 'cost' => round((float) $cost, 6)])."\n\n";
                            @ob_flush();
                            flush();
                        }
                    }

                    return strlen($data);
                };
            }

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($apiPayload),
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer '.config('nova-ai-studio.openrouter_api_key'),
                    'Content-Type: application/json',
                    'Accept: text/event-stream',
                ],
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_TIMEOUT        => 120,
                CURLOPT_WRITEFUNCTION  => $writeFunction,
            ]);

            curl_exec($ch);
            curl_close($ch);

            $this->logUsage(AiStudioLog::ACTION_CHAT, $validated['model'], $totalCost > 0 ? round($totalCost, 6) : null);
            $this->invalidateCreditsCache();
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }

    /**
     * Validate the incoming chat request and return sanitized values.
     *
     * @return array{model: string, messages: array, system_prompt: ?string, max_tokens: int, temperature: float, web_search: bool}
     */
    private function validateChatRequest(Request $request): array
    {
        $model = $request->input('model', config('nova-ai-studio.chat.default_model', 'x-ai/grok-4.1-fast'));

        // openrouter/auto is a special routing model — always allowed
        if ($model !== 'openrouter/auto') {
            $allowedModels = $this->getAllowedModelIds();
            if (! in_array($model, $allowedModels)) {
                abort(422, 'Invalid model');
            }
        }

        $rawMessages = $request->input('messages', []);
        if (! is_array($rawMessages)) {
            abort(422, 'Messages must be an array');
        }

        $historyLimit = config('nova-ai-studio.chat.history_limit', 50);
        $messages     = collect($rawMessages)
            ->slice(-$historyLimit)
            ->map(function (array $msg) {
                $role = in_array($msg['role'] ?? '', ['user', 'assistant', 'system']) ? $msg['role'] : 'user';

                // Allow array content (multimodal: text + image_url blocks for file attachments)
                $rawContent = $msg['content'] ?? '';
                $content    = is_array($rawContent)
                    ? $rawContent  // pass through multimodal content arrays as-is
                    : mb_substr(strip_tags($rawContent), 0, 8000);

                return compact('role', 'content');
            })
            ->values()
            ->all();

        $systemPrompt = $request->input('system_prompt')
            ? mb_substr(strip_tags($request->input('system_prompt')), 0, 2000)
            : null;

        $maxTokens   = min(max((int) $request->input('max_tokens', config('nova-ai-studio.chat.max_tokens', 4000)), 100), 8000);
        $temperature = max(0.0, min(2.0, (float) $request->input('temperature', 0.7)));
        $webSearch   = (bool) $request->input('web_search', false);

        return [
            'model'         => $model,
            'messages'      => $messages,
            'system_prompt' => $systemPrompt,
            'max_tokens'    => $maxTokens,
            'temperature'   => $temperature,
            'web_search'    => $webSearch,
        ];
    }

    /**
     * Build the final messages array, prepending an optional system prompt.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<int, array{role: string, content: string}>
     */
    private function buildMessages(array $messages, ?string $systemPrompt): array
    {
        if (! empty($systemPrompt)) {
            array_unshift($messages, ['role' => 'system', 'content' => $systemPrompt]);
        }

        return $messages;
    }

    /**
     * Build the web search plugin config from application config.
     *
     * @return array{id: string, max_results?: int, engine?: string, include_domains?: array, exclude_domains?: array}
     */
    private function buildWebSearchPlugin(): array
    {
        $cfg    = config('nova-ai-studio.web_search', []);
        $plugin = ['id' => 'web'];

        if (! empty($cfg['max_results'])) {
            $plugin['max_results'] = (int) $cfg['max_results'];
        }
        if (! empty($cfg['engine'])) {
            $plugin['engine'] = $cfg['engine'];
        }
        if (! empty($cfg['include_domains'])) {
            $plugin['include_domains'] = (array) $cfg['include_domains'];
        }
        if (! empty($cfg['exclude_domains'])) {
            $plugin['exclude_domains'] = (array) $cfg['exclude_domains'];
        }

        return $plugin;
    }

    /**
     * Convert Chat Completions messages format to Responses API input format.
     *
     * System messages are extracted and returned separately as instructions.
     *
     * @param  array<int, array{role: string, content: string|array}>  $messages
     * @return array{input: array, instructions: ?string}
     */
    private function buildResponsesApiInput(array $messages): array
    {
        $instructions = null;
        $input        = [];

        foreach ($messages as $msg) {
            $role    = $msg['role'];
            $content = $msg['content'];

            // System messages → instructions parameter
            if ($role === 'system') {
                $text         = is_array($content)
                    ? implode("\n", array_column(array_filter($content, fn ($b) => ($b['type'] ?? '') === 'text'), 'text'))
                    : (string) $content;
                $instructions = ($instructions ? $instructions."\n" : '').$text;

                continue;
            }

            if (is_array($content)) {
                $blocks = [];
                foreach ($content as $block) {
                    $type = $block['type'] ?? '';
                    if ($type === 'text') {
                        $blocks[] = $role === 'assistant'
                            ? ['type' => 'output_text', 'text' => $block['text']]
                            : ['type' => 'input_text',  'text' => $block['text']];
                    } elseif ($type === 'image_url') {
                        $blocks[] = ['type' => 'input_image', 'image_url' => $block['image_url']['url'] ?? ''];
                    }
                }
            } else {
                $textType = $role === 'assistant' ? 'output_text' : 'input_text';
                $blocks   = [['type' => $textType, 'text' => (string) $content]];
            }

            $input[] = ['type' => 'message', 'role' => $role, 'content' => $blocks];
        }

        return ['input' => $input, 'instructions' => $instructions];
    }
}
