<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\AiStudioLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogController extends AiStudioController
{
    /**
     * Return a paginated list of AI Studio usage logs.
     * Supports filters: action_type, user_id, date_from, date_to.
     */
    public function index(Request $request): JsonResponse
    {
        $query = AiStudioLog::query()->latest();

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->input('action_type'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $perPage = min((int) $request->input('per_page', 50), 200);
        $logs    = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $logs->items(),
            'meta'    => [
                'total'        => $logs->total(),
                'per_page'     => $logs->perPage(),
                'current_page' => $logs->currentPage(),
                'last_page'    => $logs->lastPage(),
            ],
            'summary' => [
                'total_cost'    => AiStudioLog::sum('cost'),
                'total_entries' => AiStudioLog::count(),
            ],
        ]);
    }
}
