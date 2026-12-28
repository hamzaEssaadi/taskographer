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
        Schema::table('task_reports', function (Blueprint $table) {
            $table->unsignedInteger('distance_m')->nullable()->after('accuracy');
            $table->boolean('is_mock_location')->default(false)->after('distance_m');
            $table->boolean('location_flagged')->default(false)->after('is_mock_location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_reports', function (Blueprint $table) {
            $table->dropColumn(['distance_m', 'is_mock_location', 'location_flagged']);
        });
    }
};
