<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fingerprint;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Fingerprints",
 *     description="API Endpoints for fingerprint management"
 * )
 */
class FingerprintController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/fingerprints",
     *     tags={"Fingerprints"},
     *     summary="Store fingerprint for a student",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"student_id", "fingerprint_data"},
     *             @OA\Property(property="student_id", type="string", example="STU123"),
     *             @OA\Property(property="fingerprint_data", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Fingerprint stored successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="fingerprint", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     )
     * )
     */
    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,student_id',
            'fingerprint_data' => 'required|string'
        ]);

        $student = Student::where('student_id', $request->student_id)->firstOrFail();

        // Check if fingerprint already exists
        $existingFingerprint = $student->fingerprints()
            ->where('fingerprint_data', $request->fingerprint_data)
            ->first();

        if ($existingFingerprint) {
            return response()->json([
                'message' => 'Fingerprint already registered for this student'
            ], 422);
        }

        $fingerprint = Fingerprint::create([
            'student_id' => $student->id,
            'fingerprint_data' => $request->fingerprint_data
        ]);

        return response()->json([
            'message' => 'Fingerprint stored successfully',
            'fingerprint' => $fingerprint
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/fingerprints/student/{student_id}",
     *     tags={"Fingerprints"},
     *     summary="Get fingerprints for a student",
     *     @OA\Parameter(
     *         name="student_id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of fingerprints",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="string"),
     *                 @OA\Property(property="student_id", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Student not found"
     *     )
     * )
     */
    public function getStudentFingerprints($studentId)
    {
        // Find student by student_id from students table
        $student = Student::where('student_id', $studentId)->first();

        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        $fingerprints = $student->fingerprints;
        
        return response()->json([
            'message' => 'Fingerprints retrieved successfully',
            'fingerprints' => $fingerprints->map(function ($fingerprint) {
                return [
                    'id' => $fingerprint->id,
                    'fingerprint_data' => $fingerprint->fingerprint_data,
                    'created_at' => $fingerprint->created_at
                ];
            })
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/fingerprints/{id}",
     *     tags={"Fingerprints"},
     *     summary="Delete a fingerprint",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Fingerprint deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Fingerprint not found"
     *     )
     * )
     */
    public function destroy($id)
    {
        $fingerprint = Fingerprint::findOrFail($id);
        $fingerprint->delete();

        return response()->json([
            'message' => 'Fingerprint deleted successfully'
        ]);
    }
}
