<?php

namespace App\Filament\Resources\DoctorSchedules;

use App\Enums\DayOfWeek;
use App\Filament\Resources\DoctorSchedules\Pages\CreateDoctorSchedule;
use App\Filament\Resources\DoctorSchedules\Pages\EditDoctorSchedule;
use App\Filament\Resources\DoctorSchedules\Pages\ListDoctorSchedules;
use App\Models\Admin;
use App\Models\DoctorSchedule;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class DoctorScheduleResource extends Resource
{
    protected static ?string $model = DoctorSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'جدول مواعيد العمل';

    protected static ?string $modelLabel = 'موعد عمل أسبوعي';

    protected static ?string $pluralModelLabel = 'جدول مواعيد العمل الأسبوعي';

    protected static string|UnitEnum|null $navigationGroup = 'العيادة والفحص الطبي';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('إعدادات يوم العمل')
                    ->columns(2)
                    ->schema([
                        Select::make('doctor_id')
                            ->label('الطبيب (اتركه فارغاً لجدول العيادة العام)')
                            ->options(fn (): array => Admin::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->nullable(),

                        Select::make('day_of_week')
                            ->label('يوم الأسبوع')
                            ->options(DayOfWeek::class)
                            ->required(),

                        TimePicker::make('start_time')
                            ->label('بداية العمل')
                            ->seconds(false)
                            ->default('16:00')
                            ->required(),

                        TimePicker::make('end_time')
                            ->label('نهاية العمل')
                            ->seconds(false)
                            ->default('22:00')
                            ->required(),

                        TextInput::make('max_bookings')
                            ->label('الحد الأقصى للحجوزات')
                            ->numeric()
                            ->minValue(0)
                            ->default(30)
                            ->required(),

                        TextInput::make('slot_duration_minutes')
                            ->label('مدة الكشف التقريبية (بالدقائق)')
                            ->numeric()
                            ->minValue(5)
                            ->default(15)
                            ->required(),

                        Toggle::make('is_working_day')
                            ->label('يوم عمل مفتوح للحجز')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('day_of_week')
            ->columns([
                TextColumn::make('day_of_week')
                    ->label('اليوم')
                    ->badge()
                    ->sortable(),

                TextColumn::make('doctor.name')
                    ->label('الطبيب')
                    ->placeholder('جدول العيادة العام'),

                TextColumn::make('start_time')
                    ->label('من الساعة'),

                TextColumn::make('end_time')
                    ->label('إلى الساعة'),

                TextColumn::make('max_bookings')
                    ->label('السعة القصوى')
                    ->suffix(' حجز')
                    ->badge()
                    ->color('info'),

                TextColumn::make('slot_duration_minutes')
                    ->label('مدة الكشف')
                    ->suffix(' دقيقة'),

                IconColumn::make('is_working_day')
                    ->label('يوم عمل')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_working_day')
                    ->label('حالة اليوم'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDoctorSchedules::route('/'),
            'create' => CreateDoctorSchedule::route('/create'),
            'edit' => EditDoctorSchedule::route('/{record}/edit'),
        ];
    }
}
