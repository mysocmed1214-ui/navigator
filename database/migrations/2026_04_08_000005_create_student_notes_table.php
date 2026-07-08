<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('student_classes')->nullOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
            $table->foreignId('marker_id')->nullable()->constrained('markers')->nullOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('student_class_schedules')->nullOnDelete();
            $table->string('note_type', 20)->default('text');
            $table->text('content')->nullable();
            $table->json('checklist')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('voice_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_notes');
    }
};
