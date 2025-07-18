<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\BiometricController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StudentController as ApiStudentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\FingerprintController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StaffTimetableController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TimetableController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\ScannerController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\InstructorController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Public routes
Route::post('/register', [UserController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/users', [UserController::class, 'index']);

// Student public routes
Route::get('/students', [ApiStudentController::class, 'index']);
Route::get('/students/search', [ApiStudentController::class, 'search']);
Route::get('/students/stats', [ApiStudentController::class, 'getStats']);
Route::get('/students/{id}', [ApiStudentController::class, 'show']);
Route::get('/students/{id}/stats', [ApiStudentController::class, 'getDetailedStats']);
Route::get('/students/{id}/attendance', [ApiStudentController::class, 'getAttendance']);
Route::post('/students/{id}/notify', [ApiStudentController::class, 'sendNotification']);
Route::post('/students/{id}/mark-absent', [ApiStudentController::class, 'markAbsent']);

// Protected routes

    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    
    // Staff routes (with staff middleware)
    Route::prefix('staff')->group(function () {
        // Timetable routes
        Route::get('/timetables', [StaffTimetableController::class, 'index']);
        Route::post('/timetables', [StaffTimetableController::class, 'store']);
        Route::get('/timetables/{id}', [StaffTimetableController::class, 'show']);
        Route::put('/timetables/{id}', [StaffTimetableController::class, 'update']);
        Route::delete('/timetables/{id}', [StaffTimetableController::class, 'destroy']);
    });

    // Protected attendance routes
    Route::post('/attendance/record', [AttendanceController::class, 'recordAttendance']);
    Route::get('/attendance/timetable/{timetableId}', [AttendanceController::class, 'getTimetableAttendance']);
    Route::post('/attendance/{id}/approve', [AttendanceController::class, 'approveAttendance']);

    // Protected fingerprint routes
    Route::post('/fingerprints', [FingerprintController::class, 'store']);
    Route::get('/fingerprints/student/{student_id}', [FingerprintController::class, 'getStudentFingerprints']);
    Route::delete('/fingerprints/{id}', [FingerprintController::class, 'destroy']);

// Dashboard routes
Route::get('/dashboard/stats', [DashboardController::class, 'getStats']);
Route::get('/dashboard/live-feed', [DashboardController::class, 'getLiveFeed']);
Route::get('/dashboard/department-attendance', [DashboardController::class, 'getDepartmentAttendance']);
Route::get('/dashboard/recent-attendance', [DashboardController::class, 'getRecentAttendance']);

// Department routes
Route::get('/departments', [DepartmentController::class, 'index']);

// Timetable routes
Route::get('/timetables/filter', [TimetableController::class, 'getFilteredTimetables']);
Route::get('/timetables/today', [TimetableController::class, 'getTodayClasses']);
Route::get('/timetables/week', [TimetableController::class, 'getWeeklyClasses']);
Route::get('/timetables/{id}/details', [TimetableController::class, 'getClassDetails']);
Route::get('/timetables/{id}/report', [TimetableController::class, 'getClassReport']);

// Scanner routes
Route::get('/scanner/stats', [ScannerController::class, 'getStats']);
Route::get('/scanner/attendance/{classId}', [ScannerController::class, 'getCurrentClassAttendance']);
Route::post('/scanner/mark-attendance', [ScannerController::class, 'markAttendance']);
Route::get('/scanner/last-scan', [ScannerController::class, 'getLastScan']);

// Analytics routes
Route::prefix('analytics')->group(function () {
    Route::get('overview', [AnalyticsController::class, 'getOverview']);
    Route::get('attendance-by-day', [AnalyticsController::class, 'getAttendanceByDay']);
    Route::get('attendance-by-time', [AnalyticsController::class, 'getAttendanceByTime']);
    Route::get('monthly-trend', [AnalyticsController::class, 'getMonthlyTrend']);
    Route::get('department-stats', [AnalyticsController::class, 'getDepartmentStats']);
    Route::get('student-stats', [AnalyticsController::class, 'getStudentStats']);
});

// Instructor routes
Route::get('/instructors/{id}/classes', [InstructorController::class, 'getClasses']);
Route::get('/instructors/{id}/students', [InstructorController::class, 'getStudents']);
Route::get('/instructors/{id}/attendance-report', [InstructorController::class, 'getAttendanceReport']);
Route::post('/instructors/{id}/student-report', [InstructorController::class, 'createStudentReport']);
