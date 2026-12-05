<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum InvoiceStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Unpaid => 'غير مسددة',
            self::PartiallyPaid => 'مسددة جزئياً',
            self::Paid => 'مسددة بالكامل',
            self::Refunded => 'مستردة',
            self::Cancelled => 'ملغاة',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Unpaid => 'danger',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
            self::Refunded => 'info',
            self::Cancelled => 'gray',
        };
    }
}
