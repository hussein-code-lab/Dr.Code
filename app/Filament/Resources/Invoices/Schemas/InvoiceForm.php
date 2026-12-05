<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Models\Patient;
use App\Models\Service;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الفاتورة الأساسية')
                    ->columns(2)
                    ->schema([
                        Select::make('patient_id')
                            ->label('المريض')
                            ->relationship('patient', 'name')
                            ->searchable(['name', 'phone', 'code'])
                            ->preload()
                            ->live()
                            ->required(),

                        Select::make('appointment_id')
                            ->label('الموعد المرتبط (اختياري)')
                            ->relationship('appointment', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => "#{$record->queue_number} — {$record->appointment_date?->format('Y-m-d')} ({$record->patient?->name})")
                            ->searchable()
                            ->nullable(),

                        Placeholder::make('patient_outstanding_balance')
                            ->label('مديونية المريض الحالية')
                            ->content(function (Get $get): string {
                                $patientId = $get('patient_id');

                                if (blank($patientId)) {
                                    return '—';
                                }

                                $balance = Patient::find($patientId)?->outstandingBalance() ?? 0.0;

                                return $balance > 0
                                    ? number_format($balance, 2).' ج.م (رصيد غير مسدد)'
                                    : 'لا توجد مديونية سابقة';
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('بنود الخدمات الطبية')
                    ->schema([
                        Repeater::make('items')
                            ->label('الخدمات')
                            ->addActionLabel('إضافة خدمة للفاتورة')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->live()
                            ->columns(12)
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotals($get, $set))
                            ->schema([
                                Select::make('service_id')
                                    ->label('اختر خدمة من الدليل')
                                    ->options(fn (): array => Service::query()
                                        ->where('is_active', true)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->nullable()
                                    ->live()
                                    ->columnSpan(4)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?int $state): void {
                                        if (! $state) {
                                            return;
                                        }

                                        $service = Service::find($state);

                                        if (! $service) {
                                            return;
                                        }

                                        $set('description', $service->name);
                                        $set('unit_price', (float) $service->default_price);
                                        $qty = max(1, (int) ($get('quantity') ?? 1));
                                        $set('total_price', round($qty * (float) $service->default_price, 2));
                                        static::recalculateTotalsFromItem($get, $set);
                                    }),

                                TextInput::make('description')
                                    ->label('بيان الخدمة')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(4),

                                TextInput::make('quantity')
                                    ->label('الكمية')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->live(onBlur: true)
                                    ->required()
                                    ->columnSpan(1)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $qty = max(1, (int) ($get('quantity') ?? 1));
                                        $price = max(0, (float) ($get('unit_price') ?? 0));
                                        $set('total_price', round($qty * $price, 2));
                                        static::recalculateTotalsFromItem($get, $set);
                                    }),

                                TextInput::make('unit_price')
                                    ->label('السعر')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->required()
                                    ->columnSpan(2)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $qty = max(1, (int) ($get('quantity') ?? 1));
                                        $price = max(0, (float) ($get('unit_price') ?? 0));
                                        $set('total_price', round($qty * $price, 2));
                                        static::recalculateTotalsFromItem($get, $set);
                                    }),

                                TextInput::make('total_price')
                                    ->label('الإجمالي')
                                    ->numeric()
                                    ->disabled()
                                    ->dehydrated()
                                    ->default(0)
                                    ->columnSpan(1),
                            ]),
                    ]),

                Section::make('الحساب الإجمالي والخصم')
                    ->columns(3)
                    ->schema([
                        TextInput::make('discount_amount')
                            ->label('قيمة الخصم')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->prefix('EGP')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotals($get, $set)),

                        TextInput::make('discount_reason')
                            ->label('سبب الخصم (إن وجد)')
                            ->maxLength(255)
                            ->columnSpan(2),

                        TextInput::make('subtotal')
                            ->label('المجموع الفرعي')
                            ->numeric()
                            ->prefix('EGP')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('total_amount')
                            ->label('صافي الإجمالي المطلوب')
                            ->numeric()
                            ->prefix('EGP')
                            ->disabled()
                            ->dehydrated(false),

                        Placeholder::make('live_total_preview')
                            ->label('ملخص لحظي')
                            ->content(function (Get $get): string {
                                $items = $get('items') ?? [];
                                $subtotal = 0.0;

                                foreach ($items as $item) {
                                    $subtotal += max(1, (int) ($item['quantity'] ?? 1)) * max(0, (float) ($item['unit_price'] ?? 0));
                                }

                                $discount = max(0, (float) ($get('discount_amount') ?? 0));
                                $total = max(0, $subtotal - $discount);

                                return number_format($total, 2).' ج.م';
                            }),
                    ]),
            ]);
    }

    private static function recalculateTotals(Get $get, Set $set): void
    {
        $items = $get('items') ?? [];
        $subtotal = 0.0;

        foreach ($items as $item) {
            $subtotal += max(1, (int) ($item['quantity'] ?? 1)) * max(0, (float) ($item['unit_price'] ?? 0));
        }

        $discount = max(0, (float) ($get('discount_amount') ?? 0));
        $total = round(max(0, $subtotal - $discount), 2);

        $set('subtotal', round($subtotal, 2));
        $set('total_amount', $total);
    }

    private static function recalculateTotalsFromItem(Get $get, Set $set): void
    {
        $items = $get('../../items') ?? [];
        $subtotal = 0.0;

        foreach ($items as $item) {
            $subtotal += max(1, (int) ($item['quantity'] ?? 1)) * max(0, (float) ($item['unit_price'] ?? 0));
        }

        $discount = max(0, (float) ($get('../../discount_amount') ?? 0));
        $total = round(max(0, $subtotal - $discount), 2);

        $set('../../subtotal', round($subtotal, 2));
        $set('../../total_amount', $total);
    }
}
