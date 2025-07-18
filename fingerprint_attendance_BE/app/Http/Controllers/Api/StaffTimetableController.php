<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Tag(
 *     name="Staff Timetable Management",
 *     description="API Endpoints for staff to manage timetables"
 * )
 */
class StaffTimetableController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/staff/timetables",
     *     tags={"Staff Timetable Management"},
     *     summary="Get all timetables",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of timetables",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/Timetable")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function index()
    {
        try {
            $timetables = Timetable::orderBy('day_of_week')
                ->orderBy('start_time')
                ->get();
            
            return response()->json($timetables);
        } catch (\Exception $e) {
            Log::error('Failed to fetch timetables: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to load timetables',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/staff/timetables",
     *     tags={"Staff Timetable Management"},
     *     summary="Create a new timetable",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Timetable")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Timetable created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Timetable")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'subject' => 'required|string',
                'subject_code' => 'required|string',
                'instructor_name' => 'required|string',
                'department_id' => 'required|string|exists:departments,id',
                'day_of_week' => 'required|integer|between:0,6',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'room' => 'required|string',
                'is_active' => 'boolean',
                'semester' => 'nullable|string',
                'academic_year' => 'nullable|string',
                'tolerance_minutes' => 'integer|min:0',
                'timezone' => 'nullable|string'
            ]);

            // Debug log the incoming data
            Log::info('Creating timetable with data:', [
                'request_data' => $request->all(),
                'validated_data' => $validatedData
            ]);

            $timetable = Timetable::create([
                'subject' => $validatedData['subject'],
                'subject_code' => $validatedData['subject_code'],
                'instructor_name' => $validatedData['instructor_name'],
                'department_id' => $validatedData['department_id'],
                'day_of_week' => $validatedData['day_of_week'],
                'start_time' => $validatedData['start_time'],
                'end_time' => $validatedData['end_time'],
                'room' => $validatedData['room'],
                'is_active' => $validatedData['is_active'] ?? true,
                'semester' => $validatedData['semester'] ?? null,
                'academic_year' => $validatedData['academic_year'] ?? null,
                'tolerance_minutes' => $validatedData['tolerance_minutes'] ?? 15,
                'timezone' => $validatedData['timezone'] ?? config('app.timezone')
            ]);

            // Debug log the created timetable
            Log::info('Created timetable:', ['timetable' => $timetable->toArray()]);

            return response()->json($timetable, 201);
        } catch (\Exception $e) {
            Log::error('Failed to create timetable: ' . $e->getMessage());
            Log::error('Exception stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'message' => 'Failed to create timetable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/staff/timetables/{id}",
     *     tags={"Staff Timetable Management"},
     *     summary="Get a specific timetable",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Timetable details",
     *         @OA\JsonContent(ref="#/components/schemas/Timetable")
     *     )
     * )
     */
    public function show($id)
    {
        try {
            $timetable = Timetable::findOrFail($id);
            return response()->json($timetable);
        } catch (\Exception $e) {
            Log::error('Failed to fetch timetable: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to load timetable',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/staff/timetables/{id}",
     *     tags={"Staff Timetable Management"},
     *     summary="Update a timetable",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Timetable")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Timetable updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Timetable")
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        try {
            $timetable = Timetable::findOrFail($id);

            $validatedData = $request->validate([
                'subject' => 'string',
                'day_of_week' => 'integer|between:0,6',
                'start_time' => 'date_format:H:i',
                'end_time' => 'date_format:H:i|after:start_time',
                'room' => 'string',
                'is_active' => 'boolean',
                'semester' => 'nullable|string',
                'academic_year' => 'nullable|string',
                'tolerance_minutes' => 'integer|min:0',
                'timezone' => 'nullable|string'
            ]);

            $timetable->update($validatedData);
            return response()->json($timetable);
        } catch (\Exception $e) {
            Log::error('Failed to update timetable: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to update timetable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/staff/timetables/{id}",
     *     tags={"Staff Timetable Management"},
     *     summary="Delete a timetable",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Timetable deleted successfully"
     *     )
     * )
     */
    public function destroy($id)
    {
        try {
            $timetable = Timetable::findOrFail($id);
            $timetable->delete();

            return response()->json([
                'message' => 'Timetable deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete timetable: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to delete timetable',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 