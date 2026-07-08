<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentNotificationSetting;
use Illuminate\Http\Request;

class StudentNotificationController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(
            StudentNotificationSetting::firstOrCreate(['user_id' => $request->user()->id])
        );
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'class_reminders' => ['nullable', 'boolean'],
            'route_alerts' => ['nullable', 'boolean'],
            'campus_events' => ['nullable', 'boolean'],
            'emergency_alerts' => ['nullable', 'boolean'],
            'weather_alerts' => ['nullable', 'boolean'],
        ]);

        $settings = StudentNotificationSetting::firstOrCreate([
            'user_id' => $request->user()->id,
        ]);

        $settings->update($validated);

        return response()->json($settings);
    }
}
