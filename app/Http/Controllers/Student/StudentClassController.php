<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentClass;
use Illuminate\Http\Request;

class StudentClassController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            StudentClass::with('schedules')
                ->where('user_id', $request->user()->id)
                ->orderBy('subject_name')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_name' => ['required', 'string', 'max:255'],
            'subject_code' => ['nullable', 'string', 'max:50'],
            'building' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:20'],
            'instructor' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day_of_week' => ['required_with:schedules', 'integer', 'min:0', 'max:6'],
            'schedules.*.start_time' => ['required_with:schedules', 'date_format:H:i'],
            'schedules.*.end_time' => ['required_with:schedules', 'date_format:H:i'],
        ]);

        $class = StudentClass::create([
            'user_id' => $request->user()->id,
            'subject_name' => $validated['subject_name'],
            'subject_code' => $validated['subject_code'] ?? null,
            'building' => $validated['building'] ?? null,
            'room' => $validated['room'] ?? null,
            'floor' => $validated['floor'] ?? null,
            'instructor' => $validated['instructor'] ?? null,
            'color' => $validated['color'] ?? '#2563EB',
            'facility_id' => $validated['facility_id'] ?? null,
        ]);

        foreach ($validated['schedules'] ?? [] as $schedule) {
            $class->schedules()->create($schedule);
        }

        return response()->json($class->load('schedules'));
    }

    public function update(Request $request, StudentClass $class)
    {
        abort_if($class->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'subject_name' => ['required', 'string', 'max:255'],
            'subject_code' => ['nullable', 'string', 'max:50'],
            'building' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:20'],
            'instructor' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day_of_week' => ['required_with:schedules', 'integer', 'min:0', 'max:6'],
            'schedules.*.start_time' => ['required_with:schedules', 'date_format:H:i'],
            'schedules.*.end_time' => ['required_with:schedules', 'date_format:H:i'],
        ]);

        $class->update([
            'subject_name' => $validated['subject_name'],
            'subject_code' => $validated['subject_code'] ?? null,
            'building' => $validated['building'] ?? null,
            'room' => $validated['room'] ?? null,
            'floor' => $validated['floor'] ?? null,
            'instructor' => $validated['instructor'] ?? null,
            'color' => $validated['color'] ?? $class->color,
            'facility_id' => $validated['facility_id'] ?? $class->facility_id,
        ]);

        if (array_key_exists('schedules', $validated)) {
            $class->schedules()->delete();
            foreach ($validated['schedules'] ?? [] as $schedule) {
                $class->schedules()->create($schedule);
            }
        }

        return response()->json($class->load('schedules'));
    }

    public function destroy(Request $request, StudentClass $class)
    {
        abort_if($class->user_id !== $request->user()->id, 403);
        $class->delete();

        return response()->json(['message' => 'Class deleted']);
    }
}
