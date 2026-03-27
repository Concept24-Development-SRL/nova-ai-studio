<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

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

            if (empty($content)) {
                throw new \RuntimeException('Modelul nu a returnat niciun răspuns.');
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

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
            $payload = json_encode([
                'model'                 => $validated['model'],
                'messages'              => $messages,
                'stream'                => true,
                'temperature'           => $validated['temperature'],
                'max_completion_tokens' => $validated['max_tokens'],
            ]);

            $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer '.config('nova-ai-studio.openrouter_api_key'),
                    'Content-Type: application/json',
                    'Accept: text/event-stream',
                ],
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_TIMEOUT        => 120,
                CURLOPT_WRITEFUNCTION  => function ($ch, $data) {
                    $lines = explode("\n", $data);

                    foreach ($lines as $line) {
                        $line = trim($line);

                        if (! str_starts_with($line, 'data: ')) {
                            continue;
                        }

                        $payload = substr($line, 6);

                        if ($payload === '[DONE]') {
                            echo 'data: '.json_encode(['type' => 'done'])."\n\n";
                            ob_flush();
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
                            ob_flush();
                            flush();
                        }

                        $cost = $decoded['usage']['cost'] ?? null;

                        if (is_numeric($cost)) {
                            echo 'data: '.json_encode(['type' => 'cost', 'cost' => round((float) $cost, 6)])."\n\n";
                            ob_flush();
                            flush();
                        }
                    }

                    return strlen($data);
                },
            ]);

            curl_exec($ch);
            curl_close($ch);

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
     * @return array{model: string, messages: array, system_prompt: ?string, max_tokens: int, temperature: float}
     */
    private function validateChatRequest(Request $request): array
    {
        $model = $request->input('model', config('nova-ai-studio.chat.default_model', 'openrouter/auto'));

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
                $role    = in_array($msg['role'] ?? '', ['user', 'assistant', 'system']) ? $msg['role'] : 'user';
                $content = mb_substr(strip_tags($msg['content'] ?? ''), 0, 8000);

                return compact('role', 'content');
            })
            ->values()
            ->all();

        $systemPrompt = $request->input('system_prompt')
            ? mb_substr(strip_tags($request->input('system_prompt')), 0, 2000)
            : null;

        $maxTokens   = min(max((int) $request->input('max_tokens', config('nova-ai-studio.chat.max_tokens', 4000)), 100), 8000);
        $temperature = max(0.0, min(2.0, (float) $request->input('temperature', 0.7)));

        return compact('model', 'messages', 'system_prompt', 'max_tokens', 'temperature');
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
}
