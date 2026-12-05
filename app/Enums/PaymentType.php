<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentType: string implements HasColor, HasLabel
{
    case Payment = 'payment';
    case Refund = 'refund';

    public function getLabel(): string
    {
        return match ($this) {
            self::Payment => 'تحصيل دفعة',
            self::Refund => 'مرتجع / استرداد',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Payment => 'success',
            self::Refund => 'danger',
        };
    }
}
