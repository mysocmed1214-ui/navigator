<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentFavorite;
use Illuminate\Http\Request;

class StudentFavoriteController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            StudentFavorite::with(['facility', 'marker'])
                ->where('user_id', $request->user()->id)
                ->orderBy('sort_order')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'facility_id' => ['nullable', 'integer'],
            'marker_id' => ['nullable', 'integer'],
            'label' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $favorite = StudentFavorite::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($favorite->load(['facility', 'marker']));
    }

    public function update(Request $request, StudentFavorite $favorite)
    {
        abort_if($favorite->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $favorite->update($validated);

        return response()->json($favorite->load(['facility', 'marker']));
    }

    public function destroy(Request $request, StudentFavorite $favorite)
    {
        abort_if($favorite->user_id !== $request->user()->id, 403);
        $favorite->delete();

        return response()->json(['message' => 'Favorite deleted']);
    }
}
