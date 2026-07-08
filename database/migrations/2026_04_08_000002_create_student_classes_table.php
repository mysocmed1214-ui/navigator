<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject_name');
            $table->string('subject_code', 50)->nullable();
            $table->string('building')->nullable();
            $table->string('room')->nullable();
            $table->string('floor', 20)->nullable();
            $table->string('instructor')->nullable();
            $table->string('color', 20)->default('#2563EB');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_classes');
    }
};
