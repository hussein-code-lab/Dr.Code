<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MedicalAttachmentType: string implements HasColor, HasLabel
{
    case LabTest = 'lab_test';
    case Radiology = 'radiology';
    case ExternalPrescription = 'external_prescription';
    case MedicalReport = 'medical_report';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::LabTest => 'تحاليل معملية',
            self::Radiology => 'أشعة وتصوير طبي',
            self::ExternalPrescription => 'روشتة خارجية',
            self::MedicalReport => 'تقرير طبي',
            self::Other => 'مرفق طبي آخر',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::LabTest => 'info',
            self::Radiology => 'warning',
            self::ExternalPrescription => 'primary',
            self::MedicalReport => 'success',
            self::Other => 'gray',
        };
    }
}
