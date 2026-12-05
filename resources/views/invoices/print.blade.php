<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>فاتورة رقم {{ $invoice->invoice_number }}</title>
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

        .header-table {
            width: 100%;
            border-bottom: 2px solid #0d9488;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .clinic-name {
            font-size: 15pt;
            font-weight: bold;
            color: #0f766e;
        }

        .doc-title {
            font-size: 11pt;
            color: #475569;
            font-weight: bold;
        }

        .meta-card {
            width: 100%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 6px;
            margin-bottom: 12px;
            padding: 6px 10px;
        }

        .meta-card table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-card td {
            padding: 3px 6px;
            font-size: 9pt;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .items-table th {
            background-color: #f1f5f9;
            border-bottom: 1.5px solid #94a3b8;
            padding: 6px 8px;
            font-size: 9pt;
            font-weight: bold;
            color: #334155;
            text-align: right;
        }

        .items-table td {
            padding: 6px 8px;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 9pt;
        }

        .summary-table {
            width: 60%;
            margin-right: auto;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .summary-table td {
            padding: 4px 8px;
            font-size: 9.5pt;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-total td {
            font-weight: bold;
            background-color: #f0fdfa;
            color: #0f766e;
            border-top: 1.5px solid #0d9488;
            border-bottom: 1.5px solid #0d9488;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 8.5pt;
            font-weight: bold;
            background-color: #e2e8f0;
            color: #0f172a;
        }

        .footer {
            margin-top: 14px;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            font-size: 8pt;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>

<body>
    @php
        $clinicSettings = $settings ?? app(\App\Services\Settings\ClinicSettingsService::class)->get();
        $logoFullPath = $clinicSettings->logo_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->path($clinicSettings->logo_path)
            : null;
        $hasLogo = $logoFullPath && file_exists($logoFullPath);
    @endphp
    <table class="header-table">
        <tr>
            @if ($hasLogo)
                <td style="width: 55px; vertical-align: middle;">
                    <img src="{{ $logoFullPath }}" alt="logo" style="max-height: 45px; max-width: 50px;">
                </td>
            @endif
            <td>
                <div class="clinic-name">{{ $clinicSettings->clinic_name }}</div>
                <div class="doc-title">فاتورة خدمات طبية / إيصال سداد</div>
                @if ($clinicSettings->phone || $clinicSettings->address)
                    <div style="font-size: 8pt; color: #64748b;">
                        {{ $clinicSettings->address }}
                        @if ($clinicSettings->address && $clinicSettings->phone) — @endif
                        @if ($clinicSettings->phone) هاتف: {{ $clinicSettings->phone }} @endif
                    </div>
                @endif
            </td>
            <td style="text-align: left; font-size: 9pt; color: #475569;">
                <div><strong>رقم الفاتورة:</strong> {{ $invoice->invoice_number }}</div>
                <div><strong>التاريخ:</strong> {{ $invoice->created_at?->format('Y/m/d - H:i') }}</div>
                <div><strong>الحالة:</strong> <span class="badge">{{ $invoice->status?->getLabel() }}</span></div>
            </td>
        </tr>
    </table>

    <div class="meta-card">
        <table>
            <tr>
                <td width="50%"><strong>اسم المريض:</strong> {{ $invoice->patient?->name }}</td>
                <td width="50%"><strong>كود المريض:</strong> {{ $invoice->patient?->code }}</td>
            </tr>
            <tr>
                <td><strong>الهاتف:</strong> {{ $invoice->patient?->phone }}</td>
                <td><strong>محرر الفاتورة:</strong> {{ $invoice->creator?->name ?? 'إدارة العيادة' }}</td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th width="46%">الخدمة / البيان</th>
                <th width="14%">الكمية</th>
                <th width="20%">سعر الوحدة</th>
                <th width="20%">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format((float) $item->unit_price, 2) }} ج.م</td>
                    <td><strong>{{ number_format((float) $item->total_price, 2) }} ج.م</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #94a3b8;">
                        لا توجد بنود تفصيلية مسجلة.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td>المجموع الفرعي:</td>
            <td style="text-align: left;">{{ number_format((float) $invoice->subtotal, 2) }} ج.م</td>
        </tr>
        @if ((float) $invoice->discount_amount > 0)
            <tr>
                <td>
                    الخصم
                    @if ($invoice->discount_reason)
                        ({{ $invoice->discount_reason }})
                    @endif
                    :
                </td>
                <td style="text-align: left; color: #dc2626;">-{{ number_format((float) $invoice->discount_amount, 2) }} ج.م</td>
            </tr>
        @endif
        <tr class="summary-total">
            <td>صافي الإجمالي:</td>
            <td style="text-align: left;">{{ number_format((float) $invoice->total_amount, 2) }} ج.م</td>
        </tr>
        <tr>
            <td>المدفوع حتى الآن:</td>
            <td style="text-align: left; color: #059669;"><strong>{{ number_format((float) $invoice->paid_amount, 2) }} ج.م</strong></td>
        </tr>
        <tr>
            <td>المتبقي:</td>
            <td style="text-align: left; color: {{ (float) $invoice->remaining_amount > 0 ? '#dc2626' : '#059669' }};">
                <strong>{{ number_format((float) $invoice->remaining_amount, 2) }} ج.م</strong>
            </td>
        </tr>
    </table>

    @if ($invoice->payments->isNotEmpty())
        <div style="font-weight: bold; font-size: 9.5pt; margin-bottom: 4px; color: #334155;">تفصيل الدفعات المسددة:</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>طريقة الدفع</th>
                    <th>رقم المرجع</th>
                    <th>المبلغ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->payments as $payment)
                    <tr>
                        <td>{{ $payment->paid_at?->format('Y/m/d H:i') }}</td>
                        <td>
                            {{ $payment->type?->getLabel() ?? 'تحصيل' }} — {{ $payment->payment_method?->getLabel() }}
                        </td>
                        <td>{{ $payment->reference_number ?? ($payment->reason ?? '—') }}</td>
                        <td style="color: {{ $payment->type === \App\Enums\PaymentType::Refund ? '#dc2626' : '#059669' }};">
                            {{ $payment->type === \App\Enums\PaymentType::Refund ? '-' : '' }}{{ number_format((float) $payment->amount, 2) }} ج.م
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        شكراً لثقتكم في {{ $clinicSettings->clinic_name }} — نتمنى لكم دوام الصحة والعافية
    </div>
</body>

</html>
