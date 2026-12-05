<?php

namespace App\Filament\Resources\Services;

use App\Enums\ServiceCategory;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'الخدمات والأسعار';

    protected static ?string $modelLabel = 'خدمة طبية';

    protected static ?string $pluralModelLabel = 'دليل الخدمات والأسعار';

    protected static string|UnitEnum|null $navigationGroup = 'الحسابات والمالية';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الخدمة الطبية')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم الخدمة')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('كود الخدمة')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Select::make('category')
                            ->label('التصنيف')
                            ->options(ServiceCategory::class)
                            ->required(),

                        TextInput::make('default_price')
                            ->label('السعر الافتراضي')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('EGP')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('مفعّلة ومتاحة للفوترة')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('category')
            ->columns([
                TextColumn::make('code')
                    ->label('الكود')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('اسم الخدمة')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category')
                    ->label('التصنيف')
                    ->badge()
                    ->sortable(),

                TextColumn::make('default_price')
                    ->label('السعر الافتراضي')
                    ->money('EGP')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('مفعّلة')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('التصنيف')
                    ->options(ServiceCategory::class),

                TernaryFilter::make('is_active')
                    ->label('حالة التفعيل'),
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
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
