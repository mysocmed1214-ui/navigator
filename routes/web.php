<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Student\StudentClassController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentEventController;
use App\Http\Controllers\Student\StudentFavoriteController;
use App\Http\Controllers\Student\StudentNoteController;
use App\Http\Controllers\Student\StudentNotificationController;
use App\Http\Controllers\Student\StudentOfflineController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Controllers\Student\StudentRouteController;
use App\Http\Controllers\Student\StudentScheduleController;
use App\Http\Controllers\Student\StudentTodoController;
use App\Http\Controllers\Facilty\FacilityController;
use App\Http\Controllers\FacilityPhotoController;
use App\Http\Controllers\FacilityPolygonController;
use App\Http\Controllers\Feedback\FeedbackController;
use App\Http\Controllers\GeocodingController;
use App\Http\Controllers\Guest\GuestController;
use App\Http\Controllers\Logs\SearchLogsController;
use App\Http\Controllers\Marker\markerController;
use App\Http\Controllers\Notes\NoteController;
use App\Http\Controllers\Route\RouteController;
use App\Http\Controllers\UIRenderer\RenderController;
use App\Models\Facility;
use App\Models\Marker;
use App\Models\Note;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;








Route::get('/', function () {
    $facilities = Facility::with([
        'marker.notes.guest',
        'marker.feedbacks.guest',
        'photos.guest',
    ])->get();

    // Get all notes (frontend will filter by guest_id)
    $notes = Note::with(['marker', 'guest'])
        ->get()
        ->map(function($note) {
            return [
                'id' => $note->id,
                'content' => $note->content,
                'marker_id' => $note->marker_id,
                'guest_id' => $note->guest_id,
                'created_at' => $note->created_at,
                'updated_at' => $note->updated_at,
                'guest' => $note->guest ? [
                    'id' => $note->guest->id,
                    'name' => $note->guest->name
                ] : null
            ];
        });

    // Get all facility polygons
    $polygons = \App\Models\FacilityPolygon::all();

    return Inertia::render('guest/Index', [
        'facilities' => $facilities,
        'notes' => $notes,
        'polygons' => $polygons,
    ]);
});

// AR Navigation Demo Route
Route::get('/demo/ar', function () {
    return Inertia::render('demo/ARDemo');
})->name('ar.demo');

Route::post('/search-logs', [SearchLogsController::class, 'store'])->name('search.create');

Route::get('/private-routes', [RouteController::class, 'index']);
Route::get('/routes/export/geojson-pub', [RouteController::class, 'exportGeoJSON']);

// Facility Polygon Routes (Public - for viewing)
Route::get('/facilities/polygons', [FacilityPolygonController::class, 'index']);
Route::get('/pub/facilities/{facility}/photos', [FacilityPhotoController::class, 'index']);
Route::post('/pub/facilities/{facility}/photos', [FacilityPhotoController::class, 'store']);

Route::post('/guests', [GuestController::class, 'store'])->name('guest')->middleware('throttle:10,1');

Route::get('/login', [RenderController::class, 'login'])->name('login');
Route::post('/auth/check-email', [AuthController::class, 'isEmailExist'])->name('email.exist');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

Route::get('/verify-id', [RenderController::class, 'verifyId'])->name('verify-id');
Route::get('/register', [RenderController::class, 'register'])->name('register')->middleware('admin.register');
Route::post('/auth/verify-id', [AuthController::class, 'verifyIdNumber'])->name('auth.verify-id');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/register/visitor', [AuthController::class, 'registerVisitor'])->name('register.visitor');


