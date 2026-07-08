<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReminderEmail;
use Illuminate\Support\Facades\Auth;

class ReminderMailerController extends Controller
{
    public function sendReminder(Request $request)
    {
        $request->validate([
            'type' => 'required|string',
            'title' => 'required|string',
            'time' => 'required|string',
            'time_remaining' => 'required|string',
        ]);

        $user = Auth::user();

        if (!$user || !$user->email) {
            return response()->json(['message' => 'User or email not found'], 400);
        }

        try {
            Mail::to($user->email)->send(new ReminderEmail([
                'type'          => $request->type,
                'title'         => $request->title,
                'time'          => $request->time,
                'time_remaining'=> $request->time_remaining,
                'user_name'     => $user->name,
                'subject_code'  => $request->subject_code,
                'instructor'    => $request->instructor,
                'building'      => $request->building,
                'room'          => $request->room,
                'day'           => $request->day,
                'end_time'      => $request->end_time,
                'description'   => $request->description,
                'priority'      => $request->priority,
            ]));

            return response()->json(['message' => 'Reminder sent successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to send reminder', 'error' => $e->getMessage()], 500);
        }
    }
}
