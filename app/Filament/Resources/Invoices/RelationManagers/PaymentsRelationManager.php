<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Actions\Billing\RecordPaymentAction;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Invoice;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'الدفعات المسجلة';

    protected static ?string $modelLabel = 'دفعة';

    protected static ?string $pluralModelLabel = 'الدفعات';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('amount')
                    ->label('المبلغ')
                    ->numeric()
                    ->minValue(0.01)
                    ->default(fn (): float => (float) $this->getOwnerRecord()->remaining_amount)
                    ->prefix('EGP')
                    ->required(),

                Select::make('payment_method')
                    ->label('طريقة الدفع')
                    ->options(PaymentMethod::class)
                    ->default(PaymentMethod::Cash)
                    ->required(),

                TextInput::make('reference_number')
                    ->label('رقم المرجع')
                    ->maxLength(100),

                Textarea::make('notes')
                    ->label('ملاحظات')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('paid_at')
                    ->label('تاريخ ووقت السداد')
                    ->dateTime('d/m/Y h:i A')
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('المبلغ')
                    ->money('EGP')
                    ->color('success')
                    ->weight('bold'),

                TextColumn::make('payment_method')
                    ->label('طريقة الدفع')
                    ->badge(),

                TextColumn::make('reference_number')
                    ->label('المرجع')
                    ->placeholder('—'),

                TextColumn::make('receiver.name')
                    ->label('المُحصّل')
                    ->placeholder('—'),

                TextColumn::make('cash_shift_id')
                    ->label('الوردية')
                    ->prefix('#')
                    ->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('تسجيل دفعة جديدة')
                    ->visible(function (): bool {
                        /** @var Invoice $invoice */
                        $invoice = $this->getOwnerRecord();
                        $user = auth('admin')->user();

                        return (float) $invoice->remaining_amount > 0
                            && ! in_array($invoice->status, [InvoiceStatus::Cancelled, InvoiceStatus::Refunded], true)
                            && $user instanceof Admin
                            && $user->can('create_payment');
                    })
                    ->using(function (array $data): Model {
                        /** @var Invoice $invoice */
                        $invoice = $this->getOwnerRecord();
                        $method = $data['payment_method'] instanceof PaymentMethod
                            ? $data['payment_method']
                            : PaymentMethod::from($data['payment_method']);

                        return app(RecordPaymentAction::class)->execute(
                            invoice: $invoice,
                            amount: (float) $data['amount'],
                            paymentMethod: $method,
                            receivedBy: auth('admin')->id(),
                            referenceNumber: $data['reference_number'] ?? null,
                            notes: $data['notes'] ?? null,
                        );
                    }),
            ]);
    }
}
