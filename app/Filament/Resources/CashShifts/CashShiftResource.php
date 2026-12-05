<?php

namespace App\Filament\Resources\CashShifts;

use App\Actions\Finance\CloseCashShiftAction;
use App\Enums\CashShiftStatus;
use App\Filament\Resources\CashShifts\Pages\CreateCashShift;
use App\Filament\Resources\CashShifts\Pages\ListCashShifts;
use App\Filament\Resources\CashShifts\Pages\ViewCashShift;
use App\Models\Admin;
use App\Models\CashShift;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CashShiftResource extends Resource
{
    protected static ?string $model = CashShift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'ورديات الخزينة';

    protected static ?string $modelLabel = 'وردية خزينة';

    protected static ?string $pluralModelLabel = 'ورديات الخزينة وإغلاق العهدة';

    protected static string|UnitEnum|null $navigationGroup = 'الحسابات والمالية';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('فتح وردية خزينة جديدة')
                    ->columns(2)
                    ->schema([
                        TextInput::make('opening_balance')
                            ->label('الرصيد الافتتاحي (العهدة النقدية)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->prefix('EGP')
                            ->required(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الوردية')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('id')
                            ->label('رقم الوردية')
                            ->prefix('#')
                            ->badge(),

                        TextEntry::make('user.name')
                            ->label('الموظف المسؤول'),

                        TextEntry::make('status')
                            ->label('الحالة')
                            ->badge(),

                        TextEntry::make('opened_at')
                            ->label('وقت الفتح')
                            ->dateTime('Y-m-d h:i A'),

                        TextEntry::make('closed_at')
                            ->label('وقت الإغلاق')
                            ->dateTime('Y-m-d h:i A')
                            ->placeholder('لا تزال مفتوحة'),

                        TextEntry::make('verifier.name')
                            ->label('المراجع / المعتمد')
                            ->placeholder('لم تُعتمد بعد'),
                    ]),

                Section::make('ملخص التسوية النقدية')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('opening_balance')
                            ->label('الرصيد الافتتاحي')
                            ->money('EGP'),

                        TextEntry::make('expected_cash')
                            ->label('النقدية المتوقعة')
                            ->state(fn (CashShift $record): float => $record->status === CashShiftStatus::Open
                                ? $record->calculateExpectedCash()
                                : (float) $record->expected_cash)
                            ->money('EGP')
                            ->color('info'),

                        TextEntry::make('actual_cash')
                            ->label('النقدية الفعلية')
                            ->money('EGP')
                            ->placeholder('—'),

                        TextEntry::make('difference')
                            ->label('الفرق (العجز / الزيادة)')
                            ->money('EGP')
                            ->color(fn (CashShift $record): string => match (true) {
                                $record->difference === null => 'gray',
                                (float) $record->difference < 0 => 'danger',
                                (float) $record->difference > 0 => 'info',
                                default => 'success',
                            })
                            ->placeholder('—'),

                        TextEntry::make('closing_notes')
                            ->label('ملاحظات الإغلاق')
                            ->placeholder('لا توجد ملاحظات')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('opened_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('مسؤول الوردية')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),

                TextColumn::make('opened_at')
                    ->label('وقت الفتح')
                    ->dateTime('d/m/Y h:i A')
                    ->sortable(),

                TextColumn::make('closed_at')
                    ->label('وقت الإغلاق')
                    ->dateTime('d/m/Y h:i A')
                    ->placeholder('مفتوحة الآن'),

                TextColumn::make('opening_balance')
                    ->label('الافتتاحي')
                    ->money('EGP'),

                TextColumn::make('expected_cash')
                    ->label('المتوقع')
                    ->state(fn (CashShift $record): float => $record->status === CashShiftStatus::Open
                        ? $record->calculateExpectedCash()
                        : (float) $record->expected_cash)
                    ->money('EGP'),

                TextColumn::make('actual_cash')
                    ->label('الفعلي')
                    ->money('EGP')
                    ->placeholder('—'),

                TextColumn::make('difference')
                    ->label('الفرق')
                    ->money('EGP')
                    ->color(fn (CashShift $record): string => match (true) {
                        $record->difference === null => 'gray',
                        (float) $record->difference < 0 => 'danger',
                        (float) $record->difference > 0 => 'info',
                        default => 'success',
                    })
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(CashShiftStatus::class),

                SelectFilter::make('user_id')
                    ->label('الموظف')
                    ->options(fn (): array => Admin::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('closeShift')
                    ->label('إغلاق الوردية')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->visible(function (CashShift $record): bool {
                        $user = auth('admin')->user();

                        return $record->status === CashShiftStatus::Open
                            && $user instanceof Admin
                            && $user->can('close', $record);
                    })
                    ->form([
                        Placeholder::make('live_summary')
                            ->label('ملخص النقدية المتوقعة')
                            ->content(fn (CashShift $record): string => sprintf(
                                'الافتتاحي: %s ج.م | الكاش المحصل: %s ج.م | المصروفات النقدية: %s ج.م | المتوقع: %s ج.م',
                                number_format((float) $record->opening_balance, 2),
                                number_format($record->cashPaymentsTotal(), 2),
                                number_format($record->cashExpensesTotal(), 2),
                                number_format($record->calculateExpectedCash(), 2),
                            )),

                        TextInput::make('actual_cash')
                            ->label('المبلغ النقدي الفعلي بعد الجرد')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('EGP')
                            ->required(),

                        Textarea::make('closing_notes')
                            ->label('ملاحظات الإغلاق (سبب العجز أو الزيادة إن وجد)')
                            ->rows(3),
                    ])
                    ->modalHeading('إغلاق وتسليم وردية الخزينة')
                    ->modalSubmitActionLabel('تأكيد الإغلاق')
                    ->action(function (CashShift $record, array $data): void {
                        $closed = app(CloseCashShiftAction::class)->execute(
                            shift: $record,
                            actualCash: (float) $data['actual_cash'],
                            closingNotes: $data['closing_notes'] ?? null,
                        );

                        Notification::make()
                            ->title('تم إغلاق الوردية بنجاح')
                            ->body('الفرق النقدي المسجل: '.number_format((float) $closed->difference, 2).' ج.م')
                            ->success()
                            ->send();
                    }),

                Action::make('verifyShift')
                    ->label('اعتماد المراجعة')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(function (CashShift $record): bool {
                        $user = auth('admin')->user();

                        return $record->status === CashShiftStatus::Closed
                            && $record->verified_by === null
                            && $user instanceof Admin
                            && $user->can('verify', $record);
                    })
                    ->action(function (CashShift $record): void {
                        $record->update(['verified_by' => auth('admin')->id()]);

                        Notification::make()
                            ->title('تم اعتماد مراجعة الوردية بنجاح')
                            ->success()
                            ->send();
                    }),

                Action::make('print')
                    ->label('طباعة Z-Report')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (CashShift $record): string => route('cash-shifts.print', $record))
                    ->openUrlInNewTab(),

                ViewAction::make()->label('التفاصيل'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCashShifts::route('/'),
            'create' => CreateCashShift::route('/create'),
            'view' => ViewCashShift::route('/{record}'),
        ];
    }
}
