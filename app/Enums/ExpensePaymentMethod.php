<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ExpensePaymentMethod: string implements HasColor, HasLabel
{
    case Cash = 'cash';
    case Transfer = 'transfer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'نقدي (من الخزينة)',
            self::Transfer => 'تحويل بنكي / إلكتروني',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Cash => 'warning',
            self::Transfer => 'info',
        };
    }
}
