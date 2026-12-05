<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DoctorExceptionType: string implements HasColor, HasLabel
{
    case Holiday = 'holiday';
    case CustomHours = 'custom_hours';

    public function getLabel(): string
    {
        return match ($this) {
            self::Holiday => 'إجازة / عطلة',
            self::CustomHours => 'مواعيد استثنائية',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Holiday => 'danger',
            self::CustomHours => 'warning',
        };
    }
}
