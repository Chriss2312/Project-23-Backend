<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Student;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Analytics",
 *     description="API Endpoints for attendance analytics"
 * )
 */
class AnalyticsController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/analytics/overview",
     *     tags={"Analytics"},
     *     summary="Get overview statistics",
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", enum={"week", "month", "semester", "year"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             @OA\Property(property="overall_attendance_rate", type="number", format="float"),
     *             @OA\Property(property="attendance_rate_change", type="number", format="float"),
     *             @OA\Property(property="total_classes", type="integer"),
     *             @OA\Property(property="total_classes_change", type="integer"),
     *             @OA\Property(property="students_below_threshold", type="integer"),
     *             @OA\Property(property="students_below_threshold_change", type="integer")
     *         )
     *     )
     * )
     */
    public function getOverview(Request $request)
    {
        $period = $request->get('period', 'semester');
        $now = Carbon::now();
        
        // Define date range based on period
        switch ($period) {
            case 'week':
                $startDate = $now->copy()->startOfWeek();
                $endDate = $now->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            case 'semester':
            default:
                // Assuming semester starts in January or July
                $startDate = $now->month >= 7 
                    ? $now->copy()->setMonth(7)->startOfMonth()
                    : $now->copy()->setMonth(1)->startOfMonth();
                $endDate = $now->month >= 7
                    ? $now->copy()->setMonth(12)->endOfMonth()
                    : $now->copy()->setMonth(6)->endOfMonth();
        }

        // Calculate overall attendance rate
        $totalAttendances = Attendance::whereBetween('created_at', [$startDate, $endDate])->count();
        $totalPossibleAttendances = Timetable::whereBetween('created_at', [$startDate, $endDate])
            ->sum(DB::raw('(SELECT COUNT(*) FROM students WHERE department_id = timetables.department_id)'));
        $attendanceRate = $totalPossibleAttendances > 0 
            ? ($totalAttendances / $totalPossibleAttendances) * 100 
            : 0;

        // Get previous period stats for comparison
        $previousStartDate = $startDate->copy()->subMonths(6);
        $previousEndDate = $endDate->copy()->subMonths(6);
        $previousAttendances = Attendance::whereBetween('created_at', [$previousStartDate, $previousEndDate])->count();
        $previousPossibleAttendances = Timetable::whereBetween('created_at', [$previousStartDate, $previousEndDate])
            ->sum(DB::raw('(SELECT COUNT(*) FROM students WHERE department_id = timetables.department_id)'));
        $previousRate = $previousPossibleAttendances > 0 
            ? ($previousAttendances / $previousPossibleAttendances) * 100 
            : 0;

        // Calculate total classes conducted
        $totalClasses = Timetable::whereBetween('created_at', [$startDate, $endDate])->count();
        $previousTotalClasses = Timetable::whereBetween('created_at', [$previousStartDate, $previousEndDate])->count();

        // Calculate students below threshold (e.g., 75% attendance)
        $threshold = 75;
        $studentsAtRisk = Student::whereHas('attendances', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }, '<', DB::raw("(SELECT COUNT(*) FROM timetables WHERE department_id = students.department_id) * 0.75"))
        ->count();

        $previousStudentsAtRisk = Student::whereHas('attendances', function ($query) use ($previousStartDate, $previousEndDate) {
            $query->whereBetween('created_at', [$previousStartDate, $previousEndDate]);
        }, '<', DB::raw("(SELECT COUNT(*) FROM timetables WHERE department_id = students.department_id) * 0.75"))
        ->count();

        return response()->json([
            'overall_attendance_rate' => round($attendanceRate, 1),
            'attendance_rate_change' => round($attendanceRate - $previousRate, 1),
            'total_classes' => $totalClasses,
            'total_classes_change' => $totalClasses - $previousTotalClasses,
            'students_below_threshold' => $studentsAtRisk,
            'students_below_threshold_change' => $previousStudentsAtRisk - $studentsAtRisk
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/analytics/attendance-by-day",
     *     tags={"Analytics"},
     *     summary="Get attendance statistics by day of week",
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="day", type="string"),
     *                 @OA\Property(property="attendance_rate", type="number", format="float")
     *             )
     *         )
     *     )
     * )
     */
    public function getAttendanceByDay()
    {
        $stats = DB::table('attendances')
            ->join('timetables', 'attendances.timetable_id', '=', 'timetables.id')
            ->select(
                'timetables.day_of_week',
                'timetables.department_id',
                DB::raw('COUNT(*) as total_attendances'),
                DB::raw('(SELECT COUNT(*) FROM students WHERE department_id = timetables.department_id) as total_possible')
            )
            ->groupBy('timetables.day_of_week', 'timetables.department_id')
            ->get()
            ->groupBy('day_of_week')
            ->map(function ($group) {
                $totalAttendances = $group->sum('total_attendances');
                $totalPossible = $group->sum('total_possible');
                return [
                    'day' => $group[0]->day_of_week,
                    'attendance_rate' => $totalPossible > 0 
                        ? round(($totalAttendances / $totalPossible) * 100, 1)
                        : 0
                ];
            })
            ->values();

        return response()->json($stats);
    }

    /**
     * @OA\Get(
     *     path="/api/analytics/attendance-by-time",
     *     tags={"Analytics"},
     *     summary="Get attendance statistics by time of day",
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="time_range", type="string"),
     *                 @OA\Property(property="attendance_rate", type="number", format="float")
     *             )
     *         )
     *     )
     * )
     */
    public function getAttendanceByTime()
    {
        $timeRanges = [
            ['08:00:00', '10:00:00'],
            ['10:00:00', '12:00:00'],
            ['12:00:00', '14:00:00'],
            ['14:00:00', '16:00:00'],
            ['16:00:00', '18:00:00']
        ];

        $stats = collect($timeRanges)->map(function ($range) {
            $attendances = DB::table('attendances')
                ->join('timetables', 'attendances.timetable_id', '=', 'timetables.id')
                ->where('timetables.start_time', '>=', $range[0])
                ->where('timetables.start_time', '<', $range[1])
                ->count();

            $totalPossible = DB::table('timetables')
                ->where('start_time', '>=', $range[0])
                ->where('start_time', '<', $range[1])
                ->sum(DB::raw('(SELECT COUNT(*) FROM students WHERE department_id = timetables.department_id)'));

            return [
                'time_range' => substr($range[0], 0, 5) . '-' . substr($range[1], 0, 5),
                'attendance_rate' => $totalPossible > 0 ? round(($attendances / $totalPossible) * 100, 1) : 0
            ];
        });

        return response()->json($stats);
    }

    /**
     * @OA\Get(
     *     path="/api/analytics/monthly-trend",
     *     tags={"Analytics"},
     *     summary="Get monthly attendance trends",
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="month", type="string"),
     *                 @OA\Property(property="attendance_rate", type="number", format="float")
     *             )
     *         )
     *     )
     * )
     */
    public function getMonthlyTrend()
    {
        $stats = DB::table('attendances')
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as total_attendances')
            )
            ->whereRaw('created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                $totalPossible = DB::table('timetables')
                    ->whereRaw('DATE_FORMAT(created_at, "%Y-%m") = ?', [$item->month])
                    ->sum(DB::raw('(SELECT COUNT(*) FROM students WHERE department_id = timetables.department_id)'));

                return [
                    'month' => Carbon::parse($item->month)->format('M'),
                    'attendance_rate' => $totalPossible > 0 
                        ? round(($item->total_attendances / $totalPossible) * 100, 1)
                        : 0
                ];
            });

        return response()->json($stats);
    }

    /**
     * @OA\Get(
     *     path="/api/analytics/department-stats",
     *     tags={"Analytics"},
     *     summary="Get attendance statistics by department",
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="attendance_rate", type="number", format="float"),
     *                 @OA\Property(property="trend", type="string", enum={"up", "down", "stable"}),
     *                 @OA\Property(property="total_classes", type="integer"),
     *                 @OA\Property(property="total_students", type="integer"),
     *                 @OA\Property(property="at_risk_students", type="integer")
     *             )
     *         )
     *     )
     * )
     */
    public function getDepartmentStats()
    {
        $stats = Department::with(['students', 'timetables'])
            ->get()
            ->map(function ($department) {
                $totalAttendances = Attendance::whereHas('timetable', function ($query) use ($department) {
                    $query->where('department_id', $department->id);
                })->count();

                $totalPossibleAttendances = $department->students()->count() * $department->timetables()->count();
                $attendanceRate = $totalPossibleAttendances > 0 
                    ? round(($totalAttendances / $totalPossibleAttendances) * 100, 1)
                    : 0;

                // Calculate trend
                $previousMonthAttendances = Attendance::whereHas('timetable', function ($query) use ($department) {
                    $query->where('department_id', $department->id);
                })->whereMonth('created_at', '=', now()->subMonth()->month)->count();

                $currentMonthAttendances = Attendance::whereHas('timetable', function ($query) use ($department) {
                    $query->where('department_id', $department->id);
                })->whereMonth('created_at', '=', now()->month)->count();

                $trend = $previousMonthAttendances > 0 
                    ? ($currentMonthAttendances > $previousMonthAttendances ? 'up' : 'down')
                    : 'stable';

                // Get at-risk students using a subquery approach
                $atRiskStudents = DB::table('students')
                    ->where('department_id', '=', DB::raw("'" . $department->id . "'"))
                    ->whereExists(function ($query) use ($department) {
                        $query->select(DB::raw(1))
                            ->from('attendances')
                            ->join('timetables', 'attendances.timetable_id', '=', 'timetables.id')
                            ->whereRaw('attendances.student_id = students.id')
                            ->whereRaw('timetables.department_id = ?', [$department->id])
                            ->havingRaw('COUNT(*) < (SELECT COUNT(*) * 0.75 FROM timetables WHERE department_id = ?)', [$department->id])
                            ->groupBy('attendances.student_id');
                    })
                    ->count();

                return [
                    'name' => $department->name,
                    'attendance_rate' => $attendanceRate,
                    'trend' => $trend,
                    'total_classes' => $department->timetables()->count(),
                    'total_students' => $department->students()->count(),
                    'at_risk_students' => $atRiskStudents
                ];
            });

        return response()->json($stats);
    }

    /**
     * @OA\Get(
     *     path="/api/analytics/student-stats",
     *     tags={"Analytics"},
     *     summary="Get student attendance statistics",
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="distribution",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="range", type="string"),
     *                     @OA\Property(property="count", type="integer")
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="top_students",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="name", type="string"),
     *                     @OA\Property(property="id", type="string"),
     *                     @OA\Property(property="department", type="string"),
     *                     @OA\Property(property="year", type="string"),
     *                     @OA\Property(property="attendance_rate", type="number", format="float"),
     *                     @OA\Property(property="consecutive_days", type="integer")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getStudentStats()
    {
        // Get attendance distribution using a modified query approach
        $distribution = DB::table('students')
            ->leftJoin('attendances', 'students.id', '=', 'attendances.student_id')
            ->leftJoin('timetables', 'attendances.timetable_id', '=', 'timetables.id')
            ->select(
                'students.id',
                'students.department_id',
                DB::raw('COUNT(DISTINCT attendances.id) as attendance_count'),
                DB::raw('(SELECT COUNT(*) FROM timetables t2 WHERE t2.department_id = students.department_id) as total_classes')
            )
            ->groupBy('students.id', 'students.department_id')
            ->get()
            ->map(function ($student) {
                $attendanceRate = $student->total_classes > 0 
                    ? ($student->attendance_count * 100.0 / $student->total_classes)
                    : 0;

                if ($attendanceRate < 60) {
                    return ['range' => '< 60%', 'sort_order' => 1];
                } elseif ($attendanceRate < 70) {
                    return ['range' => '60-70%', 'sort_order' => 2];
                } elseif ($attendanceRate < 80) {
                    return ['range' => '70-80%', 'sort_order' => 3];
                } elseif ($attendanceRate < 90) {
                    return ['range' => '80-90%', 'sort_order' => 4];
                } else {
                    return ['range' => '90-100%', 'sort_order' => 5];
                }
            })
            ->groupBy('range')
            ->map(function ($group) {
                return [
                    'range' => $group->first()['range'],
                    'count' => count($group)
                ];
            })
            ->sortBy('sort_order')
            ->values()
            ->all();

        // Get top students with specific columns
        $topStudents = Student::select(
                'students.id',
                'students.full_name',
                'students.student_id',
                'students.department_id',
                'students.created_at',
                'students.user_id',
                DB::raw('COUNT(DISTINCT attendances.id) as total_attendances'),
                DB::raw('(SELECT COUNT(*) FROM timetables WHERE department_id = students.department_id) as total_classes')
            )
            ->leftJoin('attendances', 'students.id', '=', 'attendances.student_id')
            ->groupBy(
                'students.id',
                'students.full_name',
                'students.student_id',
                'students.department_id',
                'students.created_at',
                'students.user_id'
            )
            ->having(DB::raw('CASE WHEN total_classes > 0 THEN (total_attendances / total_classes * 100) ELSE 0 END'), '>=', 90)
            ->with('department')
            ->limit(5)
            ->get()
            ->map(function ($student) {
                return [
                    'name' => $student->full_name,
                    'id' => $student->student_id,
                    'department' => $student->department->name,
                    'year' => Carbon::parse($student->created_at)->diffInYears(now()) + 1 . ' Year',
                    'attendance_rate' => $student->total_classes > 0 
                        ? round(($student->total_attendances / $student->total_classes) * 100, 1)
                        : 0,
                    'consecutive_days' => $this->getConsecutiveDays($student->id)
                ];
            });

        return response()->json([
            'distribution' => $distribution,
            'top_students' => $topStudents
        ]);
    }

    private function getConsecutiveDays($studentId)
    {
        $attendances = Attendance::where('student_id', $studentId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->pluck('created_at')
            ->map(function ($date) {
                return $date->format('Y-m-d');
            })
            ->unique();

        $consecutiveDays = 0;
        $currentDate = Carbon::today();

        while ($attendances->contains($currentDate->format('Y-m-d'))) {
            $consecutiveDays++;
            $currentDate->subDay();
        }

        return $consecutiveDays;
    }
}