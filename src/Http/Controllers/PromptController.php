<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\Prompt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromptController extends AiStudioController
{
    /**
     * List prompts visible to the authenticated user (own + shared).
     * Optional ?scope=chat|text|vision to filter by boolean flag.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Prompt::visibleTo(auth()->id())->latest();

        if ($request->filled('scope')) {
            match ($request->input('scope')) {
                'chat'   => $query->forChat(),
                'text'   => $query->forText(),
                'vision' => $query->forVision(),
                'image'  => $query->forImage(),
                default  => null,
            };
        }

        return response()->json([
            'success' => true,
            'prompts' => $query->get(),
        ]);
    }

    /**
     * Create a new prompt.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'      => 'required|string|max:255',
            'content'    => 'required|string|max:5000',
            'for_chat'   => 'sometimes|boolean',
            'for_text'   => 'sometimes|boolean',
            'for_vision' => 'sometimes|boolean',
            'for_image'  => 'sometimes|boolean',
            'is_shared'  => 'sometimes|boolean',
        ]);

        $prompt = Prompt::create([
            'user_id'    => auth()->id(),
            'title'      => $data['title'],
            'content'    => $data['content'],
            'for_chat'   => $data['for_chat']   ?? true,
            'for_text'   => $data['for_text']   ?? true,
            'for_vision' => $data['for_vision'] ?? false,
            'for_image'  => $data['for_image']  ?? false,
            'is_shared'  => $data['is_shared']  ?? false,
        ]);

        return response()->json([
            'success' => true,
            'prompt'  => $prompt,
        ], 201);
    }

    /**
     * Update a prompt (owner only).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $prompt = Prompt::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $data = $request->validate([
            'title'      => 'sometimes|string|max:255',
            'content'    => 'sometimes|string|max:5000',
            'for_chat'   => 'sometimes|boolean',
            'for_text'   => 'sometimes|boolean',
            'for_vision' => 'sometimes|boolean',
            'for_image'  => 'sometimes|boolean',
            'is_shared'  => 'sometimes|boolean',
        ]);

        $prompt->update($data);

        return response()->json([
            'success' => true,
            'prompt'  => $prompt->fresh(),
        ]);
    }

    /**
     * Delete a prompt (owner only).
     */
    public function destroy(int $id): JsonResponse
    {
        $prompt = Prompt::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $prompt->delete();

        return response()->json(['success' => true]);
    }
}
