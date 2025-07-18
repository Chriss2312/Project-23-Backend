<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Timetables",
 *     description="API Endpoints for timetable management"
 * )
 */
class TimetableController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/timetables/today",
     *     tags={"Timetables"},
     *     summary="Get today's classes with their status",
     *     @OA\Response(
     *         response=200,
     *         description="Today's classes retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="ongoing", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="upcoming", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="completed", type="array", @OA\Items(ref="#/components/schemas/Timetable"))
     *         )
     *     )
     * )
     */
    public function getTodayClasses(Request $request)
    {
        $timezone = $request->get('timezone', config('app.timezone'));
        $now = Carbon::now($timezone);
        $currentDayOfWeek = $now->dayOfWeek; // 0 (Sunday) to 6 (Saturday)

        // Get all classes for today
        $todayClasses = Timetable::where('day_of_week', $currentDayOfWeek)
            ->where('is_active', true)
            ->get()
            ->map(function ($timetable) use ($now) {
                // Convert string times to Carbon instances for comparison
                $startTime = Carbon::parse($timetable->start_time)->setDateFrom($now);
                $endTime = Carbon::parse($timetable->end_time)->setDateFrom($now);
                $endTimeWithTolerance = $endTime->copy()->addMinutes($timetable->tolerance_minutes);

                // Calculate attendance statistics
                $totalStudents = $timetable->students()->count();
                $presentStudents = $timetable->attendances()
                    ->whereDate('created_at', $now->toDateString())
                    ->distinct('student_id')
                    ->count();
                $attendanceRate = $totalStudents > 0 ? ($presentStudents / $totalStudents) * 100 : 0;

                return [
                    'id' => $timetable->id,
                    'title' => $timetable->subject,
                    'code' => $timetable->subject_code,
                    'time' => $startTime->format('H:i') . ' - ' . $endTime->format('H:i'),
                    'location' => $timetable->room,
                    'latitude' => $timetable->latitude,
                    'longitude' => $timetable->longitude,
                    'instructor' => $timetable->instructor_name,
                    'totalStudents' => $totalStudents,
                    'studentsPresent' => $presentStudents,
                    'attendanceRate' => round($attendanceRate, 2),
                    'startTime' => $startTime,
                    'endTime' => $endTime,
                    'endTimeWithTolerance' => $endTimeWithTolerance
                ];
            });

        // Categorize classes based on their timing
        $categorizedClasses = [
            'ongoing' => [],
            'upcoming' => [],
            'completed' => []
        ];

        foreach ($todayClasses as $class) {
            if ($now->between($class['startTime'], $class['endTimeWithTolerance'])) {
                $class['status'] = 'In Progress';
                $categorizedClasses['ongoing'][] = $class;
            } elseif ($now->lt($class['startTime'])) {
                $class['status'] = 'Upcoming';
                // Calculate time until class starts
                $startingIn = $now->diffForHumans($class['startTime'], ['parts' => 2]);
                $class['startingIn'] = $startingIn;
                $categorizedClasses['upcoming'][] = $class;
            } else {
                $class['status'] = 'Completed';
                $categorizedClasses['completed'][] = $class;
            }

            // Remove Carbon instances before sending response
            unset($class['startTime'], $class['endTime'], $class['endTimeWithTolerance']);
        }

        return response()->json($categorizedClasses);
    }

    /**
     * @OA\Get(
     *     path="/api/timetables/week",
     *     tags={"Timetables"},
     *     summary="Get all classes for the week",
     *     @OA\Response(
     *         response=200,
     *         description="Weekly classes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="monday", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="tuesday", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="wednesday", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="thursday", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="friday", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="saturday", type="array", @OA\Items(ref="#/components/schemas/Timetable")),
     *             @OA\Property(property="sunday", type="array", @OA\Items(ref="#/components/schemas/Timetable"))
     *         )
     *     )
     * )
     */
    public function getWeeklyClasses(Request $request)
    {
        $timezone = $request->get('timezone', config('app.timezone'));
        $now = Carbon::now($timezone);

        $weeklyClasses = [];
        $dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

        // Get classes for each day
        for ($day = 0; $day <= 6; $day++) {
            $classes = Timetable::where('day_of_week', $day)
                ->where('is_active', true)
                ->orderBy('start_time')
                ->get()
                ->map(function ($timetable) use ($now) {
                    // Convert string times to Carbon instances for comparison
                    $startTime = Carbon::parse($timetable->start_time)->setDateFrom($now);
                    $endTime = Carbon::parse($timetable->end_time)->setDateFrom($now);
                    $endTimeWithTolerance = $endTime->copy()->addMinutes($timetable->tolerance_minutes);
    
                    // Calculate attendance statistics
                    $totalStudents = $timetable->students()->count();
                    $presentStudents = $timetable->attendances()
                        ->whereDate('created_at', $now->toDateString())
                        ->distinct('student_id')
                        ->count();
                    $attendanceRate = $totalStudents > 0 ? ($presentStudents / $totalStudents) * 100 : 0;

                    return [
                        'id' => $timetable->id,
                    'title' => $timetable->subject,
                    'code' => $timetable->subject_code,
                    'time' => $startTime->format('H:i') . ' - ' . $endTime->format('H:i'),
                    'location' => $timetable->room,
                    'latitude' => $timetable->latitude,
                    'longitude' => $timetable->longitude,
                    'instructor' => $timetable->instructor_name,
                    'totalStudents' => $totalStudents,
                    'studentsPresent' => $presentStudents,
                    'attendanceRate' => round($attendanceRate, 2),
                    'startTime' => $startTime,
                    'endTime' => $endTime,
                    'endTimeWithTolerance' => $endTimeWithTolerance
                    ];
                });

            $weeklyClasses[$dayNames[$day]] = $classes;
        }

        return response()->json($weeklyClasses);
    }

    /**
     * @OA\Get(
     *     path="/api/timetables/{id}/details",
     *     tags={"Timetables"},
     *     summary="Get detailed information about a specific class",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Class details retrieved successfully"
     *     )
     * )
     */
    public function getClassDetails($id)
    {
        $timetable = Timetable::with(['students.user'])->findOrFail($id);
        
        $students = $timetable->students->map(function ($student) {
            return [
                'id' => $student->id,
                'student_id' => $student->student_id,
                'name' => $student->user->name,
                'email' => $student->user->email,
                'department' => $student->department ? $student->department->name : null
            ];
        });

        return response()->json([
            'id' => $timetable->id,
            'subject' => $timetable->subject,
            'code' => $timetable->subject_code,
            'day_of_week' => $timetable->day_of_week,
            'time' => $timetable->start_time . ' - ' . $timetable->end_time,
            'room' => $timetable->room,
            'latitude' => $timetable->latitude,
            'longitude' => $timetable->longitude,
            'instructor' => $timetable->instructor_name,
            'students' => $students
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/timetables/{id}/report",
     *     tags={"Timetables"},
     *     summary="Get attendance report for a specific class",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Class report retrieved successfully"
     *     )
     * )
     */
    public function getClassReport($id)
    {
        $timetable = Timetable::with(['students', 'attendances'])->findOrFail($id);
        
        // Get all dates when this class had attendances
        $dates = $timetable->attendances()
            ->select('date')
            ->distinct()
            ->orderBy('date', 'desc')
            ->get()
            ->pluck('date');

        // Calculate attendance statistics
        $totalStudents = $timetable->students()->count();
        $totalSessions = $dates->count();
        
        // Calculate per-student attendance
        $studentAttendance = $timetable->students->map(function ($student) use ($timetable, $dates) {
            $attendedDates = $timetable->attendances()
                ->where('student_id', $student->id)
                ->pluck('date');
            
            $attendanceRate = $dates->count() > 0 
                ? ($attendedDates->count() / $dates->count()) * 100 
                : 0;

            return [
                'student_id' => $student->student_id,
                'name' => $student->user->name,
                'total_sessions' => $dates->count(),
                'sessions_attended' => $attendedDates->count(),
                'attendance_rate' => round($attendanceRate, 2)
            ];
        });

        // Calculate overall statistics
        $overallStats = $dates->map(function ($date) use ($timetable, $totalStudents) {
            $presentCount = $timetable->attendances()
                ->where('date', $date)
                ->distinct('student_id')
                ->count();
            
            return [
                'date' => $date,
                'present' => $presentCount,
                'absent' => $totalStudents - $presentCount,
                'attendance_rate' => $totalStudents > 0 
                    ? round(($presentCount / $totalStudents) * 100, 2) 
                    : 0
            ];
        });

        return response()->json([
            'class_info' => [
                'subject' => $timetable->subject,
                'code' => $timetable->subject_code,
                'total_students' => $totalStudents,
                'total_sessions' => $totalSessions
            ],
            'student_attendance' => $studentAttendance,
            'session_statistics' => $overallStats,
            'overall_attendance_rate' => $totalStudents > 0 && $totalSessions > 0
                ? round(($timetable->attendances()->count() / ($totalStudents * $totalSessions)) * 100, 2)
                : 0
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/timetables/filter",
     *     tags={"Timetables"},
     *     summary="Get filtered timetables by department and day",
     *     @OA\Parameter(
     *         name="department_id",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="day_of_week",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Filtered timetables retrieved successfully"
     *     )
     * )
     */
    public function getFilteredTimetables(Request $request)
    {
        $query = Timetable::query()->where('is_active', true);

        // Apply department filter if provided
        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Apply day filter if provided
        if ($request->has('day_of_week')) {
            $query->where('day_of_week', $request->day_of_week);
        }

        // Get the filtered timetables
        $timetables = $query->get()->map(function ($timetable) {
            return [
                'id' => $timetable->id,
                'subject' => $timetable->subject,
                'instructor_name' => $timetable->instructor_name,
                'subject_code' => $timetable->subject_code,
                'department_id' => $timetable->department_id,
                'day_of_week' => $timetable->day_of_week,
                'start_time' => $timetable->start_time,
                'end_time' => $timetable->end_time,
                'room' => $timetable->room,
                'is_active' => $timetable->is_active,
                'semester' => $timetable->semester,
                'academic_year' => $timetable->academic_year,
                'tolerance_minutes' => $timetable->tolerance_minutes,
                'timezone' => $timetable->timezone
            ];
        });

        return response()->json($timetables);
    }
} 