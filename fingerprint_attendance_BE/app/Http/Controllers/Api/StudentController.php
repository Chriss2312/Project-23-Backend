<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Students",
 *     description="API Endpoints for student management"
 * )
 */
class StudentController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/students",
     *     tags={"Students"},
     *     summary="Get all students",
     *     @OA\Response(
     *         response=200,
     *         description="List of students",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="user_id", type="string"),
     *                 @OA\Property(property="student_id", type="string"),
     *                 @OA\Property(property="full_name", type="string"),
     *                 @OA\Property(property="user", type="object",
     *                     @OA\Property(property="name", type="string"),
     *                     @OA\Property(property="email", type="string")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index()
    {
        $students = Student::with('user')->get();
        return response()->json($students);
    }

    /**
     * @OA\Get(
     *     path="/api/students/{id}",
     *     tags={"Students"},
     *     summary="Get student details",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Student ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student details",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="string"),
     *             @OA\Property(property="user_id", type="string"),
     *             @OA\Property(property="student_id", type="string"),
     *             @OA\Property(property="full_name", type="string"),
     *             @OA\Property(property="user", type="object"),
     *             @OA\Property(property="attendances", type="array",
     *                 @OA\Items(type="object")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Student not found"
     *     )
     * )
     */
    public function show($id)
    {
        $student = Student::with(['user', 'attendances.timetable'])->findOrFail($id);
        return response()->json($student);
    }

    /**
     * @OA\Get(
     *     path="/api/students/search",
     *     tags={"Students"},
     *     summary="Search students by name or student ID",
     *     @OA\Parameter(
     *         name="query",
     *         in="query",
     *         required=true,
     *         description="Search query",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of matching students",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="student_id", type="string"),
     *                 @OA\Property(property="full_name", type="string"),
     *                 @OA\Property(property="user", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function search(Request $request)
    {
        $query = $request->get('query');
        
        $students = Student::with('user')
            ->where('full_name', 'like', "%{$query}%")
            ->orWhere('student_id', 'like', "%{$query}%")
            ->get();
            
        return response()->json($students);
    }

    /**
     * @OA\Get(
     *     path="/api/students/stats",
     *     tags={"Students"},
     *     summary="Get student statistics with attendance data",
     *     @OA\Response(
     *         response=200,
     *         description="Student statistics retrieved successfully"
     *     )
     * )
     */
    public function getStats(Request $request)
    {
        $departmentFilter = $request->query('department');
        $attendanceFilter = $request->query('attendance'); // 'low', 'perfect', 'all'

        // Base query for students with their departments and users
        $query = Student::with(['department', 'user'])
            ->select('students.*')
            ->join('users', 'students.user_id', '=', 'users.id')
            ->when($departmentFilter, function ($q) use ($departmentFilter) {
                return $q->whereHas('department', function ($q) use ($departmentFilter) {
                    $q->where('name', $departmentFilter);
                });
            });

        // Get total class days in the current semester
        $totalClassDays = Attendance::select('date')
            ->distinct()
            ->count();

        // Add attendance statistics for each student
        $students = $query->get()->map(function ($student) use ($totalClassDays) {
            $attendedDays = $student->attendances()
                ->distinct('date')
                ->count();

            $attendanceRate = $totalClassDays > 0 
                ? ($attendedDays / $totalClassDays) * 100 
                : 0;

            // Get the last attendance date
            $lastAttendance = $student->attendances()
                ->latest('date')
                ->first();

            return [
                'id' => $student->id,
                'student_id' => $student->student_id,
                'name' => $student->user->name,
                'email' => $student->user->email,
                'department' => $student->department ? $student->department->name : null,
                'total_classes' => $totalClassDays,
                'classes_attended' => $attendedDays,
                'attendance_rate' => round($attendanceRate, 2),
                'last_attendance' => $lastAttendance ? $lastAttendance->date : null,
                'status' => $this->getAttendanceStatus($attendanceRate)
            ];
        });

        // Filter by attendance if specified
        if ($attendanceFilter) {
            $students = $students->filter(function ($student) use ($attendanceFilter) {
                if ($attendanceFilter === 'low') {
                    return $student['attendance_rate'] < 75;
                } elseif ($attendanceFilter === 'perfect') {
                    return $student['attendance_rate'] >= 90;
                }
                return true;
            })->values();
        }

        // Get department list for filters
        $departments = DB::table('departments')->pluck('name');

        // Calculate summary statistics
        $totalStudents = $students->count();
        $lowAttendanceCount = $students->where('attendance_rate', '<', 75)->count();
        $perfectAttendanceCount = $students->where('attendance_rate', '>=', 90)->count();

        return response()->json([
            'students' => $students,
            'departments' => $departments,
            'summary' => [
                'total_students' => $totalStudents,
                'low_attendance_count' => $lowAttendanceCount,
                'perfect_attendance_count' => $perfectAttendanceCount
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/students/{id}/stats",
     *     tags={"Students"},
     *     summary="Get detailed statistics for a specific student",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Student ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student statistics retrieved successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Student not found"
     *     )
     * )
     */
    public function getDetailedStats(Request $request, $id)
    {
        $student = Student::with(['user', 'department'])->findOrFail($id);
        $timetables = $student->timetables()->with('department')->get();
        $allAttendances = Attendance::where('student_id', $student->id)->orderBy('date')->get();

        $classDetails = [];
        $totalSessionsOccurred = 0;
        $totalSessionsAttended = 0;

        // Use the date of the first attendance as the start of the tracking period.
        $firstAttendanceDate = $allAttendances->first()->date ?? null;
        $startDate = $firstAttendanceDate ? Carbon::parse($firstAttendanceDate) : Carbon::now();
        $endDate = Carbon::now();

        foreach ($timetables as $timetable) {
            $attendancesForClass = $allAttendances->where('timetable_id', $timetable->id);
            
            // Calculate how many times this class day has occurred since the start date.
            $sessionsOccurredForClass = $startDate->diffInDaysFiltered(function(Carbon $date) use ($timetable) {
                return $date->dayOfWeek === $timetable->day_of_week;
            }, $endDate);

            if ($sessionsOccurredForClass < 0) $sessionsOccurredForClass = 0;

            $sessionsAttended = $attendancesForClass->count();
            $sessionsMissed = $sessionsOccurredForClass > $sessionsAttended ? $sessionsOccurredForClass - $sessionsAttended : 0;
            
            $classDetails[] = [
                'timetable_info' => $timetable,
                'class_stats' => [
                    'total_sessions_occurred' => $sessionsOccurredForClass,
                    'sessions_attended' => $sessionsAttended,
                    'sessions_missed' => $sessionsMissed,
                    'attendance_rate' => $sessionsOccurredForClass > 0 ? round(($sessionsAttended / $sessionsOccurredForClass) * 100, 2) : 0,
                ],
                'attendance_records' => $attendancesForClass->map(function ($att) {
                    return [
                        'date' => $att->date,
                        'time_in' => $att->time_in,
                        'status' => $att->status ?? 'unknown'
                    ];
                })
            ];

            $totalSessionsOccurred += $sessionsOccurredForClass;
            $totalSessionsAttended += $sessionsAttended;
        }
        
        $totalSessionsMissed = $totalSessionsOccurred > $totalSessionsAttended ? $totalSessionsOccurred - $totalSessionsAttended : 0;

        return response()->json([
            'student_info' => [
                'id' => $student->id,
                'student_id' => $student->student_id,
                'name' => $student->user->name,
                'email' => $student->user->email,
                'department' => $student->department->name ?? null,
            ],
            'overall_stats' => [
                'total_classes_enrolled' => $timetables->count(),
                'total_sessions_occurred' => $totalSessionsOccurred,
                'total_sessions_attended' => $totalSessionsAttended,
                'total_sessions_missed' => $totalSessionsMissed,
                'overall_attendance_rate' => $totalSessionsOccurred > 0 ? round(($totalSessionsAttended / $totalSessionsOccurred) * 100, 2) : 0,
            ],
            'class_details' => $classDetails,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/students/{id}/attendance",
     *     tags={"Students"},
     *     summary="Get attendance records for a student",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student attendance records retrieved successfully"
     *     )
     * )
     */
    public function getAttendance($id)
    {
        $student = Student::findOrFail($id);
        
        $attendanceRecords = $student->attendances()
            ->with('timetable')
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($attendance) {
                return [
                    'date' => $attendance->date,
                    'time_in' => $attendance->time_in,
                    'subject' => $attendance->timetable->subject,
                    'status' => $this->getAttendanceRecordStatus($attendance)
                ];
            });
            
        return response()->json($attendanceRecords);
    }

    /**
     * @OA\Post(
     *     path="/api/students/{id}/notify",
     *     tags={"Students"},
     *     summary="Send a notification to a student",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"message"},
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notification sent successfully"
     *     )
     * )
     */
    public function sendNotification(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string'
        ]);

        $student = Student::findOrFail($id);
        
        // Here you would integrate with your notification service
        // For now, we'll just return a success response
        
        return response()->json([
            'message' => 'Notification sent successfully'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/students/{id}/mark-absent",
     *     tags={"Students"},
     *     summary="Mark a student as absent for today's classes",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student marked as absent successfully"
     *     )
     * )
     */
    public function markAbsent($id)
    {
        $student = Student::findOrFail($id);
        $today = now()->toDateString();
        
        // Get today's timetables
        $todayTimetables = Timetable::where('day_of_week', now()->dayOfWeek)
            ->where('is_active', true)
            ->get();
            
        foreach ($todayTimetables as $timetable) {
            // Check if attendance already exists
            $existingAttendance = Attendance::where('student_id', $student->id)
                ->where('timetable_id', $timetable->id)
                ->whereDate('date', $today)
                ->first();
                
            if (!$existingAttendance) {
                // Create an absent record
                Attendance::create([
                    'student_id' => $student->id,
                    'timetable_id' => $timetable->id,
                    'date' => $today,
                    'time_in' => null,
                    'is_approved' => true,
                    'status' => 'absent'
                ]);
            }
        }
        
        return response()->json([
            'message' => 'Student marked as absent successfully'
        ]);
    }

    private function getAttendanceStatus($rate)
    {
        if ($rate < 75) {
            return "At Risk";
        } elseif ($rate >= 90) {
            return "Excellent";
        } else {
            return "Good";
        }
    }

    private function getAttendanceRecordStatus(Attendance $attendance)
    {
        if (!$attendance->time_in) {
            return 'absent';
        }

        $startTime = Carbon::parse($attendance->timetable->start_time);
        $timeIn = Carbon::parse($attendance->time_in);
        $toleranceMinutes = $attendance->timetable->tolerance_minutes ?? 15;

        if ($timeIn->lte($startTime)) {
            return 'on_time';
        } elseif ($timeIn->lte($startTime->addMinutes($toleranceMinutes))) {
            return 'late';
        } else {
            return 'very_late';
        }
    }
}
