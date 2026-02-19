<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Tag(
 *     name="Attendance",
 *     description="API Endpoints for attendance management"
 * )
 */
class AttendanceController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/attendance/record",
     *     tags={"Attendance"},
     *     summary="Record attendance using fingerprint",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"student_id", "fingerprint_data"},
     *             @OA\Property(property="student_id", type="string", example="STU123"),
     *             @OA\Property(property="fingerprint_data", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Attendance recorded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="attendance", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     )
     * )
     */
    public function recordAttendance(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,student_id',
            'fingerprint_data' => 'required|string'
        ]);

        // Use app's configured timezone
        $timezone = config('app.timezone');

        // Log request details for debugging
        Log::info('Attendance request:', [
            'student_id' => $request->student_id,
            'current_time' => now()->setTimezone($timezone)->format('H:i:s'),
            'day_of_week' => now()->setTimezone($timezone)->dayOfWeek,
            'timezone' => $timezone
        ]);

        // Get current timetable based on user's timezone
        $currentTimetable = Timetable::getCurrentTimetable($timezone);
        
        if (!$currentTimetable) {
            return response()->json([
                'message' => 'No active timetable found for current time',
                'current_time' => now()->setTimezone($timezone)->format('H:i:s'),
                'day_of_week' => now()->setTimezone($timezone)->dayOfWeek
            ], 422);
        }

        if (!$currentTimetable->canMarkAttendance($timezone)) {
            return response()->json([
                'message' => 'Attendance cannot be marked at this time',
                'timetable' => [
                    'start_time' => $currentTimetable->start_time,
                    'end_time' => $currentTimetable->end_time,
                    'current_time' => now()->setTimezone($timezone)->format('H:i:s')
                ]
            ], 422);
        }

        $student = Student::where('student_id', $request->student_id)->firstOrFail();

        // Verify fingerprint
        $fingerprint = $student->fingerprints()
            ->where('fingerprint_data', $request->fingerprint_data)
            ->first();

        if (!$fingerprint) {
            return response()->json([
                'message' => 'Fingerprint verification failed'
            ], 422);
        }

        // Check if attendance already exists for this timetable today
        $now = now()->setTimezone($timezone);
        $existingAttendance = Attendance::where('student_id', $student->id)
            ->where('timetable_id', $currentTimetable->id)
            ->whereDate('date', $now->toDateString())
            ->first();

        if ($existingAttendance) {
            return response()->json([
                'message' => 'Attendance already recorded for this session',
                'attendance' => $existingAttendance
            ], 422);
        }

        // Record attendance
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'timetable_id' => $currentTimetable->id,
            'date' => $now->toDateString(),
            'time_in' => $now->format('H:i:s'),
            'status' => $this->determineAttendanceStatus($currentTimetable, $timezone),
            'is_approved' => false
        ]);

        return response()->json([
            'message' => 'Attendance recorded successfully',
            'attendance' => $attendance,
            'timetable' => $currentTimetable
        ]);
    }

    /**
     * Determine attendance status based on arrival time in the specified timezone
     */
    private function determineAttendanceStatus(Timetable $timetable, string $timezone)
    {
        $now = now()->setTimezone($timezone);
        $startTime = Carbon::parse($timetable->start_time)->setTimezone($timezone);
        
        if ($now->lte($startTime)) {
            return 'on_time';
        } elseif ($now->lte($startTime->addMinutes($timetable->tolerance_minutes))) {
            return 'late';
        } else {
            return 'very_late';
        }
    }

    /**
     * @OA\Get(
     *     path="/api/attendance/timetable/{timetable_id}",
     *     tags={"Attendance"},
     *     summary="Get attendance records for a specific timetable",
     *     @OA\Parameter(
     *         name="timetable_id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of attendance records",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="student", type="object"),
     *                 @OA\Property(property="time_in", type="string"),
     *                 @OA\Property(property="is_approved", type="boolean")
     *             )
     *         )
     *     )
     * )
     */
    public function getTimetableAttendance($timetableId, Request $request)
    {
        $query = Attendance::with('student.user')
            ->where('timetable_id', $timetableId);

        if ($request->has('date')) {
            $query->whereDate('date', $request->date);
        }

        $attendances = $query->get();
        return response()->json($attendances);
    }

    /**
     * @OA\Post(
     *     path="/api/attendance/{id}/approve",
     *     tags={"Attendance"},
     *     summary="Approve attendance record",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Attendance approved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="attendance", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Attendance record not found"
     *     )
     * )
     */
    public function approveAttendance($id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update(['is_approved' => true]);

        return response()->json([
            'message' => 'Attendance approved successfully',
            'attendance' => $attendance
        ]);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'student_id' => 'required|exists:students,id',
                'fingerprint' => 'required|string',
                'timezone' => 'required|string'
            ]);

            $student = Student::findOrFail($request->student_id);
            
            // Get current time in the provided timezone
            $now = Carbon::now($request->timezone);
            $dayOfWeek = $now->dayOfWeek;
            
            // Find active timetable for current day and time
            $timetable = Timetable::where('day_of_week', $dayOfWeek)
                ->where('start_time', '<=', $now->format('H:i:s'))
                ->where('end_time', '>=', $now->format('H:i:s'))
                ->first();

            if (!$timetable) {
                return response()->json([
                    'message' => 'No active timetable found for current time'
                ], 400);
            }

            // Check if student already marked attendance for this timetable today
            $existingAttendance = Attendance::where('student_id', $student->id)
                ->where('timetable_id', $timetable->id)
                ->whereDate('date', $now->toDateString())
                ->first();

            if ($existingAttendance) {
                return response()->json([
                    'message' => 'Attendance already marked for this timetable today'
                ], 400);
            }

            // Calculate if student is late based on tolerance minutes
            $startTime = Carbon::createFromFormat('H:i:s', $timetable->start_time, $request->timezone);
            $isLate = $now->diffInMinutes($startTime) > $timetable->tolerance_minutes;

            // Create attendance record
            $attendance = Attendance::create([
                'student_id' => $student->id,
                'timetable_id' => $timetable->id,
                'date' => $now->toDateString(),
                'time_in' => $now->format('H:i:s'),
                'is_approved' => !$isLate, // Auto-approve if not late
                'timezone' => $request->timezone
            ]);

            return response()->json([
                'message' => 'Attendance recorded successfully',
                'data' => $attendance,
                'is_late' => $isLate
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to record attendance: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to record attendance',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}