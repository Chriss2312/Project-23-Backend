<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimetableSessionController extends Controller
{
    // GET /api/timetable
    public function index()
    {
        $sessions = DB::table('timetable_sessions')->get();
        return response()->json($sessions);
    }

    // GET /api/timetable/{day}
    public function showByDay($day)
    {
        $sessions = DB::table('timetable_sessions')->where('day', $day)->get();
        return response()->json($sessions);
    }

    // POST /api/timetable
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'day' => 'required|string',
            'time_slot' => 'required|string',
            'course_code' => 'required|string',
            'course_name' => 'nullable|string',
            'session_type' => 'required|string',
            'venue' => 'required|string',
            'color_category' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $id = DB::table('timetable_sessions')->insertGetId($request->only([
            'day', 'time_slot', 'course_code', 'course_name', 'session_type', 'venue', 'color_category'
        ]));
        return response()->json(['message' => 'Session added', 'id' => $id]);
    }

    // PUT /api/timetable/{id}
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'day' => 'required|string',
            'time_slot' => 'required|string',
            'course_code' => 'required|string',
            'course_name' => 'nullable|string',
            'session_type' => 'required|string',
            'venue' => 'required|string',
            'color_category' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        DB::table('timetable_sessions')->where('id', $id)->update($request->only([
            'day', 'time_slot', 'course_code', 'course_name', 'session_type', 'venue', 'color_category'
        ]));
        return response()->json(['message' => 'Session updated']);
    }

    // DELETE /api/timetable/{id}
    public function destroy($id)
    {
        DB::table('timetable_sessions')->where('id', $id)->delete();
        return response()->json(['message' => 'Session deleted']);
    }
}
