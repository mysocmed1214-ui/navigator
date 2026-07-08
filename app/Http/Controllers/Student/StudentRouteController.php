<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentRoute;
use Illuminate\Http\Request;

class StudentRouteController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            StudentRoute::where('user_id', $request->user()->id)
                ->orderByRaw('last_used_at is null, last_used_at desc')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_marker_id' => ['nullable', 'integer'],
            'end_marker_id' => ['nullable', 'integer'],
            'path_data' => ['nullable', 'array'],
        ]);

        return response()->json(StudentRoute::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]));
    }

    public function update(Request $request, StudentRoute $route)
    {
        abort_if($route->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_marker_id' => ['nullable', 'integer'],
            'end_marker_id' => ['nullable', 'integer'],
            'path_data' => ['nullable', 'array'],
        ]);

        $route->update($validated);

        return response()->json($route);
    }

    public function markUsed(Request $request, StudentRoute $route)
    {
        abort_if($route->user_id !== $request->user()->id, 403);
        $route->increment('times_used');
        $route->update(['last_used_at' => now()]);

        return response()->json($route);
    }

    public function destroy(Request $request, StudentRoute $route)
    {
        abort_if($route->user_id !== $request->user()->id, 403);
        $route->delete();

        return response()->json(['message' => 'Route deleted']);
    }
}
