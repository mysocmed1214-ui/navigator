<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentNote;
use Illuminate\Http\Request;

class StudentNoteController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            StudentNote::where('user_id', $request->user()->id)
                ->latest()
                ->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'class_id' => ['nullable', 'integer'],
            'facility_id' => ['nullable', 'integer'],
            'marker_id' => ['nullable', 'integer'],
            'schedule_id' => ['nullable', 'integer'],
            'note_type' => ['nullable', 'string', 'max:20'],
            'content' => ['nullable', 'string'],
            'checklist' => ['nullable', 'array'],
        ]);

        return response()->json(StudentNote::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]));
    }

    public function update(Request $request, StudentNote $note)
    {
        abort_if($note->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'note_type' => ['nullable', 'string', 'max:20'],
            'content' => ['nullable', 'string'],
            'checklist' => ['nullable', 'array'],
        ]);

        $note->update($validated);

        return response()->json($note);
    }

    public function destroy(Request $request, StudentNote $note)
    {
        abort_if($note->user_id !== $request->user()->id, 403);
        $note->delete();

        return response()->json(['message' => 'Note deleted']);
    }
}
