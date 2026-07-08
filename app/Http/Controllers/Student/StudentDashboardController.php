<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentClassSchedule;
use App\Models\StudentFavorite;
use App\Models\StudentNote;
use App\Models\StudentRoute;
use App\Models\StudentTodo;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now();
        $todayDow = $now->dayOfWeek;

        $todaySchedules = StudentClassSchedule::with('studentClass')
            ->where('day_of_week', $todayDow)
            ->whereHas('studentClass', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('start_time')
            ->get()
            ->map(function ($schedule) {
                return [
                    'id' => $schedule->id,
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'class' => [
                        'id' => $schedule->studentClass?->id,
                        'subject_name' => $schedule->studentClass?->subject_name,
                        'subject_code' => $schedule->studentClass?->subject_code,
                        'building' => $schedule->studentClass?->building,
                        'room' => $schedule->studentClass?->room,
                        'floor' => $schedule->studentClass?->floor,
                        'instructor' => $schedule->studentClass?->instructor,
                        'color' => $schedule->studentClass?->color,
                    ],
                ];
            })
            ->values();

        $nextClass = null;
        foreach ($todaySchedules as $schedule) {
            $start = Carbon::parse($now->format('Y-m-d') . ' ' . $schedule['start_time']);
            if ($start->greaterThan($now)) {
                $nextClass = [
                    ...$schedule,
                    'starts_at' => $start->toIso8601String(),
                ];
                break;
            }
        }

        return response()->json([
            'today' => $todaySchedules,
            'next_class' => $nextClass,
            'favorites' => StudentFavorite::with(['facility', 'marker'])->where('user_id', $user->id)->orderBy('sort_order')->limit(6)->get(),
            'notes' => StudentNote::where('user_id', $user->id)->latest()->limit(6)->get(),
            'todos' => StudentTodo::where('user_id', $user->id)->where('is_done', false)->orderByRaw('due_at is null, due_at asc')->limit(6)->get(),
            'routes' => StudentRoute::where('user_id', $user->id)->orderByRaw('last_used_at is null, last_used_at desc')->limit(5)->get(),
            'now' => $now->toIso8601String(),
        ]);
    }
}
