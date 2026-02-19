<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Fingerprint;
use App\Models\Timetable;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Scanner",
 *     description="API Endpoints for fingerprint scanner operations"
 * )
 */
class ScannerController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/scanner/stats",
     *     tags={"Scanner"},
     *     summary="Get current scanner statistics",
     *     description="Returns total scans today, current active class info, and last scan details",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="total_scans_today", type="integer"),
     *             @OA\Property(
     *                 property="current_class",
     *                 type="object",
     *                 nullable=true,
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="subject", type="string"),
     *                 @OA\Property(property="subject_code", type="string"),
     *                 @OA\Property(property="start_time", type="string"),
     *                 @OA\Property(property="end_time", type="string"),
     *                 @OA\Property(property="total_students", type="integer"),
     *                 @OA\Property(property="present_students", type="integer")
     *             ),
     *             @OA\Property(
     *                 property="last_scan",
     *                 type="object",
     *                 nullable=true,
     *                 @OA\Property(property="student_name", type="string"),
     *                 @OA\Property(property="student_id", type="string"),
     *                 @OA\Property(property="timestamp", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error"
     *     )
     * )
     */
    public function getStats()
    {
        try {
            // Get current time and day of week
            $now = Carbon::now();
            $dayOfWeek = $now->dayOfWeek;
            $currentTime = $now->format('H:i:s');

            // Get total scans for today
            $totalScansToday = Attendance::whereDate('created_at', $now->toDateString())->count();

            // Find current active class
            $currentClass = Timetable::where('day_of_week', $dayOfWeek)
                ->where('start_time', '<=', $currentTime)
                ->where('end_time', '>=', $currentTime)
                ->with(['attendances' => function ($query) use ($now) {
                    $query->whereDate('created_at', $now->toDateString());
                }])
                ->first();

            // Get last scan
            $lastScan = Attendance::with('student')
                ->latest()
                ->first();

            $response = [
                'total_scans_today' => $totalScansToday,
            ];

            if ($currentClass) {
                // Get enrolled students count from the students table
                $totalStudents = Student::where('department_id', $currentClass->department_id)->count();
                $presentStudents = $currentClass->attendances->count();

                $response['current_class'] = [
                    'id' => $currentClass->id,
                    'subject' => $currentClass->subject,
                    'subject_code' => $currentClass->subject_code,
                    'start_time' => $currentClass->start_time,
                    'end_time' => $currentClass->end_time,
                    'total_students' => $totalStudents,
                    'present_students' => $presentStudents,
                ];
            }

            if ($lastScan) {
                $response['last_scan'] = [
                    'student_name' => $lastScan->student->name,
                    'student_id' => $lastScan->student->student_id,
                    'timestamp' => $lastScan->created_at,
                ];
            }

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch scanner stats', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/scanner/attendance/{classId}",
     *     tags={"Scanner"},
     *     summary="Get attendance records for current class",
     *     description="Returns list of students with their attendance status for the specified class",
     *     @OA\Parameter(
     *         name="classId",
     *         in="path",
     *         required=true,
     *         description="ID of the class",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="student_name", type="string"),
     *                 @OA\Property(property="student_id", type="string"),
     *                 @OA\Property(property="time_in", type="string", nullable=true),
     *                 @OA\Property(property="status", type="string", enum={"present", "absent", "late"})
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Class not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error"
     *     )
     * )
     */
    public function getCurrentClassAttendance($classId)
    {
        try {
            $class = Timetable::findOrFail($classId);
            $today = Carbon::now()->toDateString();

            // Get all enrolled students and their attendance status
            $attendanceRecords = DB::table('students')
                ->leftJoin('attendances', function ($join) use ($classId, $today) {
                    $join->on('students.id', '=', 'attendances.student_id')
                        ->where('attendances.timetable_id', '=', $classId)
                        ->whereDate('attendances.created_at', '=', $today);
                })
                ->where('students.department_id', '=', $class->department_id)
                ->select(
                    DB::raw('COALESCE(attendances.id, UUID()) as id'),
                    'students.name as student_name',
                    'students.student_id',
                    'attendances.created_at as time_in',
                    DB::raw('CASE 
                        WHEN attendances.id IS NULL THEN "absent"
                        WHEN TIME(attendances.created_at) > TIME(DATE_ADD(?, INTERVAL ? MINUTE)) THEN "late"
                        ELSE "present"
                    END as status'),
                )
                ->setBindings([$class->start_time, $class->tolerance_minutes])
                ->get();

            return response()->json($attendanceRecords);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch attendance records', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/scanner/mark-attendance",
     *     tags={"Scanner"},
     *     summary="Mark attendance using fingerprint",
     *     description="Records attendance for a student using their fingerprint data",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"fingerprint_data", "class_id"},
     *             @OA\Property(property="fingerprint_data", type="string"),
     *             @OA\Property(property="class_id", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Attendance marked successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="attendance", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Fingerprint not recognized"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error"
     *     )
     * )
     */
    public function markAttendance(Request $request)
    {
        try {
            $request->validate([
                'fingerprint_data' => 'required|string',
                'class_id' => 'required|exists:timetables,id'
            ]);

            // Find student by fingerprint
            $fingerprint = Fingerprint::where('fingerprint_data', $request->fingerprint_data)->first();
            
            if (!$fingerprint) {
                return response()->json(['message' => 'Fingerprint not recognized'], 404);
            }

            // Record attendance
            $attendance = Attendance::create([
                'student_id' => $fingerprint->student_id,
                'timetable_id' => $request->class_id,
                'status' => 'present',
            ]);

            return response()->json([
                'message' => 'Attendance marked successfully',
                'attendance' => $attendance
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to mark attendance', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/scanner/last-scan",
     *     tags={"Scanner"},
     *     summary="Get last scan details",
     *     description="Returns details of the most recent fingerprint scan",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="student_name", type="string"),
     *             @OA\Property(property="student_id", type="string"),
     *             @OA\Property(property="timestamp", type="string", format="date-time")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No scans found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error"
     *     )
     * )
     */
    public function getLastScan()
    {
        try {
            $lastScan = Attendance::with('student')
                ->latest()
                ->first();

            if (!$lastScan) {
                return response()->json(['message' => 'No scans found'], 404);
            }

            return response()->json([
                'student_name' => $lastScan->student->name,
                'student_id' => $lastScan->student->student_id,
                'timestamp' => $lastScan->created_at,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch last scan', 'error' => $e->getMessage()], 500);
        }
    }
} 