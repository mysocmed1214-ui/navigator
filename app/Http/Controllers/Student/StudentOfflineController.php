<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityPolygon;
use App\Models\Note;
use App\Models\Route;
use App\Models\StudentCalendarEvent;
use App\Models\StudentClass;
use App\Models\StudentFavorite;
use App\Models\StudentNote;
use App\Models\StudentRoute;
use App\Models\StudentTodo;
use Illuminate\Http\Request;

class StudentOfflineController extends Controller
{
    public function pack(Request $request)
    {
        $user = $request->user();

        $facilities = Facility::with('marker')->get()->map(function ($facility) {
            return [
                'id' => $facility->id,
                'name' => $facility->name,
                'category' => $facility->category,
                'description' => $facility->description,
                'floor_number' => $facility->floor_number,
                'status' => $facility->status,
                'hours' => $facility->hours,
                'marker' => $facility->marker ? [
                    'id' => $facility->marker->id,
                    'latitude' => $facility->marker->latitude ?? null,
                    'longitude' => $facility->marker->longitude ?? null,
                    'type' => $facility->marker->type,
                    'label' => $facility->marker->label ?? $facility->name,
                ] : null,
            ];
        })->values();

        return response()->json([
            'downloaded_at' => now()->toIso8601String(),
            'facilities' => $facilities,
            'polygons' => FacilityPolygon::all(),
            'routes' => Route::all(),
            'map_notes' => Note::with('guest')->get(),
            'student' => [
                'classes' => StudentClass::with('schedules')->where('user_id', $user->id)->get(),
                'events' => StudentCalendarEvent::where('user_id', $user->id)->get(),
                'notes' => StudentNote::where('user_id', $user->id)->get(),
                'favorites' => StudentFavorite::with(['facility', 'marker'])->where('user_id', $user->id)->get(),
                'routes' => StudentRoute::where('user_id', $user->id)->get(),
                'todos' => StudentTodo::where('user_id', $user->id)->get(),
            ],
        ]);
    }
}
