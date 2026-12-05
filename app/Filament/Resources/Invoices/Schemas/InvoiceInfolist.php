<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الفاتورة')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('invoice_number')
                            ->label('رقم الفاتورة')
                            ->badge(),

                        TextEntry::make('patient.name')
                            ->label('المريض'),

                        TextEntry::make('status')
                            ->label('الحالة')
                            ->badge(),

                        TextEntry::make('subtotal')
                            ->label('المجموع الفرعي')
                            ->money('EGP'),

                        TextEntry::make('discount_amount')
                            ->label('الخصم')
                            ->money('EGP'),

                        TextEntry::make('total_amount')
                            ->label('صافي الإجمالي')
                            ->money('EGP')
                            ->weight('bold'),

                        TextEntry::make('paid_amount')
                            ->label('المدفوع')
                            ->money('EGP')
                            ->color('success'),

                        TextEntry::make('remaining_amount')
                            ->label('المتبقي')
                            ->money('EGP')
                            ->color('danger'),

                        TextEntry::make('discount_reason')
                            ->label('سبب الخصم')
                            ->placeholder('—'),
                    ]),

                Section::make('بنود الخدمات')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('description')->label('البيان'),
                                TextEntry::make('quantity')->label('الكمية'),
                                TextEntry::make('unit_price')->label('سعر الوحدة')->money('EGP'),
                                TextEntry::make('total_price')->label('الإجمالي')->money('EGP')->weight('bold'),
                            ]),
                    ]),
            ]);
    }
}
