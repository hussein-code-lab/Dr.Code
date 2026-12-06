<x-filament-panels::page>
    @php
        $report = $this->report;
        $totalExpenseCount = collect($report['expenses_by_category'] ?? [])->sum('count');
        $isProfitPositive = ($report['net_operating_profit'] ?? 0) >= 0;
        $printUrl = route('reports.financial.print', [
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
        ]);
    @endphp

    <style>
        .drcode-fr-root {
            --fr-border: #e5e7eb;
            --fr-border-subtle: #f3f4f6;
            --fr-surface-muted: #f9fafb;
            --fr-input-bg: #ffffff;
            --fr-input-border: #d1d5db;
            --fr-text-main: #111827;
            --fr-text-muted: #6b7280;
            --fr-emerald: #059669;
            --fr-amber: #d97706;
            --fr-rose: #e11d48;
            --fr-teal: #0d9488;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .dark .drcode-fr-root {
            --fr-border: rgba(255, 255, 255, 0.12);
            --fr-border-subtle: rgba(255, 255, 255, 0.06);
            --fr-surface-muted: rgba(255, 255, 255, 0.04);
            --fr-input-bg: #111827;
            --fr-input-border: rgba(255, 255, 255, 0.18);
            --fr-text-main: #f9fafb;
            --fr-text-muted: #9ca3af;
            --fr-emerald: #34d399;
            --fr-amber: #fbbf24;
            --fr-rose: #fb7185;
            --fr-teal: #2dd4bf;
        }

        /* Filter Bar */
        .drcode-fr-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem 1.25rem;
        }

        .drcode-fr-dates {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 0.9rem;
            flex: 1 1 360px;
            max-width: 460px;
        }

        .drcode-fr-field {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .drcode-fr-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--fr-text-main);
        }

        .drcode-fr-input {
            width: 100%;
            min-height: 40px;
            border-radius: 0.5rem;
            border: 1px solid var(--fr-input-border);
            background-color: var(--fr-input-bg);
            color: var(--fr-text-main);
            padding: 0.45rem 0.75rem;
            font-size: 0.875rem;
            font-variant-numeric: tabular-nums;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .drcode-fr-input:focus {
            outline: none;
            border-color: var(--fr-teal);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.16);
        }

        .drcode-fr-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        /* 4 KPI Cards Grid */
        .drcode-fr-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
        }

        .drcode-fr-kpi-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .drcode-fr-kpi-title {
            font-size: 0.8125rem;
            font-weight: 700;
            color: var(--fr-text-muted);
        }

        .drcode-fr-kpi-value {
            margin-top: 0.65rem;
            font-size: 1.65rem;
            font-weight: 800;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }

        .drcode-fr-kpi-meta {
            margin-top: 0.45rem;
            font-size: 0.75rem;
            color: var(--fr-text-muted);
            line-height: 1.5;
        }

        .drcode-fr-emerald { color: var(--fr-emerald); }
        .drcode-fr-amber { color: var(--fr-amber); }
        .drcode-fr-rose { color: var(--fr-rose); }
        .drcode-fr-teal { color: var(--fr-teal); }

        /* Side-by-side Detail Tables Grid */
        .drcode-fr-tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr));
            gap: 1.25rem;
            align-items: start;
        }

        .drcode-fr-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .drcode-fr-table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            font-size: 0.875rem;
            color: var(--fr-text-main);
        }

        .drcode-fr-table thead th {
            padding: 12px 16px;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--fr-text-muted);
            background-color: var(--fr-surface-muted);
            border-bottom: 1px solid var(--fr-border);
            white-space: nowrap;
        }

        .drcode-fr-table tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--fr-border-subtle);
            vertical-align: middle;
        }

        .drcode-fr-table tbody tr:hover {
            background-color: var(--fr-surface-muted);
        }

        .drcode-fr-table tfoot td {
            padding: 13px 16px;
            border-top: 2px solid var(--fr-border);
            background-color: var(--fr-surface-muted);
            font-weight: 800;
        }

        .drcode-fr-num {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .drcode-fr-cell-strong {
            font-weight: 700;
        }

        .drcode-fr-empty {
            padding: 2rem 1rem;
            text-align: center;
            color: var(--fr-text-muted);
            font-size: 0.875rem;
        }
    </style>

    <div class="drcode-fr-root">
        {{-- 1. Top Filter Bar --}}
        <x-filament::section>
            <div class="drcode-fr-filter-bar">
                <div class="drcode-fr-dates">
                    <div class="drcode-fr-field">
                        <label for="startDate" class="drcode-fr-label">من تاريخ</label>
                        <input
                            id="startDate"
                            type="date"
                            wire:model.live="startDate"
                            class="drcode-fr-input"
                        />
                    </div>
                    <div class="drcode-fr-field">
                        <label for="endDate" class="drcode-fr-label">إلى تاريخ</label>
                        <input
                            id="endDate"
                            type="date"
                            wire:model.live="endDate"
                            class="drcode-fr-input"
                        />
                    </div>
                </div>

                <div class="drcode-fr-actions">
                    <x-filament::button color="gray" size="sm" wire:click="setPreset('today')">اليوم</x-filament::button>
                    <x-filament::button color="gray" size="sm" wire:click="setPreset('week')">هذا الأسبوع</x-filament::button>
                    <x-filament::button color="gray" size="sm" wire:click="setPreset('month')">هذا الشهر</x-filament::button>
                    <x-filament::button
                        tag="a"
                        href="{{ $printUrl }}"
                        target="_blank"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-printer"
                    >
                        طباعة التقرير PDF
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        {{-- 2. Four KPI Summary Cards --}}
        <div class="drcode-fr-kpi-grid">
            <x-filament::section>
                <div class="drcode-fr-kpi-head">
                    <span class="drcode-fr-kpi-title">إجمالي التحصيلات</span>
                    <x-filament::badge color="success">{{ $report['invoices_count'] }} فاتورة</x-filament::badge>
                </div>
                <div class="drcode-fr-kpi-value drcode-fr-emerald">
                    {{ number_format($report['gross_collections'], 2) }} ج.م
                </div>
                <div class="drcode-fr-kpi-meta">
                    إجمالي الخصومات الممنوحة: <strong class="drcode-fr-num">{{ number_format($report['total_discounts'], 2) }} ج.م</strong>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="drcode-fr-kpi-head">
                    <span class="drcode-fr-kpi-title">إجمالي المرتجعات</span>
                    <x-filament::badge color="warning">مرتجع</x-filament::badge>
                </div>
                <div class="drcode-fr-kpi-value drcode-fr-amber">
                    {{ number_format($report['total_refunds'], 2) }} ج.م
                </div>
                <div class="drcode-fr-kpi-meta">
                    صافي التحصيل: <strong class="drcode-fr-num">{{ number_format($report['net_collections'], 2) }} ج.م</strong>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="drcode-fr-kpi-head">
                    <span class="drcode-fr-kpi-title">إجمالي المصروفات</span>
                    <x-filament::badge color="danger">{{ $totalExpenseCount }} حركة</x-filament::badge>
                </div>
                <div class="drcode-fr-kpi-value drcode-fr-rose">
                    {{ number_format($report['total_expenses'], 2) }} ج.م
                </div>
                <div class="drcode-fr-kpi-meta">
                    خلال الفترة ({{ $this->startDate }} ← {{ $this->endDate }})
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="drcode-fr-kpi-head">
                    <span class="drcode-fr-kpi-title">صافي الربح التشغيلي</span>
                    <x-filament::badge :color="$isProfitPositive ? 'success' : 'danger'">
                        {{ $isProfitPositive ? 'فائض تشغيلي' : 'عجز تشغيلي' }}
                    </x-filament::badge>
                </div>
                <div class="drcode-fr-kpi-value {{ $isProfitPositive ? 'drcode-fr-emerald' : 'drcode-fr-rose' }}">
                    {{ number_format($report['net_operating_profit'], 2) }} ج.م
                </div>
                <div class="drcode-fr-kpi-meta">
                    صافي التحصيل − إجمالي المصروفات
                </div>
            </x-filament::section>
        </div>

        {{-- 3. Detail Tables Side-by-Side --}}
        <div class="drcode-fr-tables-grid">
            <x-filament::section heading="تفصيل التحصيلات والمرتجعات حسب طريقة الدفع">
                <div class="drcode-fr-table-wrap">
                    <table class="drcode-fr-table">
                        <thead>
                            <tr>
                                <th>طريقة الدفع</th>
                                <th>التحصيل</th>
                                <th>المرتجع</th>
                                <th>الصافي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['collections_by_method'] as $key => $row)
                                @php
                                    $refundTotal = $report['refunds_by_method'][$key]['total'] ?? 0;
                                    $net = round($row['total'] - $refundTotal, 2);
                                @endphp
                                <tr>
                                    <td class="drcode-fr-cell-strong">{{ $row['label'] }}</td>
                                    <td class="drcode-fr-num drcode-fr-emerald">{{ number_format($row['total'], 2) }} ج.م</td>
                                    <td class="drcode-fr-num drcode-fr-rose">{{ number_format($refundTotal, 2) }} ج.م</td>
                                    <td class="drcode-fr-num drcode-fr-cell-strong">{{ number_format($net, 2) }} ج.م</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="drcode-fr-empty">لا توجد حركات مالية مسجلة في هذه الفترة.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>الإجمالي</td>
                                <td class="drcode-fr-num drcode-fr-emerald">{{ number_format($report['gross_collections'], 2) }} ج.م</td>
                                <td class="drcode-fr-num drcode-fr-rose">{{ number_format($report['total_refunds'], 2) }} ج.م</td>
                                <td class="drcode-fr-num drcode-fr-teal">{{ number_format($report['net_collections'], 2) }} ج.م</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-filament::section>

            <x-filament::section heading="تفصيل المصروفات حسب التصنيف">
                <div class="drcode-fr-table-wrap">
                    <table class="drcode-fr-table">
                        <thead>
                            <tr>
                                <th>التصنيف</th>
                                <th>العدد</th>
                                <th>الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['expenses_by_category'] as $row)
                                <tr>
                                    <td class="drcode-fr-cell-strong">{{ $row['label'] }}</td>
                                    <td>
                                        <x-filament::badge color="gray">{{ $row['count'] }}</x-filament::badge>
                                    </td>
                                    <td class="drcode-fr-num drcode-fr-cell-strong drcode-fr-rose">{{ number_format($row['total'], 2) }} ج.م</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="drcode-fr-empty">لا توجد مصروفات مسجلة في هذه الفترة.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>الإجمالي</td>
                                <td>
                                    <x-filament::badge color="danger">{{ $totalExpenseCount }}</x-filament::badge>
                                </td>
                                <td class="drcode-fr-num drcode-fr-rose">{{ number_format($report['total_expenses'], 2) }} ج.م</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
