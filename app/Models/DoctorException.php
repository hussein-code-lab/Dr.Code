<?php

namespace App\Models;

use App\Enums\DoctorExceptionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorException extends Model
{
    protected $fillable = [
        'doctor_id',
        'exception_date',
        'type',
        'start_time',
        'end_time',
        'max_bookings',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'exception_date' => 'date',
            'type' => DoctorExceptionType::class,
            'max_bookings' => 'integer',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'doctor_id');
    }
}
