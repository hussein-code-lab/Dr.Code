<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-950 dark:text-white">
                    حالة وردية الخزينة الحالية
                </h3>

                @if ($shift)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        وردية #{{ $shift->id }}@if ($shift->user) ({{ $shift->user->name }})@endif مفتوحة منذ {{ $shift->opened_at?->format('Y-m-d h:i A') }}
                        — الرصيد الافتتاحي: <strong>{{ number_format((float) $shift->opening_balance, 2) }} ج.م</strong>
                        | كاش محصل: <strong>{{ number_format($cashPayments, 2) }} ج.م</strong>
                        | مصروفات نقدية: <strong>{{ number_format($cashExpenses, 2) }} ج.م</strong>
                        | المتوقع بالخزينة: <strong class="text-primary-600 dark:text-primary-400">{{ number_format($expectedCash, 2) }} ج.م</strong>
                    </p>
                @else
                    <p class="mt-1 text-sm text-amber-600 dark:text-amber-400">
                        لا توجد وردية خزينة مفتوحة لك حالياً. افتح وردية جديدة لربط التحصيلات والمصروفات النقدية بها تلقائياً.
                    </p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if ($shift)
                    {{ $this->closeShiftAction }}
                @else
                    {{ $this->openShiftAction }}
                @endif
            </div>
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
