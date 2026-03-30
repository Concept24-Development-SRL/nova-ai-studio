<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\Conversation;
use Concept24\NovaAiStudio\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends AiStudioController
{
    /**
     * List conversations for the authenticated user (lightweight — no messages).
     */
    public function index(): JsonResponse
    {
        $conversations = Conversation::forUser(auth()->id())
            ->latest('updated_at')
            ->get(['id', 'title', 'model', 'system_prompt', 'created_at', 'updated_at']);

        return response()->json([
            'success'       => true,
            'conversations' => $conversations,
        ]);
    }

    /**
     * Create a new conversation.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'         => 'sometimes|nullable|string|max:255',
            'model'         => 'sometimes|nullable|string|max:200',
            'system_prompt' => 'nullable|string|max:2000',
        ]);

        $conversation = Conversation::create([
            'user_id'       => auth()->id(),
            'title'         => $data['title']         ?? '',
            'model'         => $data['model']         ?? config('nova-ai-studio.chat.default_model', 'x-ai/grok-4.1-fast'),
            'system_prompt' => $data['system_prompt'] ?? null,
        ]);

        return response()->json([
            'success'      => true,
            'conversation' => $conversation,
        ], 201);
    }

    /**
     * Show a conversation with all its messages.
     */
    public function show(int $id): JsonResponse
    {
        $conversation = $this->findUserConversation($id);

        return response()->json([
            'success'      => true,
            'conversation' => $conversation,
            'messages'     => $conversation->messages,
        ]);
    }

    /**
     * Update conversation metadata (title, model, system_prompt).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $conversation = $this->findUserConversation($id);

        $data = $request->validate([
            'title'         => 'sometimes|nullable|string|max:255',
            'model'         => 'sometimes|nullable|string|max:200',
            'system_prompt' => 'nullable|string|max:2000',
        ]);

        $conversation->update($data);

        return response()->json([
            'success'      => true,
            'conversation' => $conversation->fresh(),
        ]);
    }

    /**
     * Delete a conversation and all its messages (cascade).
     */
    public function destroy(int $id): JsonResponse
    {
        $conversation = $this->findUserConversation($id);
        $conversation->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Clear all messages from a conversation and reset its title.
     */
    public function clearMessages(int $id): JsonResponse
    {
        $conversation = $this->findUserConversation($id);

        $conversation->messages()->delete();
        $conversation->update(['title' => '']);

        return response()->json(['success' => true]);
    }

    /**
     * Full-sync messages after a streaming session completes.
     *
     * Replaces all existing messages with the provided array and
     * optionally updates conversation metadata (title, model, system_prompt).
     */
    public function syncMessages(Request $request, int $id): JsonResponse
    {
        $conversation = $this->findUserConversation($id);

        $data = $request->validate([
            'messages'                => 'required|array',
            'messages.*.role'         => 'required|string|in:user,assistant,system',
            'messages.*.content'      => 'required',
            'messages.*.display_text' => 'nullable|string',
            'title'                   => 'sometimes|nullable|string|max:255',
            'model'                   => 'sometimes|nullable|string|max:200',
            'system_prompt'           => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($conversation, $data) {
            // Delete existing messages
            $conversation->messages()->delete();

            // Bulk insert new messages
            $now  = now();
            $rows = array_map(fn (array $msg) => [
                'conversation_id' => $conversation->id,
                'role'            => $msg['role'],
                'content'         => is_array($msg['content']) ? json_encode($msg['content']) : $msg['content'],
                'display_text'    => $msg['display_text'] ?? null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ], $data['messages']);

            Message::insert($rows);

            // Update conversation metadata
            $meta = array_filter([
                'title'         => $data['title'] ?? null,
                'model'         => $data['model'] ?? null,
                'system_prompt' => array_key_exists('system_prompt', $data) ? $data['system_prompt'] : null,
            ], fn ($v) => $v !== null);

            if (! empty($meta)) {
                $conversation->update($meta);
            }

            // Touch updated_at so the conversation floats to top
            $conversation->touch();
        });

        return response()->json([
            'success'       => true,
            'message_count' => count($data['messages']),
        ]);
    }

    /**
     * Find a conversation owned by the authenticated user or abort 404.
     */
    private function findUserConversation(int $id): Conversation
    {
        return Conversation::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();
    }
}
