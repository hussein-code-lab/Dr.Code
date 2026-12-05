<x-filament-panels::page>
    @php
        $report = $this->report;
    @endphp

    <x-filament::section>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="startDate" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">من تاريخ</label>
                    <input
                        id="startDate"
                        type="date"
                        wire:model.live="startDate"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    />
                </div>
                <div>
                    <label for="endDate" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">إلى تاريخ</label>
                    <input
                        id="endDate"
                        type="date"
                        wire:model.live="endDate"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    />
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-filament::button color="gray" size="sm" wire:click="setPreset('today')">اليوم</x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="setPreset('week')">هذا الأسبوع</x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="setPreset('month')">هذا الشهر</x-filament::button>
            </div>
        </div>
    </x-filament::section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-filament::section>
            <div class="text-xs font-semibold text-gray-500 dark:text-gray-400">إجمالي التحصيلات</div>
            <div class="mt-2 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                {{ number_format($report['gross_collections'], 2) }} ج.م
            </div>
            <div class="mt-1 text-xs text-gray-500">الفواتير الصادرة: {{ $report['invoices_count'] }} (خصومات: {{ number_format($report['total_discounts'], 2) }})</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-semibold text-gray-500 dark:text-gray-400">إجمالي المرتجعات</div>
            <div class="mt-2 text-2xl font-extrabold text-amber-600 dark:text-amber-400">
                {{ number_format($report['total_refunds'], 2) }} ج.م
            </div>
            <div class="mt-1 text-xs text-gray-500">صافي التحصيل: {{ number_format($report['net_collections'], 2) }} ج.م</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-semibold text-gray-500 dark:text-gray-400">إجمالي المصروفات</div>
            <div class="mt-2 text-2xl font-extrabold text-rose-600 dark:text-rose-400">
                {{ number_format($report['total_expenses'], 2) }} ج.م
            </div>
            <div class="mt-1 text-xs text-gray-500">خلال الفترة المحددة</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-semibold text-gray-500 dark:text-gray-400">صافي الربح التشغيلي</div>
            <div class="mt-2 text-2xl font-extrabold {{ $report['net_operating_profit'] >= 0 ? 'text-teal-600 dark:text-teal-400' : 'text-rose-600 dark:text-rose-400' }}">
                {{ number_format($report['net_operating_profit'], 2) }} ج.م
            </div>
            <div class="mt-1 text-xs text-gray-500">صافي التحصيل − إجمالي المصروفات</div>
        </x-filament::section>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-filament::section heading="تفصيل التحصيلات والمرتجعات حسب طريقة الدفع">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs text-gray-500 dark:border-gray-700">
                            <th class="py-2">طريقة الدفع</th>
                            <th class="py-2">التحصيل</th>
                            <th class="py-2">المرتجع</th>
                            <th class="py-2">الصافي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($report['collections_by_method'] as $key => $row)
                            @php
                                $refundTotal = $report['refunds_by_method'][$key]['total'] ?? 0;
                                $net = round($row['total'] - $refundTotal, 2);
                            @endphp
                            <tr>
                                <td class="py-2.5 font-semibold">{{ $row['label'] }}</td>
                                <td class="py-2.5 text-emerald-600">{{ number_format($row['total'], 2) }} ج.م</td>
                                <td class="py-2.5 text-rose-600">{{ number_format($refundTotal, 2) }} ج.م</td>
                                <td class="py-2.5 font-bold">{{ number_format($net, 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="تفصيل المصروفات حسب التصنيف">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs text-gray-500 dark:border-gray-700">
                            <th class="py-2">التصنيف</th>
                            <th class="py-2">العدد</th>
                            <th class="py-2">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($report['expenses_by_category'] as $row)
                            <tr>
                                <td class="py-2.5 font-semibold">{{ $row['label'] }}</td>
                                <td class="py-2.5">{{ $row['count'] }}</td>
                                <td class="py-2.5 font-bold text-rose-600">{{ number_format($row['total'], 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
