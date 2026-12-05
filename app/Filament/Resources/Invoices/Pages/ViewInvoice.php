<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Actions\Billing\RefundPaymentAction;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Admin;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refundPayment')
                ->label('استرداد مبلغ (مرتجع)')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(function (): bool {
                    /** @var Invoice $record */
                    $record = $this->record;
                    $user = auth('admin')->user();

                    return (float) $record->paid_amount > 0
                        && $user instanceof Admin
                        && ($user->hasRole('super_admin') || $user->can('refund_payment'));
                })
                ->form([
                    Placeholder::make('paid_info')
                        ->label('الرصيد المدفوع القابل للاسترداد')
                        ->content(fn (): string => number_format((float) $this->record->paid_amount, 2).' ج.م'),

                    TextInput::make('amount')
                        ->label('مبلغ الاسترداد')
                        ->numeric()
                        ->minValue(0.01)
                        ->default(fn (): float => (float) $this->record->paid_amount)
                        ->prefix('EGP')
                        ->required(),

                    Select::make('payment_method')
                        ->label('طريقة رد المبلغ')
                        ->options([
                            PaymentMethod::Cash->value => PaymentMethod::Cash->getLabel(),
                            PaymentMethod::BankTransfer->value => PaymentMethod::BankTransfer->getLabel(),
                            PaymentMethod::Instapay->value => PaymentMethod::Instapay->getLabel(),
                            PaymentMethod::Wallet->value => PaymentMethod::Wallet->getLabel(),
                        ])
                        ->default(PaymentMethod::Cash->value)
                        ->required(),

                    TextInput::make('reason')
                        ->label('سبب المرتجع')
                        ->placeholder('مثال: إلغاء إجراء طبي أو خطأ في التحصيل')
                        ->required()
                        ->maxLength(255),
                ])
                ->modalHeading('تسجيل مرتجع مالي (استرداد مبلغ)')
                ->modalSubmitActionLabel('تأكيد الاسترداد')
                ->action(function (array $data): void {
                    /** @var Invoice $record */
                    $record = $this->record;
                    $method = $data['payment_method'] instanceof PaymentMethod
                        ? $data['payment_method']
                        : PaymentMethod::from($data['payment_method']);

                    app(RefundPaymentAction::class)->execute(
                        invoice: $record,
                        amount: (float) $data['amount'],
                        paymentMethod: $method,
                        reason: (string) $data['reason'],
                        processedBy: auth('admin')->id(),
                    );

                    $this->refreshFormData(['paid_amount', 'remaining_amount', 'status']);

                    Notification::make()
                        ->title('تم تسجيل المرتجع المالي بنجاح')
                        ->warning()
                        ->send();
                }),

            Action::make('print')
                ->label('طباعة الفاتورة PDF')
                ->icon('heroicon-o-printer')
                ->url(fn (Invoice $record): string => route('invoices.print', $record))
                ->openUrlInNewTab(),
            EditAction::make(),
        ];
    }
}
