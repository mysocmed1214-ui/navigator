<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'course')) {
                $table->string('course')->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'year_level')) {
                $table->string('year_level', 20)->nullable()->after('course');
            }
            if (!Schema::hasColumn('users', 'preferred_theme')) {
                $table->string('preferred_theme', 20)->nullable()->after('year_level');
            }
            if (!Schema::hasColumn('users', 'preferred_language')) {
                $table->string('preferred_language', 10)->nullable()->after('preferred_theme');
            }
            if (!Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable()->after('preferred_language');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [];

            foreach (['course', 'year_level', 'preferred_theme', 'preferred_language', 'avatar_path'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $columns[] = $column;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
