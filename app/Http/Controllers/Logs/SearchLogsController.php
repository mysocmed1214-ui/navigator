<?php

namespace App\Http\Controllers\Logs;

use App\Http\Controllers\Controller;
use App\Models\SearchLog;
use Illuminate\Http\Request;

class SearchLogsController extends Controller
{
 public function store(Request $request)
{
    try {
        $validated = $request->validate([
            'guest_id' => 'required|integer|exists:guests,id',
            'query' => 'required|string|max:255',
            'search_at' => 'required|date',
        ]);

        $searchLog = SearchLog::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Search logged successfully',
            'data' => $searchLog
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'error' => true,
            'message' => $e->getMessage()
        ], 500);
    }
}
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:search_logs,id'
        ]);

        SearchLog::whereIn('id', $validated['ids'])->delete();

        return response()->json([
            'success' => true,
            'message' => 'Selected search logs deleted successfully'
        ]);
    }

    public function exportAll(Request $request)
    {
        $search = $request->get('search');
        $from = $request->get('from');
        $to = $request->get('to');

        $query = SearchLog::with('guest')
            ->orderBy('search_at', 'desc');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('query', 'like', "%{$search}%")
                  ->orWhereHas('guest', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($from) {
            $query->where('search_at', '>=', $from . ' 00:00:00');
        }

        if ($to) {
            $query->where('search_at', '<=', $to . ' 23:59:59');
        }

        $logs = $query->get();

        return response()->json([
            'success' => true,
            'data' => $logs
        ]);
    }
}
