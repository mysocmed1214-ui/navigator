<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SearchLog;
use App\Models\Guest;
use App\Models\Facility;
use App\Models\Feedback;
use Carbon\Carbon;

class RealDataSeeder extends Seeder
{
    public function run()
    {
        $guests = Guest::all();
        $facilities = Facility::all();

        if ($guests->isEmpty()) {
            $guests = collect([
                Guest::create(['name' => 'Luisito Francisco', 'role' => 'student', 'id_number' => '2021-001', 'email' => 'luis@campus.edu']),
                Guest::create(['name' => 'Maria Santos', 'role' => 'faculty', 'id_number' => 'F-102', 'email' => 'maria@campus.edu']),
            ]);
        }

        $queries = $facilities->pluck('name')->toArray();
        if (empty($queries)) $queries = ['Admin Building', 'Canteen', 'Library', 'IT Building', 'Gymnasium'];

        // Add 15 Search Logs across the last 10 days
        for ($i = 0; $i < 15; $i++) {
            SearchLog::create([
                'guest_id' => $guests->random()->id,
                'query' => $queries[array_rand($queries)],
                'search_at' => Carbon::now()->subDays(rand(0, 10))->subHours(rand(0, 23)),
            ]);
        }

        // Add some feedback to populate charts
        if ($facilities->isNotEmpty()) {
            for ($i = 0; $i < 5; $i++) {
                Feedback::create([
                    'guest_id' => $guests->random()->id,
                    'marker_id' => $facilities->random()->marker_id,
                    'message' => 'Clean and well-maintained facility.',
                ]);
            }
        }
    }
}
