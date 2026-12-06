<?php

namespace App\Models;

use App\Enums\AppointmentType;
use App\Enums\ServiceCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'name',
        'code',
        'category',
        'default_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
            'default_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function inferredAppointmentType(): AppointmentType
    {
        return match ($this->category) {
            ServiceCategory::FollowUp => AppointmentType::FollowUp,
            ServiceCategory::Consultation => (str_contains((string) $this->code, 'URGENT') || str_contains($this->name, 'طارئ') || str_contains($this->name, 'استشار'))
                ? AppointmentType::Consultation
                : AppointmentType::Examination,
            default => AppointmentType::Examination,
        };
    }
}
