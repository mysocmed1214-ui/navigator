<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentClassSchedule;
use Illuminate\Http\Request;

class StudentScheduleController extends Controller
{
    public function update(Request $request, StudentClassSchedule $schedule)
    {
        abort_if($schedule->studentClass?->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        $schedule->update($validated);

        return response()->json($schedule);
    }

    public function destroy(Request $request, StudentClassSchedule $schedule)
    {
        abort_if($schedule->studentClass?->user_id !== $request->user()->id, 403);
        $schedule->delete();

        return response()->json(['message' => 'Schedule deleted']);
    }
}
