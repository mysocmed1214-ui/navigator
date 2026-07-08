<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('student_classes', function (Blueprint $table) {
            $table->foreignId('facility_id')->nullable()->after('user_id')->constrained('facilities')->nullOnDelete();
        });

        // Optional: Auto-populate facility_id for existing records based on building name
        try {
            $classes = DB::table('student_classes')->whereNotNull('building')->get();
            foreach ($classes as $class) {
                $facility = DB::table('facilities')
                    ->where('name', $class->building)
                    ->first();
                
                if ($facility) {
                    DB::table('student_classes')
                        ->where('id', $class->id)
                        ->update(['facility_id' => $facility->id]);
                }
            }
        } catch (\Throwable $e) {
            // Silently fail if facilities table doesn't exist or other issues
        }
    }

    public function down(): void
    {
        Schema::table('student_classes', function (Blueprint $table) {
            $table->dropForeign(['facility_id']);
            $table->dropColumn('facility_id');
        });
    }
};
