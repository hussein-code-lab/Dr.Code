<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Actions\Medical\RecordPatientVitalsAction;
use App\Models\Admin;
use App\Models\Patient;
use App\Models\PatientVitals;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VitalsRelationManager extends RelationManager
{
    protected static string $relationship = 'vitals';

    protected static ?string $title = 'سجل العلامات الحيوية';

    protected static ?string $modelLabel = 'قراءة علامات حيوية';

    protected static ?string $pluralModelLabel = 'العلامات الحيوية';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->can('view_any_patient_vitals');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('blood_pressure_systolic')
                    ->label('الضغط الانقباضي (Systolic)')
                    ->numeric()
                    ->minValue(50)
                    ->maxValue(300)
                    ->placeholder('120'),

                TextInput::make('blood_pressure_diastolic')
                    ->label('الضغط الانبساطي (Diastolic)')
                    ->numeric()
                    ->minValue(30)
                    ->maxValue(200)
                    ->placeholder('80'),

                TextInput::make('heart_rate')
                    ->label('معدل النبض (bpm)')
                    ->numeric()
                    ->minValue(30)
                    ->maxValue(250)
                    ->placeholder('75'),

                TextInput::make('temperature')
                    ->label('درجة الحرارة (°C)')
                    ->numeric()
                    ->step(0.1)
                    ->minValue(34)
                    ->maxValue(43)
                    ->placeholder('37.0'),

                TextInput::make('weight_kg')
                    ->label('الوزن (كجم)')
                    ->numeric()
                    ->step(0.1)
                    ->minValue(1)
                    ->maxValue(350)
                    ->placeholder('72.5'),

                TextInput::make('blood_sugar')
                    ->label('سكر الدم (mg/dL)')
                    ->numeric()
                    ->minValue(20)
                    ->maxValue(700)
                    ->placeholder('110'),

                TextInput::make('oxygen_saturation')
                    ->label('نسبة الأكسجين SpO2 (%)')
                    ->numeric()
                    ->minValue(50)
                    ->maxValue(100)
                    ->placeholder('98'),

                DateTimePicker::make('recorded_at')
                    ->label('تاريخ ووقت القياس')
                    ->default(now())
                    ->required()
                    ->columnSpan(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('recorded_at', 'desc')
            ->columns([
                TextColumn::make('recorded_at')
                    ->label('تاريخ القياس')
                    ->dateTime('Y-m-d h:i A')
                    ->sortable(),

                TextColumn::make('blood_pressure')
                    ->label('الضغط')
                    ->state(fn (PatientVitals $record): string => $record->formattedBloodPressure())
                    ->badge()
                    ->color(fn (PatientVitals $record): string => ($record->blood_pressure_systolic >= 140 || $record->blood_pressure_diastolic >= 90) ? 'danger' : 'success'),

                TextColumn::make('heart_rate')
                    ->label('النبض')
                    ->suffix(' bpm')
                    ->placeholder('—'),

                TextColumn::make('temperature')
                    ->label('الحرارة')
                    ->suffix(' °C')
                    ->placeholder('—'),

                TextColumn::make('weight_kg')
                    ->label('الوزن')
                    ->suffix(' كجم')
                    ->placeholder('—'),

                TextColumn::make('blood_sugar')
                    ->label('السكر')
                    ->suffix(' mg/dL')
                    ->badge()
                    ->color(fn (PatientVitals $record): string => ($record->blood_sugar !== null && $record->blood_sugar >= 200) ? 'danger' : 'info')
                    ->placeholder('—'),

                TextColumn::make('oxygen_saturation')
                    ->label('SpO2')
                    ->suffix('%')
                    ->placeholder('—'),

                TextColumn::make('recorder.name')
                    ->label('المُسجّل')
                    ->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('تسجيل قراءة جديدة')
                    ->using(function (array $data): Model {
                        /** @var Patient $patient */
                        $patient = $this->getOwnerRecord();

                        return app(RecordPatientVitalsAction::class)->execute($patient, $data);
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
