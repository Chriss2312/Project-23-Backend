<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Department;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Dashboard",
 *     description="API Endpoints for dashboard statistics"
 * )
 */
class DashboardController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/dashboard/stats",
     *     tags={"Dashboard"},
     *     summary="Get overall dashboard statistics",
     *     @OA\Response(
     *         response=200,
     *         description="Dashboard statistics retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="total_students", type="integer"),
     *             @OA\Property(property="new_students_this_week", type="integer"),
     *             @OA\Property(property="todays_attendance_percentage", type="number"),
     *             @OA\Property(property="attendance_change", type="number"),
     *             @OA\Property(property="low_attendance_count", type="integer")
     *         )
     *     )
     * )
     */
    public function getStats()
    {
        $today = Carbon::today();
        $lastWeek = Carbon::now()->subWeek();

        // Get total students and new students this week
        $totalStudents = Student::count();
        $newStudentsThisWeek = Student::where('created_at', '>=', $lastWeek)->count();

        // Calculate today's attendance percentage
        $todayAttendanceCount = Attendance::whereDate('created_at', $today)->distinct('student_id')->count();
        $todaysAttendancePercentage = $totalStudents > 0 ? ($todayAttendanceCount / $totalStudents) * 100 : 0;

        // Calculate yesterday's attendance for comparison
        $yesterdayAttendanceCount = Attendance::whereDate('created_at', $today->copy()->subDay())
            ->distinct('student_id')
            ->count();
        $yesterdayAttendancePercentage = $totalStudents > 0 ? ($yesterdayAttendanceCount / $totalStudents) * 100 : 0;
        $attendanceChange = $todaysAttendancePercentage - $yesterdayAttendancePercentage;

        // Get count of students with low attendance (below 75%)
        // First, get the total number of distinct class days
        $totalClassDays = Attendance::select(DB::raw('COUNT(DISTINCT DATE(created_at)) as total_days'))
            ->first()
            ->total_days;

        if ($totalClassDays > 0) {
            // Calculate attendance percentage for each student
            $lowAttendanceCount = DB::table('students')
                ->leftJoin('attendances', 'students.id', '=', 'attendances.student_id')
                ->select(
                    'students.id',
                    DB::raw('COUNT(DISTINCT DATE(attendances.created_at)) as days_present'),
                    DB::raw("(COUNT(DISTINCT DATE(attendances.created_at)) / $totalClassDays * 100) as attendance_percentage")
                )
                ->groupBy('students.id')
                ->havingRaw('attendance_percentage < 75 OR attendance_percentage IS NULL')
                ->count();
        } else {
            $lowAttendanceCount = 0;
        }

        return response()->json([
            'total_students' => $totalStudents,
            'new_students_this_week' => $newStudentsThisWeek,
            'todays_attendance_percentage' => round($todaysAttendancePercentage, 2),
            'attendance_change' => round($attendanceChange, 2),
            'low_attendance_count' => $lowAttendanceCount
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/dashboard/live-feed",
     *     tags={"Dashboard"},
     *     summary="Get live attendance feed",
     *     @OA\Response(
     *         response=200,
     *         description="Live attendance feed retrieved successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="time", type="string"),
     *                 @OA\Property(property="status", type="string"),
     *                 @OA\Property(property="course", type="string")
     *             )
     *         )
     *     )
     * )
     */
    public function getLiveFeed()
    {
        $recentAttendances = Attendance::with(['student', 'student.department'])
            ->whereDate('created_at', Carbon::today())
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get()
            ->map(function ($attendance) {
                return [
                    'id' => $attendance->id,
                    'name' => $attendance->student->full_name,
                    'time' => $attendance->created_at->diffForHumans(),
                    'status' => 'Present',
                    'course' => $attendance->student->department->name
                ];
            });

        return response()->json($recentAttendances);
    }

    /**
     * @OA\Get(
     *     path="/api/dashboard/department-attendance",
     *     tags={"Dashboard"},
     *     summary="Get attendance by department",
     *     @OA\Response(
     *         response=200,
     *         description="Department attendance statistics retrieved successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="attendance", type="number")
     *             )
     *         )
     *     )
     * )
     */
    public function getDepartmentAttendance()
    {
        $departments = Department::with(['students', 'students.attendances'])
            ->get()
            ->map(function ($department) {
                $totalStudents = $department->students->count();
                $totalClasses = Attendance::distinct('created_at')->count();
                
                if ($totalStudents === 0 || $totalClasses === 0) {
                    return [
                        'name' => $department->name,
                        'attendance' => 0
                    ];
                }

                $totalAttendance = $department->students->flatMap(function ($student) {
                    return $student->attendances;
                })->count();

                $attendancePercentage = ($totalAttendance / ($totalStudents * $totalClasses)) * 100;

                return [
                    'name' => $department->name,
                    'attendance' => round($attendancePercentage, 2)
                ];
            });

        return response()->json($departments);
    }

    /**
     * @OA\Get(
     *     path="/api/dashboard/recent-attendance",
     *     tags={"Dashboard"},
     *     summary="Get recent attendance records",
     *     @OA\Response(
     *         response=200,
     *         description="Recent attendance records retrieved successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="studentId", type="string"),
     *                 @OA\Property(property="time", type="string"),
     *                 @OA\Property(property="date", type="string"),
     *                 @OA\Property(property="subject", type="string"),
     *                 @OA\Property(property="status", type="string")
     *             )
     *         )
     *     )
     * )
     */
    public function getRecentAttendance()
    {
        $recentAttendances = Attendance::with(['student', 'student.department'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->map(function ($attendance) {
                return [
                    'id' => $attendance->id,
                    'name' => $attendance->student->full_name,
                    'studentId' => $attendance->student->student_id,
                    'time' => $attendance->created_at->format('h:i A'),
                    'date' => $attendance->created_at->isToday() ? 'Today' : $attendance->created_at->format('M d, Y'),
                    'subject' => $attendance->student->department->name,
                    'status' => 'Present'
                ];
            });

        return response()->json($recentAttendances);
    }
} 