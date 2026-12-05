<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>تقرير إغلاق وردية الخزينة #{{ $shift->id }}</title>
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
            margin-bottom: 10px;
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

        .box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 12px;
        }

        .diff-zero {
            color: #059669;
            font-weight: bold;
        }

        .diff-negative {
            color: #dc2626;
            font-weight: bold;
        }

        .diff-positive {
            color: #0284c7;
            font-weight: bold;
        }

        .signatures {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            padding-top: 24px;
            font-size: 9.5pt;
            color: #475569;
        }
    </style>
</head>

<body>
    <table class="header">
        <tr>
            <td>
                <div class="title">تقرير إغلاق وتسليم وردية الخزينة (Z-Report)</div>
                <div style="color: #64748b; font-size: 9.5pt;">عيادة د. كود الطبية</div>
            </td>
            <td style="text-align: left; font-size: 9.5pt;">
                <div><strong>رقم الوردية:</strong> #{{ $shift->id }}</div>
                <div><strong>الحالة:</strong> {{ $shift->status?->getLabel() }}</div>
            </td>
        </tr>
    </table>

    <div class="box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td width="50%"><strong>مسؤول الوردية:</strong> {{ $shift->user?->name }}</td>
                <td width="50%"><strong>المراجع / المعتمد:</strong> {{ $shift->verifier?->name ?? 'لم يُعتمد بعد' }}</td>
            </tr>
            <tr>
                <td><strong>وقت الفتح:</strong> {{ $shift->opened_at?->format('Y/m/d - h:i A') }}</td>
                <td><strong>وقت الإغلاق:</strong> {{ $shift->closed_at?->format('Y/m/d - h:i A') ?? 'ما زالت مفتوحة' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">1. تفصيل التحصيلات حسب طريقة الدفع</div>
    <table class="grid">
        <thead>
            <tr>
                <th>طريقة الدفع</th>
                <th>عدد العمليات</th>
                <th>الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($paymentsByMethod as $method)
                <tr>
                    <td>{{ $method['label'] }}</td>
                    <td>{{ $method['count'] }}</td>
                    <td>{{ number_format($method['total'], 2) }} ج.م</td>
                </tr>
            @endforeach
            <tr style="background-color: #f0fdfa; font-weight: bold;">
                <td colspan="2">إجمالي كافة التحصيلات</td>
                <td>{{ number_format($totalPayments, 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">2. المصروفات المسجلة خلال الوردية</div>
    <table class="grid">
        <thead>
            <tr>
                <th>البند</th>
                <th>التصنيف</th>
                <th>طريقة الصرف</th>
                <th>القيمة</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shift->expenses as $expense)
                <tr>
                    <td>{{ $expense->title }}</td>
                    <td>{{ $expense->category?->getLabel() }}</td>
                    <td>{{ $expense->payment_method?->getLabel() }}</td>
                    <td>{{ number_format((float) $expense->amount, 2) }} ج.م</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #94a3b8;">لا توجد مصروفات مسجلة في هذه الوردية.</td>
                </tr>
            @endforelse
            <tr style="background-color: #fef2f2; font-weight: bold;">
                <td colspan="3">إجمالي المصروفات النقدية (تُخصم من الخزينة)</td>
                <td>{{ number_format($cashExpensesTotal, 2) }} ج.م</td>
            </tr>
            @if ($transferExpensesTotal > 0)
                <tr>
                    <td colspan="3">إجمالي مصروفات التحويل البنكي / الإلكتروني</td>
                    <td>{{ number_format($transferExpensesTotal, 2) }} ج.م</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="section-title">3. تسوية العهدة النقدية</div>
    <table class="grid">
        <tbody>
            <tr>
                <td width="60%">الرصيد الافتتاحي للوردية</td>
                <td>{{ number_format((float) $shift->opening_balance, 2) }} ج.م</td>
            </tr>
            <tr>
                <td>(+) إجمالي التحصيلات النقدية (كاش)</td>
                <td>{{ number_format($paymentsByMethod['cash']['total'] ?? 0, 2) }} ج.م</td>
            </tr>
            <tr>
                <td>(-) إجمالي المصروفات النقدية</td>
                <td>{{ number_format($cashExpensesTotal, 2) }} ج.م</td>
            </tr>
            <tr style="background-color: #f0fdfa; font-weight: bold;">
                <td>النقدية المتوقعة بالخزينة</td>
                <td>{{ number_format((float) $shift->expected_cash, 2) }} ج.م</td>
            </tr>
            <tr>
                <td>النقدية الفعلية عند الجرد</td>
                <td>{{ $shift->actual_cash !== null ? number_format((float) $shift->actual_cash, 2) . ' ج.م' : '—' }}</td>
            </tr>
            @php
                $diff = (float) ($shift->difference ?? 0);
                $diffClass = $diff == 0.0 ? 'diff-zero' : ($diff < 0 ? 'diff-negative' : 'diff-positive');
                $diffLabel = $diff == 0.0 ? 'مطابق تماماً' : ($diff < 0 ? 'عجز نقدي' : 'زيادة نقدية');
            @endphp
            <tr>
                <td>الفرق (الفعلي - المتوقع)</td>
                <td class="{{ $diffClass }}">
                    {{ $shift->difference !== null ? number_format($diff, 2) . ' ج.م (' . $diffLabel . ')' : '—' }}
                </td>
            </tr>
        </tbody>
    </table>

    @if ($shift->closing_notes)
        <div class="box">
            <strong>ملاحظات الإغلاق:</strong> {{ $shift->closing_notes }}
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td>توقيع مسؤول الوردية: ______________________</td>
            <td>توقيع المحاسب / المدير: ______________________</td>
        </tr>
    </table>
</body>

</html>
