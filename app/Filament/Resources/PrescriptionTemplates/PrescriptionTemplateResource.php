<?php

namespace App\Filament\Resources\PrescriptionTemplates;

use App\Filament\Resources\PrescriptionTemplates\Pages\CreatePrescriptionTemplate;
use App\Filament\Resources\PrescriptionTemplates\Pages\EditPrescriptionTemplate;
use App\Filament\Resources\PrescriptionTemplates\Pages\ListPrescriptionTemplates;
use App\Models\Medicine;
use App\Models\PrescriptionTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class PrescriptionTemplateResource extends Resource
{
    protected static ?string $model = PrescriptionTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?string $navigationLabel = 'قوالب الروشتات السريعة';

    protected static ?string $modelLabel = 'قالب روشتة';

    protected static ?string $pluralModelLabel = 'مكتبة قوالب الروشتات';

    protected static string|UnitEnum|null $navigationGroup = 'العيادة والفحص الطبي';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات القالب التشخيصي')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم القالب / البروتوكول')
                            ->placeholder('مثال: بروتوكول نزلة برد حادة')
                            ->required()
                            ->maxLength(255),

                        Toggle::make('is_active')
                            ->label('مفعّل ومتاح في شاشة الكشف')
                            ->default(true),

                        Textarea::make('diagnosis')
                            ->label('التشخيص الافتراضي')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('clinical_notes')
                            ->label('ملاحظات سريرية افتراضية')
                            ->rows(2),

                        Textarea::make('default_instructions')
                            ->label('إرشادات ونصائح عامة للمريض')
                            ->rows(2),
                    ]),

                Section::make('قائمة الأدوية في القالب')
                    ->schema([
                        Repeater::make('items')
                            ->label('الأدوية')
                            ->relationship('items')
                            ->orderColumn('sort_order')
                            ->addActionLabel('إضافة دواء للقالب')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->columns(12)
                            ->schema([
                                Select::make('medicine_id')
                                    ->label('اختيار من دليل الأدوية')
                                    ->options(fn (): array => Medicine::query()->orderBy('trade_name')->pluck('trade_name', 'id')->all())
                                    ->searchable()
                                    ->nullable()
                                    ->live()
                                    ->columnSpan(4)
                                    ->afterStateUpdated(function (Set $set, ?int $state): void {
                                        if (! $state) {
                                            return;
                                        }

                                        $medicine = Medicine::find($state);
                                        if (! $medicine) {
                                            return;
                                        }

                                        $set('medicine_name', $medicine->trade_name);
                                        $set('dosage', $medicine->default_dosage ?? 'قرص واحد');
                                        $set('notes', $medicine->default_instructions);
                                    }),

                                TextInput::make('medicine_name')
                                    ->label('اسم الدواء')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(4),

                                TextInput::make('dosage')
                                    ->label('الجرعة')
                                    ->placeholder('قرص واحد')
                                    ->required()
                                    ->columnSpan(2),

                                TextInput::make('frequency')
                                    ->label('التكرار')
                                    ->placeholder('كل 12 ساعة')
                                    ->required()
                                    ->columnSpan(2),

                                TextInput::make('duration')
                                    ->label('المدة')
                                    ->placeholder('لمدة 5 أيام')
                                    ->required()
                                    ->columnSpan(4),

                                TextInput::make('notes')
                                    ->label('تعليمات التناول')
                                    ->placeholder('بعد الأكل')
                                    ->columnSpan(8),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('اسم القالب')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('diagnosis')
                    ->label('التشخيص الافتراضي')
                    ->limit(45)
                    ->placeholder('—'),

                TextColumn::make('items_count')
                    ->label('عدد الأدوية')
                    ->counts('items')
                    ->badge()
                    ->color('primary'),

                IconColumn::make('is_active')
                    ->label('مفعّل')
                    ->boolean(),

                TextColumn::make('creator.name')
                    ->label('أنشئ بواسطة')
                    ->placeholder('النظام'),
            ])
            ->filters([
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
            'index' => ListPrescriptionTemplates::route('/'),
            'create' => CreatePrescriptionTemplate::route('/create'),
            'edit' => EditPrescriptionTemplate::route('/{record}/edit'),
        ];
    }
}
