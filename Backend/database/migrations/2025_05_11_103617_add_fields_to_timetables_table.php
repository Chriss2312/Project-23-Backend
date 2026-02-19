<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            // Add new columns
            $table->boolean('is_active')->default(true)->after('room');
            $table->string('semester')->nullable()->after('is_active');
            $table->string('academic_year')->nullable()->after('semester');
            $table->integer('tolerance_minutes')->default(15)->after('academic_year');
            
            // Add indexes for better query performance
            $table->index('day_of_week', 'timetables_day_of_week_index');
            $table->index('is_active', 'timetables_is_active_index');
            $table->index(['day_of_week', 'is_active'], 'timetables_day_is_active_index');
        });

        // Update existing time columns to ensure proper time format
        DB::statement('ALTER TABLE timetables MODIFY start_time TIME');
        DB::statement('ALTER TABLE timetables MODIFY end_time TIME');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            // Drop indexes
            $table->dropIndex('timetables_day_of_week_index');
            $table->dropIndex('timetables_is_active_index');
            $table->dropIndex('timetables_day_is_active_index');
            
            // Drop new columns
            $table->dropColumn([
                'is_active',
                'semester',
                'academic_year',
                'tolerance_minutes'
            ]);
        });
    }
};
