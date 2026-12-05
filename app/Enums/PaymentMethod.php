<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasColor, HasLabel
{
    case Cash = 'cash';
    case Card = 'card';
    case Instapay = 'instapay';
    case Wallet = 'wallet';
    case BankTransfer = 'bank_transfer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'نقدي (كاش)',
            self::Card => 'بطاقة بنكية',
            self::Instapay => 'إنستاباي (InstaPay)',
            self::Wallet => 'محفظة إلكترونية',
            self::BankTransfer => 'تحويل بنكي',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Cash => 'success',
            self::Card => 'info',
            self::Instapay => 'primary',
            self::Wallet => 'warning',
            self::BankTransfer => 'gray',
        };
    }
}
