<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>التقرير المالي الدوري — {{ $settings->clinic_name }}</title>
    <style>
        @page {
            margin: 12mm;
        }

        body {
            font-family: 'cairo', 'tajawal', 'dejavusans', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.5;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #0d9488;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .title {
            font-size: 16pt;
            font-weight: bold;
            color: #0f766e;
        }

        .subtitle {
            font-size: 9.5pt;
            color: #475569;
        }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            margin-bottom: 12px;
        }

        .kpi-cell {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 6px;
            padding: 8px 10px;
            text-align: center;
            width: 25%;
        }

        .kpi-label {
            font-size: 8.5pt;
            color: #64748b;
        }

        .kpi-value {
            font-size: 12pt;
            font-weight: bold;
            margin-top: 3px;
        }

        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #cbd5e1;
        }

        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        table.grid th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 9.5pt;
            text-align: right;
        }

        table.grid td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            font-size: 9.5pt;
        }

        .highlight-row {
            background-color: #f0fdfa;
            font-weight: bold;
            color: #0f766e;
        }

        .footer {
            margin-top: 18px;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            font-size: 8.5pt;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>

<body>
    <table class="header">
        <tr>
            <td>
                <div class="title">{{ $settings->clinic_name }}</div>
                <div class="subtitle">التقرير المالي الدوري (الإيرادات والمصروفات وصافي الربح)</div>
            </td>
            <td style="text-align: left; font-size: 9pt; color: #475569;">
                <div><strong>الفترة:</strong> من {{ $report['start_date'] }} إلى {{ $report['end_date'] }}</div>
                <div><strong>تاريخ الطباعة:</strong> {{ now()->format('Y/m/d h:i A') }}</div>
                <div><strong>أُعد بواسطة:</strong> {{ $generatedBy }}</div>
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">إجمالي التحصيلات</div>
                <div class="kpi-value" style="color: #059669;">{{ number_format($report['gross_collections'], 2) }} ج.م</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">إجمالي المرتجعات</div>
                <div class="kpi-value" style="color: #d97706;">{{ number_format($report['total_refunds'], 2) }} ج.م</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">إجمالي المصروفات</div>
                <div class="kpi-value" style="color: #dc2626;">{{ number_format($report['total_expenses'], 2) }} ج.م</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">صافي الربح التشغيلي</div>
                <div class="kpi-value" style="color: {{ $report['net_operating_profit'] >= 0 ? '#0f766e' : '#dc2626' }};">
                    {{ number_format($report['net_operating_profit'], 2) }} ج.م
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">1. ملخص الفواتير والخصومات</div>
    <table class="grid">
        <tbody>
            <tr>
                <td width="60%">عدد الفواتير الصادرة (غير الملغاة)</td>
                <td><strong>{{ $report['invoices_count'] }}</strong> فاتورة</td>
            </tr>
            <tr>
                <td>إجمالي قيمة الخدمات قبل الخصم</td>
                <td>{{ number_format($report['gross_invoiced'], 2) }} ج.م</td>
            </tr>
            <tr>
                <td>إجمالي الخصومات الممنوحة</td>
                <td style="color: #dc2626;">-{{ number_format($report['total_discounts'], 2) }} ج.م</td>
            </tr>
            <tr class="highlight-row">
                <td>صافي قيمة الفواتير الصادرة</td>
                <td>{{ number_format($report['net_invoiced'], 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">2. تفصيل التحصيلات والمرتجعات حسب طريقة الدفع</div>
    <table class="grid">
        <thead>
            <tr>
                <th>طريقة الدفع</th>
                <th>عدد الدفعات</th>
                <th>إجمالي التحصيل</th>
                <th>المرتجعات</th>
                <th>الصافي</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['collections_by_method'] as $key => $row)
                @php
                    $refundTotal = $report['refunds_by_method'][$key]['total'] ?? 0;
                    $netRow = round($row['total'] - $refundTotal, 2);
                @endphp
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td>{{ $row['count'] }}</td>
                    <td>{{ number_format($row['total'], 2) }} ج.م</td>
                    <td style="color: #dc2626;">{{ number_format($refundTotal, 2) }} ج.م</td>
                    <td><strong>{{ number_format($netRow, 2) }} ج.م</strong></td>
                </tr>
            @endforeach
            <tr class="highlight-row">
                <td colspan="2">الإجمالي</td>
                <td>{{ number_format($report['gross_collections'], 2) }} ج.م</td>
                <td>{{ number_format($report['total_refunds'], 2) }} ج.م</td>
                <td>{{ number_format($report['net_collections'], 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">3. تفصيل المصروفات حسب التصنيف</div>
    <table class="grid">
        <thead>
            <tr>
                <th>تصنيف المصروف</th>
                <th>عدد العمليات</th>
                <th>الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['expenses_by_category'] as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td>{{ $row['count'] }}</td>
                    <td>{{ number_format($row['total'], 2) }} ج.م</td>
                </tr>
            @endforeach
            <tr style="background-color: #fef2f2; font-weight: bold; color: #dc2626;">
                <td colspan="2">إجمالي المصروفات</td>
                <td>{{ number_format($report['total_expenses'], 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        {{ $settings->clinic_name }}
        @if ($settings->address)
            | {{ $settings->address }}
        @endif
        @if ($settings->phone)
            | هاتف: {{ $settings->phone }}
        @endif
    </div>
</body>

</html>
