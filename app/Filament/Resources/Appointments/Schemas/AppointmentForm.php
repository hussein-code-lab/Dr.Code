<?php

namespace App\Filament\Resources\Appointments\Schemas;

use App\Actions\Scheduling\ValidateBookingAvailabilityAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Models\Admin;
use App\Models\Patient;
use App\Models\Service;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class AppointmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('تفاصيل الموعد')
                    ->columns(2)
                    ->schema([
                        Select::make('patient_id')
                            ->label('المريض')
                            ->relationship('patient', 'name')
                            ->searchable(['name', 'phone', 'code'])
                            ->preload()
                            ->live()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('اسم المريض')
                                    ->required(),
                                TextInput::make('phone')
                                    ->label('رقم الهاتف')
                                    ->required(),
                                Select::make('gender')
                                    ->label('النوع')
                                    ->options(Gender::class)
                                    ->required(),
                            ]),

                        Select::make('doctor_id')
                            ->label('الطبيب (اختياري)')
                            ->options(fn (): array => Admin::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->live()
                            ->nullable(),

                        DatePicker::make('appointment_date')
                            ->label('تاريخ الكشف')
                            ->default(today())
                            ->live()
                            ->required(),

                        Placeholder::make('day_capacity_status')
                            ->label('سعة الحجوزات لهذا التاريخ')
                            ->content(function (Get $get): string {
                                $date = $get('appointment_date');

                                if (blank($date)) {
                                    return '—';
                                }

                                $doctorId = filled($get('doctor_id')) ? (int) $get('doctor_id') : null;
                                $summary = app(ValidateBookingAvailabilityAction::class)->getDayCapacitySummary($date, $doctorId);

                                if ($summary['is_holiday']) {
                                    return 'إجازة استثنائية'.($summary['reason'] ? " ({$summary['reason']})" : '');
                                }

                                if (! $summary['is_working_day']) {
                                    return 'يوم إجازة أسبوعية (غير متاح للحجز)';
                                }

                                if ($summary['max_bookings'] === null) {
                                    return "{$summary['current_count']} حجز (بدون حد أقصى محدد)";
                                }

                                return "{$summary['current_count']} / {$summary['max_bookings']} حجز";
                            }),

                        Placeholder::make('patient_debt_alert')
                            ->label('مديونية المريض')
                            ->visible(function (Get $get): bool {
                                $patientId = $get('patient_id');

                                return filled($patientId) && (Patient::find($patientId)?->outstandingBalance() ?? 0.0) > 0;
                            })
                            ->content(function (Get $get): string {
                                $balance = Patient::find($get('patient_id'))?->outstandingBalance() ?? 0.0;

                                return 'تنبيه: على المريض مديونية سابقة بقيمة '.number_format($balance, 2).' ج.م';
                            })
                            ->columnSpanFull(),

                        Select::make('type')
                            ->label('نوع الموعد')
                            ->options(AppointmentType::class)
                            ->default(AppointmentType::Examination)
                            ->required(),

                        Select::make('service_id')
                            ->label('الخدمة المطلوبة (اختياري)')
                            ->relationship(
                                name: 'service',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('id'),
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->nullable()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $service = Service::find((int) $state);

                                if ($service !== null) {
                                    $set('fee', (float) $service->default_price);
                                    $set('type', $service->inferredAppointmentType()->value);
                                }
                            }),

                        Select::make('source')
                            ->label('مصدر الحجز')
                            ->options(AppointmentSource::class)
                            ->default(AppointmentSource::Reception)
                            ->required(),

                        TextInput::make('fee')
                            ->label('سعر الكشف')
                            ->numeric()
                            ->prefix('EGP')
                            ->default(300.00),

                        Toggle::make('is_emergency')
                            ->label('حالة طوارئ (تجاوز الحد الأقصى للسعة)')
                            ->default(false)
                            ->visible(function (): bool {
                                $user = auth('admin')->user();

                                return $user instanceof Admin && $user->can('override_booking_capacity');
                            }),

                        Toggle::make('is_paid')
                            ->label('تم السداد؟')
                            ->default(false),

                        Textarea::make('notes')
                            ->label('ملاحظات / سبب الزيارة')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
