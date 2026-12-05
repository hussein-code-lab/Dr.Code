<?php

namespace App\Filament\Resources\DoctorExceptions;

use App\Enums\DoctorExceptionType;
use App\Filament\Resources\DoctorExceptions\Pages\CreateDoctorException;
use App\Filament\Resources\DoctorExceptions\Pages\EditDoctorException;
use App\Filament\Resources\DoctorExceptions\Pages\ListDoctorExceptions;
use App\Models\Admin;
use App\Models\DoctorException;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DoctorExceptionResource extends Resource
{
    protected static ?string $model = DoctorException::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $navigationLabel = 'الإجازات والمواعيد الاستثنائية';

    protected static ?string $modelLabel = 'استثناء جدول';

    protected static ?string $pluralModelLabel = 'الإجازات والمواعيد الاستثنائية';

    protected static string|UnitEnum|null $navigationGroup = 'العيادة والفحص الطبي';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('تفاصيل الاستثناء أو الإجازة')
                    ->columns(2)
                    ->schema([
                        Select::make('doctor_id')
                            ->label('الطبيب (اتركه فارغاً للعيادة بالكامل)')
                            ->options(fn (): array => Admin::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->nullable(),

                        DatePicker::make('exception_date')
                            ->label('التاريخ')
                            ->required(),

                        Select::make('type')
                            ->label('نوع الاستثناء')
                            ->options(DoctorExceptionType::class)
                            ->default(DoctorExceptionType::Holiday)
                            ->live()
                            ->required(),

                        TextInput::make('reason')
                            ->label('السبب / البيان')
                            ->placeholder('مثال: إجازة رسمية / مؤتمر طبي')
                            ->maxLength(255),

                        TimePicker::make('start_time')
                            ->label('بداية العمل الاستثنائية')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => in_array($get('type'), [DoctorExceptionType::CustomHours, DoctorExceptionType::CustomHours->value], true)),

                        TimePicker::make('end_time')
                            ->label('نهاية العمل الاستثنائية')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => in_array($get('type'), [DoctorExceptionType::CustomHours, DoctorExceptionType::CustomHours->value], true)),

                        TextInput::make('max_bookings')
                            ->label('السعة القصوى لهذا اليوم')
                            ->numeric()
                            ->minValue(1)
                            ->visible(fn (Get $get): bool => in_array($get('type'), [DoctorExceptionType::CustomHours, DoctorExceptionType::CustomHours->value], true)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('exception_date', 'desc')
            ->columns([
                TextColumn::make('exception_date')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('doctor.name')
                    ->label('الطبيب')
                    ->placeholder('العيادة بالكامل'),

                TextColumn::make('type')
                    ->label('النوع')
                    ->badge(),

                TextColumn::make('max_bookings')
                    ->label('السعة الاستثنائية')
                    ->placeholder('—'),

                TextColumn::make('reason')
                    ->label('السبب')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('النوع')
                    ->options(DoctorExceptionType::class),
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
            'index' => ListDoctorExceptions::route('/'),
            'create' => CreateDoctorException::route('/create'),
            'edit' => EditDoctorException::route('/{record}/edit'),
        ];
    }
}
