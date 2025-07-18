<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffTimetable extends Model
{
    use HasUuids;

    protected $fillable = [
        'subject',
        'subject_code',
        'instructor_name',
        'department_id',
        'day_of_week',
        'start_time',
        'end_time',
        'room',
        'tolerance_minutes',
        'semester',
        'academic_year',
        'timezone',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'tolerance_minutes' => 'integer',
        'start_time' => 'string',
        'end_time' => 'string',
    ];

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'timetable_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
} 