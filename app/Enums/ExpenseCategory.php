<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ExpenseCategory: string implements HasColor, HasLabel
{
    case MedicalSupplies = 'medical_supplies';
    case Utilities = 'utilities';
    case Salaries = 'salaries';
    case Maintenance = 'maintenance';
    case Hospitality = 'hospitality';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::MedicalSupplies => 'مستلزمات طبية',
            self::Utilities => 'مرافق وفواتير',
            self::Salaries => 'رواتب وأجور',
            self::Maintenance => 'صيانة ونظافة',
            self::Hospitality => 'ضيافة ومصروفات نثرية',
            self::Other => 'مصروفات أخرى',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MedicalSupplies => 'info',
            self::Utilities => 'warning',
            self::Salaries => 'primary',
            self::Maintenance => 'danger',
            self::Hospitality => 'success',
            self::Other => 'gray',
        };
    }
}
