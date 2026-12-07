<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Models\Admin;
use App\Models\Patient;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PatientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 1. Critical Clinical Alerts Banner (Doctor & Super Admin only)
                ViewEntry::make('clinical_alert_banner')
                    ->hiddenLabel()
                    ->view('filament.components.clinical-alert-banner')
                    ->viewData(fn (Patient $record): array => ['patient' => $record])
                    ->visible(function (Patient $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin
                            && $user->can('viewMedicalRecord', $record)
                            && $record->hasClinicalAlerts();
                    })
                    ->columnSpanFull(),

                // 2. Personal & Contact Information Card
                Section::make('البيانات الشخصية والتواصل')
                    ->description('المعلومات الأساسية وبيانات التواصل المسجلة للمريض')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('code')
                            ->label('كود المريض')
                            ->badge()
                            ->color('primary')
                            ->copyable(),

                        TextEntry::make('name')
                            ->label('الاسم الكامل')
                            ->weight('bold'),

                        TextEntry::make('age_label')
                            ->label('العمر')
                            ->state(fn (Patient $record): string => $record->ageLabel() ?? '—')
                            ->helperText(fn (Patient $record): ?string => $record->birth_date?->format('Y-m-d')),

                        TextEntry::make('gender')
                            ->label('النوع')
                            ->badge(),

                        TextEntry::make('phone')
                            ->label('رقم الهاتف')
                            ->copyable(),

                        TextEntry::make('national_id')
                            ->label('الرقم القومي')
                            ->placeholder('—')
                            ->copyable(),

                        TextEntry::make('resolved_blood_type')
                            ->label('فصيلة الدم')
                            ->state(fn (Patient $record): ?string => $record->resolvedBloodType())
                            ->badge()
                            ->color('danger')
                            ->placeholder('غير محددة'),

                        TextEntry::make('created_at')
                            ->label('تاريخ فتح الملف')
                            ->date('Y-m-d'),
                    ])
                    ->columnSpanFull(),

                // 3. Quick Financial Summary Card
                Section::make('الملخص المالي السريع')
                    ->description('إجمالي الفواتير، المبالغ المحصّلة، والمديونية المتبقية على المريض')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('invoices_count')
                            ->label('عدد الفواتير')
                            ->state(fn (Patient $record): int => $record->invoices()->count())
                            ->badge()
                            ->color('gray'),

                        TextEntry::make('total_invoiced')
                            ->label('إجمالي الفواتير')
                            ->state(fn (Patient $record): float => $record->totalInvoicedAmount())
                            ->money('EGP')
                            ->weight('bold'),

                        TextEntry::make('total_paid')
                            ->label('إجمالي المدفوع')
                            ->state(fn (Patient $record): float => $record->totalPaidAmount())
                            ->money('EGP')
                            ->badge()
                            ->color('success'),

                        TextEntry::make('outstanding_balance')
                            ->label('المديونية المتبقية')
                            ->state(fn (Patient $record): float => $record->outstandingBalance())
                            ->money('EGP')
                            ->badge()
                            ->color(fn (Patient $record): string => $record->outstandingBalance() > 0 ? 'danger' : 'success'),
                    ])
                    ->columnSpanFull(),

                // 4A. Structured Clinical Alerts Summary (Doctor & Super Admin only)
                Section::make('التنبيهات الطبية والتاريخ السريري')
                    ->columns(2)
                    ->visible(function (Patient $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('viewMedicalRecord', $record);
                    })
                    ->schema([
                        TextEntry::make('drug_allergies')
                            ->label('حساسية الأدوية')
                            ->badge()
                            ->color('danger')
                            ->placeholder('لا توجد حساسية مسجلة'),

                        TextEntry::make('chronic_diseases')
                            ->label('الأمراض المزمنة')
                            ->badge()
                            ->color('warning')
                            ->placeholder('لا توجد أمراض مزمنة مسجلة'),

                        IconEntry::make('is_pregnant_or_lactating')
                            ->label('حمل أو رضاعة')
                            ->boolean()
                            ->trueColor('warning')
                            ->falseColor('gray'),

                        TextEntry::make('clinical_alert_notes')
                            ->label('ملاحظات التنبيه العاجل')
                            ->placeholder('—'),

                        TextEntry::make('notes')
                            ->label('ملاحظات سريرية إضافية')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                // 4B. Consultations & Prescriptions Medical Timeline (Doctor & Super Admin only)
                Section::make('السجل الطبي والزيارات (الكشوفات والروشتات)')
                    ->description('التسلسل الزمني الكامل لكشوفات المريض وتشخيصاته والأدوية الموصوفة — خاص بالطبيب والمدير فقط')
                    ->visible(function (Patient $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('viewMedicalRecord', $record);
                    })
                    ->schema([
                        ViewEntry::make('consultations_timeline')
                            ->hiddenLabel()
                            ->view('filament.components.patient-consultations-timeline')
                            ->viewData(fn (Patient $record): array => ['patient' => $record])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
