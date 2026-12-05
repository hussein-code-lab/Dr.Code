<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Models\Admin;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('البيانات الشخصية')
                    ->columns(3)
                    ->schema([
                        TextInput::make('code')
                            ->label('كود المريض')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('يُولّد تلقائياً'),

                        TextInput::make('name')
                            ->label('اسم المريض')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('رقم الهاتف')
                            ->tel()
                            ->required()
                            ->maxLength(20),

                        TextInput::make('national_id')
                            ->label('الرقم القومي')
                            ->maxLength(14),

                        DatePicker::make('birth_date')
                            ->label('تاريخ الميلاد')
                            ->maxDate(now()),

                        Select::make('gender')
                            ->label('النوع')
                            ->options(Gender::class)
                            ->required(),
                    ]),

                Section::make('التنبيهات الطبية الحرجة والتاريخ السريري')
                    ->description('بيانات طبية سرية تظهر للطبيب فقط كشريط تنبيه أعلى شاشة الكشف')
                    ->columns(2)
                    ->collapsible()
                    ->visible(function (): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('view_any_patient_vitals');
                    })
                    ->schema([
                        Select::make('blood_type')
                            ->label('فصيلة الدم')
                            ->options(collect(BloodGroup::cases())->mapWithKeys(fn (BloodGroup $bg): array => [$bg->value => $bg->value])->all())
                            ->searchable(),

                        Toggle::make('is_pregnant_or_lactating')
                            ->label('تنبيه حمل أو رضاعة')
                            ->default(false),

                        TagsInput::make('drug_allergies')
                            ->label('حساسية الأدوية (Drug Allergies)')
                            ->placeholder('أضف دواء واضغط Enter (بنسلين، سلفا، مسكنات...)'),

                        TagsInput::make('chronic_diseases')
                            ->label('الأمراض المزمنة (Chronic Diseases)')
                            ->placeholder('أضف مرضاً واضغط Enter (ضغط، سكري، ربو، قلب...)'),

                        Textarea::make('clinical_alert_notes')
                            ->label('تحذير طبي عاجل (يظهر أعلى شاشة الكشف)')
                            ->placeholder('مثال: يتناول أدوية سيولة — تجنب المسكنات غير الستيرويدية...')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('notes')
                            ->label('ملاحظات سريرية إضافية')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
