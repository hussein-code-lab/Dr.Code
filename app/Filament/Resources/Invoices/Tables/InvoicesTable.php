<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Actions\Billing\RecordPaymentAction;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('رقم الفاتورة')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('patient.name')
                    ->label('اسم المريض')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (Invoice $record): string => "كود: {$record->patient?->code}"),

                TextColumn::make('total_amount')
                    ->label('الإجمالي')
                    ->money('EGP')
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('paid_amount')
                    ->label('المدفوع')
                    ->money('EGP')
                    ->color('success')
                    ->sortable(),

                TextColumn::make('remaining_amount')
                    ->label('المتبقي')
                    ->money('EGP')
                    ->color(fn (Invoice $record): string => (float) $record->remaining_amount > 0 ? 'danger' : 'gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),

                TextColumn::make('created_at')
                    ->label('تاريخ الإصدار')
                    ->dateTime('d/m/Y - h:i A')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('today')
                    ->label('فواتير اليوم')
                    ->query(fn (Builder $query): Builder => $query->whereDate('created_at', today())),

                SelectFilter::make('status')
                    ->label('حالة الفاتورة')
                    ->options(InvoiceStatus::class),
            ])
            ->recordActions([
                Action::make('recordPayment')
                    ->label('تسجيل دفعة')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(function (Invoice $record): bool {
                        $user = auth('admin')->user();

                        return (float) $record->remaining_amount > 0
                            && ! in_array($record->status, [InvoiceStatus::Cancelled, InvoiceStatus::Refunded], true)
                            && $user instanceof Admin
                            && $user->can('create_payment');
                    })
                    ->form([
                        Placeholder::make('remaining_info')
                            ->label('المتبقي على الفاتورة')
                            ->content(fn (Invoice $record): string => number_format((float) $record->remaining_amount, 2).' ج.م'),

                        TextInput::make('amount')
                            ->label('مبلغ الدفعة')
                            ->numeric()
                            ->minValue(0.01)
                            ->default(fn (Invoice $record): float => (float) $record->remaining_amount)
                            ->prefix('EGP')
                            ->required(),

                        Select::make('payment_method')
                            ->label('طريقة الدفع')
                            ->options(PaymentMethod::class)
                            ->default(PaymentMethod::Cash)
                            ->required(),

                        TextInput::make('reference_number')
                            ->label('رقم المرجع (اختياري)')
                            ->maxLength(100),

                        Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(2),
                    ])
                    ->modalHeading('تسجيل دفعة مالية')
                    ->modalSubmitActionLabel('تأكيد السداد')
                    ->action(function (Invoice $record, array $data): void {
                        $method = $data['payment_method'] instanceof PaymentMethod
                            ? $data['payment_method']
                            : PaymentMethod::from($data['payment_method']);

                        app(RecordPaymentAction::class)->execute(
                            invoice: $record,
                            amount: (float) $data['amount'],
                            paymentMethod: $method,
                            receivedBy: auth('admin')->id(),
                            referenceNumber: $data['reference_number'] ?? null,
                            notes: $data['notes'] ?? null,
                        );

                        Notification::make()
                            ->title('تم تسجيل الدفعة بنجاح')
                            ->success()
                            ->send();
                    }),

                Action::make('print')
                    ->label('طباعة PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Invoice $record): string => route('invoices.print', $record))
                    ->openUrlInNewTab(),

                ViewAction::make()->label('عرض'),
                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
