<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Timetable;
use Carbon\Carbon;

class TimetableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Set timezone to EAT
        $timezone = 'Africa/Nairobi';
        
        // Create Carbon instance in EAT
        $now = Carbon::now($timezone);
        $currentYear = $now->year;
        $semester = 'Current Semester ' . $currentYear;
        
        // Create a timetable that includes the current time
        $currentTimetable = [
            'subject' => 'Current Test Class',
            'day_of_week' => $now->dayOfWeek,
            'start_time' => '17:00:00', // 5 PM EAT
            'end_time' => '20:00:00',   // 8 PM EAT
            'room' => 'Current Room',
            'is_active' => true,
            'semester' => $semester,
            'academic_year' => $currentYear,
            'tolerance_minutes' => 40
        ];

        // Create another timetable for testing
        $nextTimetable = [
            'subject' => 'Evening Class',
            'day_of_week' => $now->dayOfWeek,
            'start_time' => '18:00:00', // 6 PM EAT
            'end_time' => '21:00:00',   // 9 PM EAT
            'room' => 'Room 101',
            'is_active' => true,
            'semester' => $semester,
            'academic_year' => $currentYear,
            'tolerance_minutes' => 40
        ];

        // Create the timetables
        $current = Timetable::create($currentTimetable);
        $next = Timetable::create($nextTimetable);

        // Log the created timetable details
        $this->command->info('Created timetables for ' . $timezone . ':');
        $this->command->info("Current time: " . $now->format('H:i:s'));
        $this->command->info("Day: {$now->format('l')} ({$now->dayOfWeek})");
        $this->command->info("\nTimetable 1:");
        $this->command->info("Time: {$currentTimetable['start_time']} to {$currentTimetable['end_time']}");
        $this->command->info("\nTimetable 2:");
        $this->command->info("Time: {$nextTimetable['start_time']} to {$nextTimetable['end_time']}");
    }
} 