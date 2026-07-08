<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentTodo;
use Illuminate\Http\Request;

class StudentTodoController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            StudentTodo::where('user_id', $request->user()->id)
                ->orderByRaw('is_done asc, due_at is null, due_at asc')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
            'repeat_rule' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(StudentTodo::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]));
    }

    public function update(Request $request, StudentTodo $todo)
    {
        abort_if($todo->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
            'repeat_rule' => ['nullable', 'string', 'max:255'],
            'is_done' => ['nullable', 'boolean'],
        ]);

        $todo->update($validated);

        return response()->json($todo);
    }

    public function toggle(Request $request, StudentTodo $todo)
    {
        abort_if($todo->user_id !== $request->user()->id, 403);
        $todo->update(['is_done' => !$todo->is_done]);

        return response()->json($todo);
    }

    public function destroy(Request $request, StudentTodo $todo)
    {
        abort_if($todo->user_id !== $request->user()->id, 403);
        $todo->delete();

        return response()->json(['message' => 'Todo deleted']);
    }
}
