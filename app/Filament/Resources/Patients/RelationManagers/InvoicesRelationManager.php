<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Admin;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'سجل الفواتير والمدفوعات';

    protected static ?string $modelLabel = 'فاتورة';

    protected static ?string $pluralModelLabel = 'الفواتير';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->can('view_any_invoice');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('رقم الفاتورة')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('الإجمالي')
                    ->money('EGP'),

                TextColumn::make('paid_amount')
                    ->label('المدفوع')
                    ->money('EGP')
                    ->color('success'),

                TextColumn::make('remaining_amount')
                    ->label('المتبقي')
                    ->money('EGP')
                    ->color(fn (Invoice $record): string => (float) $record->remaining_amount > 0 ? 'danger' : 'gray'),

                TextColumn::make('status')
                    ->label('الحالة المالية')
                    ->badge(),
            ])
            ->recordActions([
                Action::make('viewInvoice')
                    ->label('عرض')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(function (Invoice $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('view', $record);
                    })
                    ->url(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record])),

                Action::make('printInvoice')
                    ->label('طباعة PDF')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->visible(function (Invoice $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('print', $record);
                    })
                    ->url(fn (Invoice $record): string => route('invoices.print', ['invoice' => $record]))
                    ->openUrlInNewTab(),
            ]);
    }
}