Route::middleware('auth')->group(function () {
    Route::get('/notes', [RenderController::class, 'notes'])->name('notes.index');
    Route::get('/dashboard', [RenderController::class, 'dashboard'])->name('dashboard');
       // Facility Routes - FIXED
    Route::get('/facilities', [RenderController::class, 'facility'])->name('facility.get');

    Route::get('/map', [RenderController::class, 'renderMap'])->name('map.get');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    require __DIR__.'/marker/marker.php';
    require __DIR__.'/facility/facility.php';
    require __DIR__.'/feedback/feedback.php';
    require __DIR__.'/logs/searchlog.php';
    require __DIR__.'/auth/auth.php';
    require __DIR__.'/report/report.php';
    require __DIR__.'/route/route.php';
    require __DIR__.'/auth/profile/profile.php';

    Route::get('/search-logs', [RenderController::class, 'searchlog'])->name('logs.index');

    Route::get('/student/dashboard/summary', [StudentDashboardController::class, 'summary']);
    Route::get('/student/profile', [StudentProfileController::class, 'show']);
    Route::post('/student/profile', [StudentProfileController::class, 'update']);

    Route::get('/student/classes', [StudentClassController::class, 'index']);
    Route::post('/student/classes', [StudentClassController::class, 'store']);
    Route::put('/student/classes/{class}', [StudentClassController::class, 'update']);
    Route::delete('/student/classes/{class}', [StudentClassController::class, 'destroy']);

    Route::put('/student/schedules/{schedule}', [StudentScheduleController::class, 'update']);
    Route::delete('/student/schedules/{schedule}', [StudentScheduleController::class, 'destroy']);

    Route::get('/student/events', [StudentEventController::class, 'index']);
    Route::post('/student/events', [StudentEventController::class, 'store']);
    Route::put('/student/events/{event}', [StudentEventController::class, 'update']);
    Route::delete('/student/events/{event}', [StudentEventController::class, 'destroy']);

    Route::get('/student/notes', [StudentNoteController::class, 'index']);
    Route::post('/student/notes', [StudentNoteController::class, 'store']);
    Route::put('/student/notes/{note}', [StudentNoteController::class, 'update']);
    Route::delete('/student/notes/{note}', [StudentNoteController::class, 'destroy']);

    Route::get('/student/favorites', [StudentFavoriteController::class, 'index']);
    Route::post('/student/favorites', [StudentFavoriteController::class, 'store']);
    Route::put('/student/favorites/{favorite}', [StudentFavoriteController::class, 'update']);
    Route::delete('/student/favorites/{favorite}', [StudentFavoriteController::class, 'destroy']);

    Route::get('/student/routes', [StudentRouteController::class, 'index']);
    Route::post('/student/routes', [StudentRouteController::class, 'store']);
    Route::put('/student/routes/{route}', [StudentRouteController::class, 'update']);
    Route::post('/student/routes/{route}/use', [StudentRouteController::class, 'markUsed']);
    Route::delete('/student/routes/{route}', [StudentRouteController::class, 'destroy']);

    Route::get('/student/todos', [StudentTodoController::class, 'index']);
    Route::post('/student/todos', [StudentTodoController::class, 'store']);
    Route::put('/student/todos/{todo}', [StudentTodoController::class, 'update']);
    Route::post('/student/todos/{todo}/toggle', [StudentTodoController::class, 'toggle']);
    Route::delete('/student/todos/{todo}', [StudentTodoController::class, 'destroy']);

    Route::get('/student/notifications', [StudentNotificationController::class, 'show']);
    Route::post('/student/notifications', [StudentNotificationController::class, 'update']);
    
    Route::post('/student/send-reminder', [App\Http\Controllers\Student\ReminderMailerController::class, 'sendReminder']);

    Route::get('/student/offline-pack', [StudentOfflineController::class, 'pack']);

    // Facility Polygon Routes (Admin only)
    Route::post('/facilities/polygons', [FacilityPolygonController::class, 'store']);
    Route::get('/facilities/polygons/{facilityPolygon}', [FacilityPolygonController::class, 'show']);
    Route::put('/facilities/polygons/{facilityPolygon}', [FacilityPolygonController::class, 'update']);
    Route::delete('/facilities/polygons/{facilityPolygon}', [FacilityPolygonController::class, 'destroy']);

    // Admin Allowlist Routes
    Route::prefix('admin')->group(function () {
        Route::get('/allowlist', [\App\Http\Controllers\Admin\AllowlistController::class, 'index'])->name('admin.allowlist');
        Route::post('/allowlist/upload', [\App\Http\Controllers\Admin\AllowlistController::class, 'uploadCSV'])->name('admin.allowlist.upload');
        Route::delete('/allowlist/{id}', [\App\Http\Controllers\Admin\AllowlistController::class, 'destroy'])->name('admin.allowlist.destroy');
        
        // Feedback Dashboard Routes
        Route::get('/feedback', [\App\Http\Controllers\Admin\FeedbackDashboardController::class, 'index'])->name('admin.feedback');
        Route::get('/feedback/export', [\App\Http\Controllers\Admin\FeedbackDashboardController::class, 'export'])->name('admin.feedback.export');

        // Map Layer Routes
        Route::get('/map-layers', [\App\Http\Controllers\Admin\MapLayerController::class, 'index'])->name('admin.map-layers.index');
        Route::post('/map-layers/upload', [\App\Http\Controllers\Admin\MapLayerController::class, 'upload'])->name('admin.map-layers.upload');
        Route::delete('/map-layers/{id}', [\App\Http\Controllers\Admin\MapLayerController::class, 'destroy'])->name('admin.map-layers.destroy');
        Route::patch('/map-layers/{id}/toggle', [\App\Http\Controllers\Admin\MapLayerController::class, 'toggle'])->name('admin.map-layers.toggle');
    });

    Route::get('/map-layers/active', [\App\Http\Controllers\Admin\MapLayerController::class, 'getActiveLayers'])->name('map-layers.active');

});
    require __DIR__.'/note/note.php';

// Geocoding API endpoint (accessible by guests)
Route::get('/api/geocode/reverse', [GeocodingController::class, 'reverseGeocode'])->name('geocode.reverse');

// PWA Assets Routing - Ensures browser detection works from root /
Route::get('/manifest.webmanifest', function () {
    return response()->file(public_path('build/manifest.webmanifest'), [
        'Content-Type' => 'application/manifest+json'
    ]);
});

Route::get('/sw.js', function () {
    return response()->file(public_path('build/sw.js'), [
        'Content-Type' => 'application/javascript'
    ]);
});

Route::get('/workbox-{hash}.js', function ($hash) {
    return response()->file(public_path("build/workbox-{$hash}.js"), [
        'Content-Type' => 'application/javascript'
    ]);
});
