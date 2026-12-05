<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\ExpenseCategory;
use App\Enums\ExpensePaymentMethod;
use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Expenses\Pages\EditExpense;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Models\Expense;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $navigationLabel = 'المصروفات النثرية';

    protected static ?string $modelLabel = 'مصروف';

    protected static ?string $pluralModelLabel = 'سجل المصروفات';

    protected static string|UnitEnum|null $navigationGroup = 'الحسابات والمالية';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المصروف')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('بيان المصروف')
                            ->required()
                            ->maxLength(255),

                        Select::make('category')
                            ->label('التصنيف')
                            ->options(ExpenseCategory::class)
                            ->required(),

                        TextInput::make('amount')
                            ->label('القيمة')
                            ->numeric()
                            ->minValue(0.01)
                            ->prefix('EGP')
                            ->required(),

                        Select::make('payment_method')
                            ->label('طريقة الصرف')
                            ->options(ExpensePaymentMethod::class)
                            ->default(ExpensePaymentMethod::Cash)
                            ->required(),

                        DatePicker::make('expense_date')
                            ->label('تاريخ الصرف')
                            ->default(today())
                            ->required(),

                        FileUpload::make('receipt_path')
                            ->label('صورة الإيصال (اختياري)')
                            ->directory('expense-receipts')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(4096),

                        Textarea::make('notes')
                            ->label('ملاحظات إضافية')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('expense_date', 'desc')
            ->columns([
                TextColumn::make('expense_date')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('title')
                    ->label('البيان')
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('category')
                    ->label('التصنيف')
                    ->badge(),

                TextColumn::make('payment_method')
                    ->label('طريقة الصرف')
                    ->badge(),

                TextColumn::make('amount')
                    ->label('القيمة')
                    ->money('EGP')
                    ->color('danger')
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('cash_shift_id')
                    ->label('الوردية')
                    ->prefix('#')
                    ->placeholder('—'),

                TextColumn::make('creator.name')
                    ->label('سُجل بواسطة')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('التصنيف')
                    ->options(ExpenseCategory::class),

                SelectFilter::make('payment_method')
                    ->label('طريقة الصرف')
                    ->options(ExpensePaymentMethod::class),

                Filter::make('expense_date')
                    ->label('الفترة الزمنية')
                    ->form([
                        DatePicker::make('from')->label('من تاريخ'),
                        DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('expense_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('expense_date', '<=', $date));
                    }),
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
            'index' => ListExpenses::route('/'),
            'create' => CreateExpense::route('/create'),
            'edit' => EditExpense::route('/{record}/edit'),
        ];
    }
}
