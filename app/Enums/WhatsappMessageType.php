<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WhatsappMessageType: string implements HasColor, HasLabel
{
    case BookingConfirmation = 'booking_confirmation';
    case AppointmentReminder = 'appointment_reminder';
    case QueueTurnAlert = 'queue_turn_alert';
    case PrescriptionReady = 'prescription_ready';
    case ManualTest = 'manual_test';

    public function getLabel(): string
    {
        return match ($this) {
            self::BookingConfirmation => 'تأكيد حجز',
            self::AppointmentReminder => 'تذكير بالموعد',
            self::QueueTurnAlert => 'تنبيه اقتراب الدور',
            self::PrescriptionReady => 'إرسال روشتة PDF',
            self::ManualTest => 'رسالة اختبار',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::BookingConfirmation => 'primary',
            self::AppointmentReminder => 'info',
            self::QueueTurnAlert => 'warning',
            self::PrescriptionReady => 'success',
            self::ManualTest => 'gray',
        };
    }
}
