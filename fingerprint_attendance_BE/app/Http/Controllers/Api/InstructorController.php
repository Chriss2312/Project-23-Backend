<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Timetable;
use App\Models\Student;
use App\Models\Attendance;

/**
 * @OA\Tag(
 *     name="Instructors",
 *     description="API Endpoints for instructor class and attendance management"
 * )
 */
class InstructorController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/instructors/{id}/classes",
     *     tags={"Instructors"},
     *     summary="Get all classes assigned to the instructor",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Instructor user ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of classes",
     *         @OA\JsonContent(
     *             @OA\Property(property="classes", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=404, description="Instructor not found")
     * )
     */
    public function getClasses(Request $request, $id)
    {
        $instructor = User::findOrFail($id);
        $classes = $instructor->timetables()->with('department')->get();
        return response()->json(['classes' => $classes]);
    }

    /**
     * @OA\Get(
     *     path="/api/instructors/{id}/students",
     *     tags={"Instructors"},
     *     summary="Get all students in the instructor's classes",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Instructor user ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of students",
     *         @OA\JsonContent(
     *             @OA\Property(property="students", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=404, description="Instructor not found")
     * )
     */
    public function getStudents(Request $request, $id)
    {
        $instructor = User::findOrFail($id);
        $classes = $instructor->timetables;
        $studentIds = [];
        foreach ($classes as $class) {
            $studentIds = array_merge($studentIds, $class->students->pluck('id')->toArray());
        }
        $studentIds = array_unique($studentIds);
        $students = Student::with(['user', 'department'])->whereIn('id', $studentIds)->get();
        return response()->json(['students' => $students]);
    }

    /**
     * @OA\Get(
     *     path="/api/instructors/{id}/attendance-report",
     *     tags={"Instructors"},
     *     summary="Get attendance report for all students in instructor's classes",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Instructor user ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Attendance report",
     *         @OA\JsonContent(
     *             @OA\Property(property="attendance_report", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=404, description="Instructor not found")
     * )
     */
    public function getAttendanceReport(Request $request, $id)
    {
        $instructor = User::findOrFail($id);
        $classes = $instructor->timetables;
        $report = [];
        foreach ($classes as $class) {
            $students = $class->students;
            foreach ($students as $student) {
                $totalSessions = $class->attendances()->distinct('date')->count('date');
                $attended = Attendance::where('student_id', $student->id)
                    ->where('timetable_id', $class->id)
                    ->count();
                $attendanceRate = $totalSessions > 0 ? round(($attended / $totalSessions) * 100, 2) : 0;
                $report[] = [
                    'student' => [
                        'id' => $student->id,
                        'student_id' => $student->student_id,
                        'name' => $student->user->name,
                        'email' => $student->user->email,
                        'department' => $student->department->name ?? null,
                    ],
                    'class' => [
                        'id' => $class->id,
                        'subject' => $class->subject,
                        'subject_code' => $class->subject_code,
                    ],
                    'attendance_rate' => $attendanceRate,
                    'sessions_attended' => $attended,
                    'total_sessions' => $totalSessions,
                ];
            }
        }
        return response()->json(['attendance_report' => $report]);
    }

    /**
     * @OA\Post(
     *     path="/api/instructors/{id}/student-report",
     *     tags={"Instructors"},
     *     summary="Create a report for a specific student",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Instructor user ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"student_id", "report"},
     *             @OA\Property(property="student_id", type="string"),
     *             @OA\Property(property="report", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Student report created",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="instructor_id", type="string"),
     *             @OA\Property(property="student_id", type="string"),
     *             @OA\Property(property="report", type="string")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function createStudentReport(Request $request, $id)
    {
        // You can expand this to save a report to the database
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'report' => 'required|string',
        ]);
        // Example: Save to a StudentReport model/table if you create one
        // StudentReport::create([...]);
        return response()->json([
            'message' => 'Student report created',
            'instructor_id' => $id,
            'student_id' => $request->student_id,
            'report' => $request->report
        ]);
    }
} 