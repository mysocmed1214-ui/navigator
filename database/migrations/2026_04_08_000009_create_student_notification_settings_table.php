<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('class_reminders')->default(true);
            $table->boolean('route_alerts')->default(true);
            $table->boolean('campus_events')->default(true);
            $table->boolean('emergency_alerts')->default(true);
            $table->boolean('weather_alerts')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_notification_settings');
    }
};
