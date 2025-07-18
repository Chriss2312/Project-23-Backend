<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Student extends Model
{
    use HasUuids;

    protected $fillable = [
        'student_id',
        'name',
        'email',
        'department_id',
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
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function fingerprints(): HasMany
    {
        return $this->hasMany(Fingerprint::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function timetables()
    {
        return $this->belongsToMany(Timetable::class, 'student_timetable');
    }
}
