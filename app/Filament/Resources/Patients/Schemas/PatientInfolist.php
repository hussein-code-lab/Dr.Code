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
                ViewEntry::make('clinical_alert_banner')
                    ->hiddenLabel()
                    ->view('filament.components.clinical-alert-banner')
                    ->viewData(fn (Patient $record): array => ['patient' => $record])
                    ->visible(function (Patient $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin
                            && $user->can('view_any_patient_vitals')
                            && $record->hasClinicalAlerts();
                    })
                    ->columnSpanFull(),

                Section::make('البيانات الشخصية والوضع المالي')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('code')
                            ->label('كود المريض')
                            ->badge()
                            ->color('primary'),

                        TextEntry::make('name')
                            ->label('اسم المريض')
                            ->weight('bold'),

                        TextEntry::make('phone')
                            ->label('رقم الهاتف'),

                        TextEntry::make('gender')
                            ->label('النوع')
                            ->badge(),

                        TextEntry::make('birth_date')
                            ->label('تاريخ الميلاد')
                            ->date('Y-m-d')
                            ->placeholder('—'),

                        TextEntry::make('outstanding_balance')
                            ->label('المديونية المستحقة')
                            ->state(fn (Patient $record): float => $record->outstandingBalance())
                            ->money('EGP')
                            ->badge()
                            ->color(fn (Patient $record): string => $record->outstandingBalance() > 0 ? 'danger' : 'success'),
                    ]),

                Section::make('التنبيهات الطبية الحرجة والتاريخ السريري')
                    ->columns(2)
                    ->visible(function (): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('view_any_patient_vitals');
                    })
                    ->schema([
                        TextEntry::make('resolved_blood_type')
                            ->label('فصيلة الدم')
                            ->state(fn (Patient $record): ?string => $record->resolvedBloodType())
                            ->badge()
                            ->color('danger')
                            ->placeholder('—'),

                        IconEntry::make('is_pregnant_or_lactating')
                            ->label('حمل أو رضاعة')
                            ->boolean()
                            ->trueColor('warning')
                            ->falseColor('gray'),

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

                        TextEntry::make('clinical_alert_notes')
                            ->label('تحذير طبي عاجل')
                            ->placeholder('—')
                            ->columnSpanFull(),

                        TextEntry::make('notes')
                            ->label('ملاحظات سريرية إضافية')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
