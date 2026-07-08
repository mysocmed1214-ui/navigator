<?php

namespace App\Http\Controllers\UIRenderer;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityPolygon;
use App\Models\Feedback;
use App\Models\Marker;
use App\Models\Note;
use App\Models\Report;
use App\Models\Route;
use App\Models\SearchLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RenderController extends Controller
{
    public function login(){
        // Get statistics for the login page
        $stats = [
            'facilities' => Facility::count(),
            'markers' => Marker::count(),
            'routes' => Route::count(),
            'polygons' => \App\Models\FacilityPolygon::count(),
        ];

        return Inertia::render('auth/LoginPage', [
            'stats' => $stats
        ]);
    }
    public function register(){
        return Inertia::render('auth/Register');
    }

    public function verifyId(){
        return Inertia::render('auth/VerifyId');
    }
   public function facility(){
        $facilities = Facility::with([ 'marker', 'photos' ])->get();
        $markers = Marker::all();

        return Inertia::render('admin/Facility', [
            'markers' => $markers,
            'facilities' => $facilities,
            'message' => 'Facilities retrieved successfully.',
        ]);
    }

    public function renderMap(){
        return Inertia::render('map/Map');
    }

    public function dashboard()
    {
        $facilities = Facility::with([
            'marker.notes.guest',
            'marker.feedbacks.guest',
            'photos.guest',
        ])->get();

        $notes = Note::with(['marker', 'guest'])
            ->get()
            ->map(function ($note) {
                return [
                    'id' => $note->id,
                    'content' => $note->content,
                    'marker_id' => $note->marker_id,
                    'guest_id' => $note->guest_id,
                    'created_at' => $note->created_at,
                    'updated_at' => $note->updated_at,
                    'guest' => $note->guest ? [
                        'id' => $note->guest->id,
                        'name' => $note->guest->name,
                    ] : null,
                ];
            });

        return Inertia::render('guest/Index', [
            'facilities' => $facilities,
            'notes' => $notes,
            'polygons' => FacilityPolygon::all(),
        ]);
    }
    public function searchlog(Request $request)
    {
        $search = $request->get('search');
        $from = $request->get('from');
        $to = $request->get('to');
        $perPage = 15;

        $query = SearchLog::with('guest')
            ->orderBy('search_at', 'desc');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('query', 'like', "%{$search}%")
                  ->orWhereHas('guest', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($from) {
            $query->where('search_at', '>=', $from . ' 00:00:00');
        }

        if ($to) {
            $query->where('search_at', '<=', $to . ' 23:59:59');
        }

        // Calculate REAL-TIME stats for the filtered set
        $statsCountQuery = clone $query;
        $stats = [
            'total' => $statsCountQuery->count(),
            'uniqueQueries' => $statsCountQuery->distinct('query')->count('query'),
            'activeGuests' => $statsCountQuery->distinct('guest_id')->count('guest_id'),
        ];

        if ($search) {
            // When searching, get ALL results to display on one page
            $results = $query->get();
            $searchLogsData = $results;
            $paginationData = [
                'current_page' => 1,
                'last_page' => 1,
                'total' => $results->count(),
                'per_page' => $results->count(),
                'from' => 1,
                'to' => $results->count(),
            ];
        } else {
            // Standard pagination for general view
            $paginator = $query->paginate($perPage)->withQueryString();
            $searchLogsData = $paginator->items();
            $paginationData = [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ];
        }

        return Inertia::render('logs/SearchLogs', [
            'searchLogs' => $searchLogsData,
            'stats' => $stats,
            'pagination' => $paginationData,
            'filters' => [
                'search' => $search,
                'from' => $from,
                'to' => $to,
            ]
        ]);
    }
    public function notes(){
        $notes = Note::with(['guest', 'marker'])->get();
        return Inertia::render('notes/Notes', [
            'notes' => $notes
        ]);
    }

     public function feedback(){
        $feedbacks = Feedback::with(['guest.user', 'marker'])->get();
        return Inertia::render('feedback/Feedback', [
            'feedbacks' => $feedbacks
        ]);
    }

}
