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
        Schema::create('attendances', function (Blueprint $table) {
            $table->char('id', 40)->primary();
            $table->char('student_id', 40);
            $table->char('timetable_id', 40);
            $table->date('date');
            $table->time('time_in');
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            $table->foreign('student_id')
                  ->references('id')
                  ->on('students')
                  ->onDelete('cascade');
                  
            $table->foreign('timetable_id')
                  ->references('id')
                  ->on('timetables')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
