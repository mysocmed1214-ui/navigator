<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentCalendarEvent;
use Illuminate\Http\Request;

class StudentEventController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            StudentCalendarEvent::where('user_id', $request->user()->id)
                ->orderBy('starts_at')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:30'],
            'color' => ['nullable', 'string', 'max:20'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'class_id' => ['nullable', 'integer'],
        ]);

        return response()->json(StudentCalendarEvent::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]));
    }

    public function update(Request $request, StudentCalendarEvent $event)
    {
        abort_if($event->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:30'],
            'color' => ['nullable', 'string', 'max:20'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'class_id' => ['nullable', 'integer'],
        ]);

        $event->update($validated);

        return response()->json($event);
    }

    public function destroy(Request $request, StudentCalendarEvent $event)
    {
        abort_if($event->user_id !== $request->user()->id, 403);
        $event->delete();

        return response()->json(['message' => 'Event deleted']);
    }
}
