<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ServiceCategory: string implements HasColor, HasLabel
{
    case Consultation = 'consultation';
    case FollowUp = 'follow_up';
    case Procedure = 'procedure';
    case Lab = 'lab';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Consultation => 'كشف / استشارة',
            self::FollowUp => 'إعادة / متابعة',
            self::Procedure => 'إجراء طبي / جلسة',
            self::Lab => 'تحاليل / فحوصات',
            self::Other => 'خدمات أخرى',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Consultation => 'primary',
            self::FollowUp => 'info',
            self::Procedure => 'warning',
            self::Lab => 'success',
            self::Other => 'gray',
        };
    }
}
