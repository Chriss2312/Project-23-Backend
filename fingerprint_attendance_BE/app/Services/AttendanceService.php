<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Fingerprint;
use App\Models\Schedule;
use App\Services\FingerprintService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AttendanceService
{
    protected $fingerprintService;
    
    public function __construct(FingerprintService $fingerprintService)
    {
        $this->fingerprintService = $fingerprintService;
    }
    
    /**
     * Record clock-in for an employee using fingerprint
     *
     * @param string $fingerprintTemplate The fingerprint template data
     * @param string $deviceId The device ID that scanned the fingerprint
     * @return array Result with success status and message
     */
    public function clockInWithFingerprint(string $fingerprintTemplate, string $deviceId): array
    {
        // Match fingerprint against stored templates
        $matchResult = $this->fingerprintService->matchFingerprint($fingerprintTemplate);
        
        if (!$matchResult['is_match']) {
            return [
                'success' => false,
                'message' => 'Fingerprint not recognized'
            ];
        }
        
        $employeeId = $matchResult['employee_id'];
        $employee = Employee::find($employeeId);
        
        if (!$employee) {
            return [
                'success' => false,
                'message' => 'Employee not found'
            ];
        }
        
        if (!$employee->is_active) {
            return [
                'success' => false,
                'message' => 'Employee is not active'
            ];
        }
        
        // Check if already clocked in today
        $today = Carbon::today();
        $existingRecord = AttendanceRecord::where('employee_id', $employeeId)
            ->whereDate('clock_in_time', $today)
            ->whereNull('clock_out_time')
            ->first();
            
        if ($existingRecord) {
            return [
                'success' => false,
                'message' => 'Employee already clocked in today at ' . $existingRecord->clock_in_time->format('H:i:s')
            ];
        }
        
        // Create a new attendance record
        $now = Carbon::now();
        $attendance = AttendanceRecord::create([
            'employee_id' => $employeeId,
            'fingerprint_id' => $matchResult['fingerprint_id'],
            'clock_in_time' => $now,
            'clock_in_device_id' => $deviceId,
            'clock_in_confidence' => $matchResult['confidence']
        ]);
        
        // Determine status (on time or late)
        $status = $this->determineClockInStatus($employee, $now);
        $attendance->status = $status;
        $attendance->save();
        
        return [
            'success' => true,
            'message' => 'Clock-in successful',
            'data' => [
                'employee' => $employee->only(['id', 'employee_id', 'user_id']),
                'employee_name' => $employee->user->name,
                'attendance_id' => $attendance->id,
                'clock_in_time' => $now->format('Y-m-d H:i:s'),
                'status' => $status,
                'confidence' => $matchResult['confidence']
            ]
        ];
    }
    
    /**
     * Record clock-out for an employee using fingerprint
     *
     * @param string $fingerprintTemplate The fingerprint template data
     * @param string $deviceId The device ID that scanned the fingerprint
     * @return array Result with success status and message
     */
    public function clockOutWithFingerprint(string $fingerprintTemplate, string $deviceId): array
    {
        // Match fingerprint against stored templates
        $matchResult = $this->fingerprintService->matchFingerprint($fingerprintTemplate);
        
        if (!$matchResult['is_match']) {
            return [
                'success' => false,
                'message' => 'Fingerprint not recognized'
            ];
        }
        
        $employeeId = $matchResult['employee_id'];
        $employee = Employee::find($employeeId);
        
        if (!$employee) {
            return [
                'success' => false,
                'message' => 'Employee not found'
            ];
        }
        
        // Find today's active attendance record
        $today = Carbon::today();
        $attendance = AttendanceRecord::where('employee_id', $employeeId)
            ->whereDate('clock_in_time', $today)
            ->whereNull('clock_out_time')
            ->first();
            
        if (!$attendance) {
            return [
                'success' => false,
                'message' => 'No active clock-in found for today'
            ];
        }
        
        // Update attendance record with clock-out
        $now = Carbon::now();
        $attendance->clock_out_time = $now;
        $attendance->clock_out_device_id = $deviceId;
        $attendance->clock_out_confidence = $matchResult['confidence'];
        
        // Update status based on clock-out time
        $newStatus = $this->determineClockOutStatus($employee, $attendance->clock_in_time, $now);
        if ($newStatus) {
            $attendance->status = $newStatus;
        }
        
        $attendance->save();
        
        return [
            'success' => true,
            'message' => 'Clock-out successful',
            'data' => [
                'employee' => $employee->only(['id', 'employee_id', 'user_id']),
                'employee_name' => $employee->user->name,
                'attendance_id' => $attendance->id,
                'clock_in_time' => $attendance->clock_in_time->format('Y-m-d H:i:s'),
                'clock_out_time' => $now->format('Y-m-d H:i:s'),
                'duration' => $now->diffInMinutes($attendance->clock_in_time),
                'status' => $attendance->status,
                'confidence' => $matchResult['confidence']
            ]
        ];
    }
    
    /**
     * Determine the status of clock-in (on time or late)
     *
     * @param Employee $employee
     * @param Carbon $clockInTime
     * @return string Status (present or late)
     */
    protected function determineClockInStatus(Employee $employee, Carbon $clockInTime): string
    {
        // Get the employee's schedule for today
        $todayDayOfWeek = $clockInTime->dayOfWeek;
        $schedule = $this->getEmployeeScheduleForDate($employee, $clockInTime);
        
        if (!$schedule) {
            // No schedule for today, default to present
            return 'present';
        }
        
        // Check if today is a workday according to the schedule
        $workDays = $schedule->work_days;
        if (!in_array($todayDayOfWeek, $workDays)) {
            return 'overtime'; // Working on a non-workday
        }
        
        // Check if late
        $scheduleStartTime = Carbon::parse($schedule->start_time)->setDateFrom($clockInTime);
        $graceMinutes = config('attendance.grace_period_minutes', 15);
        $cutoffTime = $scheduleStartTime->copy()->addMinutes($graceMinutes);
        
        if ($clockInTime->gt($cutoffTime)) {
            return 'late';
        }
        
        return 'present';
    }
    
    /**
     * Determine the status of clock-out (early departure or overtime)
     *
     * @param Employee $employee
     * @param Carbon $clockInTime
     * @param Carbon $clockOutTime
     * @return string|null New status or null if no change
     */
    protected function determineClockOutStatus(Employee $employee, Carbon $clockInTime, Carbon $clockOutTime): ?string
    {
        // Get the employee's schedule for the day
        $schedule = $this->getEmployeeScheduleForDate($employee, $clockInTime);
        
        if (!$schedule) {
            // No schedule for today, keep existing status
            return null;
        }
        
        // Check if early departure
        $scheduleEndTime = Carbon::parse($schedule->end_time)->setDateFrom($clockInTime);
        $earlyMinutes = config('attendance.early_departure_minutes', 15);
        $earlyThreshold = $scheduleEndTime->copy()->subMinutes($earlyMinutes);
        
        if ($clockOutTime->lt($earlyThreshold)) {
            return 'early_departure';
        }
        
        // Check if overtime
        $overtimeMinutes = config('attendance.overtime_threshold_minutes', 30);
        $overtimeThreshold = $scheduleEndTime->copy()->addMinutes($overtimeMinutes);
        
        if ($clockOutTime->gt($overtimeThreshold)) {
            return 'overtime';
        }
        
        return null; // Keep existing status
    }
    
    /**
     * Get the employee's schedule for a specific date
     *
     * @param Employee $employee
     * @param Carbon $date
     * @return Schedule|null
     */
    protected function getEmployeeScheduleForDate(Employee $employee, Carbon $date): ?Schedule
    {
        // Get the most recent schedule assigned to the employee that is active on the given date
        $schedule = $employee->schedules()
            ->wherePivot('effective_date', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->wherePivot('end_date', '>=', $date)
                      ->orWherePivot('end_date', null);
            })
            ->where('is_active', true)
            ->orderByPivot('effective_date', 'desc')
            ->first();
            
        return $schedule;
    }
    
    /**
     * Get attendance records for an employee within a date range
     *
     * @param int $employeeId
     * @param string $startDate
     * @param string $endDate
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEmployeeAttendance(int $employeeId, string $startDate, string $endDate)
    {
        return AttendanceRecord::where('employee_id', $employeeId)
            ->whereBetween('clock_in_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('clock_in_time', 'desc')
            ->get();
    }
    
    /**
     * Generate daily attendance report
     *
     * @param string $date
     * @param int|null $departmentId
     * @return array
     */
    public function generateDailyReport(string $date, ?int $departmentId = null): array
    {
        $query = AttendanceRecord::with(['employee', 'employee.user', 'employee.department'])
            ->whereDate('clock_in_time', $date);
            
        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }
        
        $records = $query->get();
        
        // Get all employees who should be present today
        $employeeQuery = Employee::with(['user', 'department', 'schedules'])
            ->where('is_active', true);
            
        if ($departmentId) {
            $employeeQuery->where('department_id', $departmentId);
        }
        
        $allEmployees = $employeeQuery->get();
        
        // Filter employees who have a schedule for today
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;
        $expectedEmployees = $allEmployees->filter(function ($employee) use ($dayOfWeek, $date) {
            $schedule = $this->getEmployeeScheduleForDate($employee, Carbon::parse($date));
            if (!$schedule) {
                return false;
            }
            
            return in_array($dayOfWeek, $schedule->work_days);
        });
        
        // Present employees
        $presentEmployeeIds = $records->pluck('employee_id')->unique()->toArray();
        
        // Absent employees (expected but not present)
        $absentEmployees = $expectedEmployees->filter(function ($employee) use ($presentEmployeeIds) {
            return !in_array($employee->id, $presentEmployeeIds);
        });
        
        return [
            'date' => $date,
            'department_id' => $departmentId,
            'total_expected' => $expectedEmployees->count(),
            'present' => $records->count(),
            'absent' => $absentEmployees->count(),
            'late' => $records->where('status', 'late')->count(),
            'early_departure' => $records->where('status', 'early_departure')->count(),
            'overtime' => $records->where('status', 'overtime')->count(),
            'records' => $records,
            'absent_employees' => $absentEmployees
        ];
    }
}