<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @OA\Schema(
 *     schema="Timetable",
 *     required={"id", "subject", "subject_code", "instructor_name", "department_id", "day_of_week", "start_time", "end_time", "room"},
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="subject", type="string"),
 *     @OA\Property(property="subject_code", type="string"),
 *     @OA\Property(property="instructor_name", type="string"),
 *     @OA\Property(property="department_id", type="string", format="uuid"),
 *     @OA\Property(property="day_of_week", type="integer", minimum=0, maximum=6),
 *     @OA\Property(property="start_time", type="string", format="time"),
 *     @OA\Property(property="end_time", type="string", format="time"),
 *     @OA\Property(property="room", type="string"),
 *     @OA\Property(property="is_active", type="boolean"),
 *     @OA\Property(property="semester", type="string"),
 *     @OA\Property(property="academic_year", type="string"),
 *     @OA\Property(property="tolerance_minutes", type="integer"),
 *     @OA\Property(property="timezone", type="string"),
 *     @OA\Property(property="created_at", type="string", format="datetime"),
 *     @OA\Property(property="updated_at", type="string", format="datetime")
 * )
 */
class Timetable extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'subject',
        'subject_code',
        'instructor_name',
        'department_id',
        'day_of_week',
        'start_time',
        'end_time',
        'latitude',
        'longitude',
        'room',
        'is_active',
        'semester',
        'academic_year',
        'tolerance_minutes',
        'timezone'
    ];

    protected $casts = [
        'start_time' => 'string',
        'end_time' => 'string',
        'is_active' => 'boolean',
        'tolerance_minutes' => 'integer',
        'day_of_week' => 'integer'
    ];

    // Disable auto-incrementing primary key
    public $incrementing = false;
    
    // Set the primary key type to string
    protected $keyType = 'string';

    // Add UUID generation when creating a new model
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (!$model->id) {
                $model->id = (string) Str::uuid();
            }
            if (!isset($model->tolerance_minutes)) {
                $model->tolerance_minutes = 40; // Default 15 minutes tolerance
            }
            if (!isset($model->timezone)) {
                $model->timezone = config('app.timezone'); // Default to app timezone
            }
        });
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'timetable_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_timetable')
            ->withTimestamps();
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    // Get current active timetable based on current time and day for specific timezone
    public static function getCurrentTimetable($timezone = null)
    {
        // Use provided timezone or default to app timezone
        $timezone = $timezone ?: config('app.timezone');
        
        // Get current time in the specified timezone
        $now = Carbon::now($timezone);
        $currentDayOfWeek = (int) $now->dayOfWeek;
        $currentTime = $now->format('H:i:s');

        // Log for debugging
        \Log::info('Checking for timetable:', [
            'current_time' => $currentTime,
            'day_of_week' => $currentDayOfWeek,
            'timezone' => $timezone,
            'raw_now' => $now->toDateTimeString()
        ]);

        $timetable = self::where('day_of_week', $currentDayOfWeek)
            ->where('is_active', true)
            ->get()
            ->filter(function ($timetable) use ($now) {
                $startTime = Carbon::parse($timetable->start_time)->setDateFrom($now);
                $endTime = Carbon::parse($timetable->end_time)->setDateFrom($now);
                
                \Log::info('Comparing times:', [
                    'timetable_id' => $timetable->id,
                    'start_time' => $startTime->toDateTimeString(),
                    'end_time' => $endTime->toDateTimeString(),
                    'current_time' => $now->toDateTimeString()
                ]);
                
                return $now->between($startTime, $endTime);
            })
            ->first();

        if ($timetable) {
            \Log::info('Found active timetable:', $timetable->toArray());
        } else {
            \Log::info('No active timetable found');
        }

        return $timetable;
    }

    // Check if attendance can be marked for this timetable in specific timezone
    public function canMarkAttendance($timezone = null)
    {
        // Use provided timezone or default to app timezone
        $timezone = $timezone ?: config('app.timezone');
        
        $now = Carbon::now($timezone);
        $currentDayOfWeek = (int) $now->dayOfWeek;
        
        // Convert times to Carbon instances for comparison
        $startTime = Carbon::parse($this->start_time)->setDateFrom($now);
        $endTime = Carbon::parse($this->end_time)->setDateFrom($now);
        $endTimeWithTolerance = $endTime->copy()->addMinutes($this->tolerance_minutes);
        
        \Log::info('Checking if can mark attendance:', [
            'timetable_id' => $this->id,
            'current_time' => $now->toDateTimeString(),
            'start_time' => $startTime->toDateTimeString(),
            'end_time' => $endTime->toDateTimeString(),
            'end_time_with_tolerance' => $endTimeWithTolerance->toDateTimeString(),
            'day_of_week' => $currentDayOfWeek,
            'timetable_day' => $this->day_of_week
        ]);

        return $this->is_active &&
               $this->day_of_week === $currentDayOfWeek &&
               $now->between($startTime, $endTimeWithTolerance);
    }

    // Convert time to specified timezone
    public function getTimeInTimezone($time, $timezone)
    {
        return Carbon::parse($time)->setTimezone($timezone);
    }
}
