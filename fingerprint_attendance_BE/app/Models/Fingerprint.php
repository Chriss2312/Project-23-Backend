<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Fingerprint extends Model
{
    use HasUuids;

    protected $fillable = [
        'student_id',
        'fingerprint_data',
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

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
