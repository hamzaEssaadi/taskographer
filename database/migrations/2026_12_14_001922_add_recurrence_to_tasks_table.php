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
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('parent_task_id')
                ->nullable()
                ->after('id')
                ->constrained('tasks')
                ->nullOnDelete();
            $table->string('recurrence')->default('none')->after('priority');
            $table->unsignedSmallInteger('recurrence_interval')->nullable()->after('recurrence');
            $table->date('recurrence_ends_on')->nullable()->after('recurrence_interval');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_task_id');
            $table->dropColumn(['recurrence', 'recurrence_interval', 'recurrence_ends_on']);
        });
    }
};
