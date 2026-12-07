<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>التقرير الطبي الشامل — {{ $patient->name }} ({{ $patient->code }})</title>
    <style>
        @page {
            header: page-header;
            footer: page-footer;
            margin-top: 34mm;
            margin-bottom: 20mm;
            margin-left: 12mm;
            margin-right: 12mm;
        }

        body {
            font-family: 'cairo', 'tajawal', 'dejavusans', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 9.5pt;
            color: #1e293b;
            line-height: 1.55;
        }

        /* Header */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0d9488;
            padding-bottom: 7px;
        }

        .clinic-name {
            font-size: 14pt;
            font-weight: bold;
            color: #0f766e;
        }

        .doctor-meta {
            font-size: 9pt;
            color: #475569;
        }

        .report-badge {
            background-color: #f0fdfa;
            border: 1px solid #5eead4;
            color: #0f766e;
            padding: 4px 10px;
            font-size: 9pt;
            font-weight: bold;
            border-radius: 4px;
            text-align: center;
        }

        /* Section Titles */
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #0f766e;
            background-color: #f0fdfa;
            border-right: 4px solid #0d9488;
            padding: 5px 10px;
            margin-top: 14px;
            margin-bottom: 8px;
        }

        /* Info Table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
        }

        .info-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 9pt;
            vertical-align: top;
        }

        .info-label {
            background-color: #f8fafc;
            color: #475569;
            font-weight: bold;
            width: 16%;
        }

        .info-value {
            color: #0f172a;
            font-weight: bold;
            width: 34%;
        }

        /* Clinical Alert Box */
        .alert-box {
            border: 1.5px solid #e11d48;
            background-color: #fff1f2;
            border-radius: 6px;
            padding: 9px 12px;
            margin-bottom: 12px;
        }

        .alert-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #be123c;
            margin-bottom: 5px;
        }

        .alert-row {
            margin-top: 4px;
            font-size: 9pt;
            color: #881337;
        }

        .badge-danger {
            display: inline-block;
            background-color: #e11d48;
            color: #ffffff;
            padding: 1px 7px;
            border-radius: 3px;
            font-size: 8.5pt;
            font-weight: bold;
        }

        .badge-warning {
            display: inline-block;
            background-color: #d97706;
            color: #ffffff;
            padding: 1px 7px;
            border-radius: 3px;
            font-size: 8.5pt;
            font-weight: bold;
        }

        .badge-normal {
            display: inline-block;
            background-color: #059669;
            color: #ffffff;
            padding: 1px 7px;
            border-radius: 3px;
            font-size: 8pt;
            font-weight: bold;
        }

        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .data-table th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 7px;
            font-size: 8.5pt;
            font-weight: bold;
            color: #334155;
            text-align: right;
        }

        .data-table td {
            border: 1px solid #e2e8f0;
            padding: 6px 7px;
            font-size: 8.5pt;
            vertical-align: top;
        }

        .row-abnormal td {
            background-color: #fff1f2;
        }

        /* Consultation Cards */
        .visit-card {
            border: 1px solid #cbd5e1;
            border-right: 4px solid #0d9488;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .visit-header {
            width: 100%;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }

        .visit-date {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f766e;
        }

        .visit-type {
            font-size: 8.5pt;
            color: #475569;
            text-align: left;
        }

        .visit-field {
            margin-bottom: 4px;
            font-size: 9pt;
        }

        .visit-field-label {
            font-weight: bold;
            color: #334155;
        }

        .med-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .med-table th {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 8pt;
            color: #334155;
            text-align: right;
        }

        .med-table td {
            border: 1px solid #e2e8f0;
            padding: 4px 6px;
            font-size: 8.2pt;
        }

        .empty-note {
            color: #64748b;
            font-size: 8.8pt;
            padding: 6px 4px;
        }

        /* Footer */
        .footer-table {
            width: 100%;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 8pt;
            color: #64748b;
        }
    </style>
</head>

<body>
    @php
        $logoFullPath = $settings->logo_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->path($settings->logo_path)
            : null;
        $hasLogo = $logoFullPath && file_exists($logoFullPath);
    @endphp

    <htmlpageheader name="page-header">
        <table class="header-table">
            <tr>
                @if ($hasLogo)
                    <td style="width: 12%; vertical-align: middle;">
                        <img src="{{ $logoFullPath }}" alt="Logo" style="height: 46px; width: auto;" />
                    </td>
                @endif
                <td style="vertical-align: middle;">
                    <div class="clinic-name">{{ $settings->clinic_name }}</div>
                    <div class="doctor-meta">
                        {{ $settings->doctor_name }} — {{ $settings->doctor_specialty }}
                    </div>
                    <div class="doctor-meta">
                        @if ($settings->address){{ $settings->address }}@endif
                        @if ($settings->phone) | هاتف: {{ $settings->phone }}@endif
                    </div>
                </td>
                <td style="width: 30%; vertical-align: middle; text-align: left;">
                    <div class="report-badge">التقرير الطبي الشامل للمريض</div>
                    <div style="font-size: 8pt; color: #64748b; margin-top: 4px; text-align: left;">
                        تاريخ الإصدار: {{ $generatedAt->format('Y-m-d h:i A') }}
                    </div>
                </td>
            </tr>
        </table>
    </htmlpageheader>

    <htmlpagefooter name="page-footer">
        <table class="footer-table">
            <tr>
                <td style="text-align: right;">وثيقة طبية سرية صادرة من {{ $settings->clinic_name }} — بواسطة: {{ $generatedBy }}</td>
                <td style="text-align: left;">صفحة {PAGENO} من {nbpg}</td>
            </tr>
        </table>
    </htmlpagefooter>

    {{-- 1. Basic Patient Details --}}
    <div class="section-title">1. البيانات الأساسية للمريض</div>
    <table class="info-table">
        <tr>
            <td class="info-label">اسم المريض</td>
            <td class="info-value">{{ $patient->name }}</td>
            <td class="info-label">كود المريض</td>
            <td class="info-value" dir="ltr" style="text-align: right;">{{ $patient->code }}</td>
        </tr>
        <tr>
            <td class="info-label">العمر / الميلاد</td>
            <td class="info-value">
                {{ $patient->ageLabel() ?? '—' }}
                @if ($patient->birth_date)
                    ({{ $patient->birth_date->format('Y-m-d') }})
                @endif
            </td>
            <td class="info-label">النوع</td>
            <td class="info-value">{{ $patient->gender?->getLabel() ?? '—' }}</td>
        </tr>
        <tr>
            <td class="info-label">رقم الهاتف</td>
            <td class="info-value" dir="ltr" style="text-align: right;">{{ $patient->phone }}</td>
            <td class="info-label">الرقم القومي</td>
            <td class="info-value" dir="ltr" style="text-align: right;">{{ $patient->national_id ?: '—' }}</td>
        </tr>
        <tr>
            <td class="info-label">فصيلة الدم</td>
            <td class="info-value">{{ $patient->resolvedBloodType() ?? 'غير محددة' }}</td>
            <td class="info-label">تاريخ فتح الملف</td>
            <td class="info-value">{{ $patient->created_at?->format('Y-m-d') ?? '—' }}</td>
        </tr>
    </table>

    {{-- 2. Critical Clinical Alerts Box --}}
    @if ($patient->hasClinicalAlerts())
        <div class="alert-box">
            <div class="alert-title">⚠ تنبيهات طبية حرجة وتاريخ مرضي</div>

            @if (! empty($patient->drug_allergies))
                <div class="alert-row">
                    <strong>حساسية الأدوية:</strong>
                    @foreach ($patient->drug_allergies as $allergy)
                        <span class="badge-danger">{{ $allergy }}</span>
                    @endforeach
                </div>
            @endif

            @if (! empty($patient->chronic_diseases))
                <div class="alert-row">
                    <strong>الأمراض المزمنة:</strong>
                    @foreach ($patient->chronic_diseases as $disease)
                        <span class="badge-warning">{{ $disease }}</span>
                    @endforeach
                </div>
            @endif

            @if ($patient->is_pregnant_or_lactating)
                <div class="alert-row">
                    <strong>تنبيه حمل / رضاعة:</strong> المريضة في فترة حمل أو رضاعة — يُرجى مراعاة أمان الأدوية الموصوفة.
                </div>
            @endif

            @if (filled($patient->clinical_alert_notes))
                <div class="alert-row">
                    <strong>تحذير طبي عاجل:</strong> {{ $patient->clinical_alert_notes }}
                </div>
            @endif
        </div>
    @endif

    {{-- 3. Latest Patient Vitals --}}
    <div class="section-title">2. أحدث قراءات العلامات الحيوية (Patient Vitals)</div>
    @if ($patient->vitals->isNotEmpty())
        <table class="data-table">
            <thead>
                <tr>
                    <th>تاريخ القياس</th>
                    <th>ضغط الدم</th>
                    <th>النبض (bpm)</th>
                    <th>الحرارة (°C)</th>
                    <th>الوزن (كجم)</th>
                    <th>السكر (mg/dL)</th>
                    <th>الأكسجين SpO2</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($patient->vitals as $vital)
                    <tr>
                        <td>{{ $vital->recorded_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                        <td><strong>{{ $vital->formattedBloodPressure() }}</strong></td>
                        <td>{{ $vital->heart_rate ?? '—' }}</td>
                        <td>{{ $vital->temperature ?? '—' }}</td>
                        <td>{{ $vital->weight_kg ?? '—' }}</td>
                        <td>{{ $vital->blood_sugar ?? '—' }}</td>
                        <td>{{ $vital->oxygen_saturation !== null ? $vital->oxygen_saturation.'%' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty-note">لا توجد قراءات علامات حيوية مسجلة لهذا المريض.</div>
    @endif

    {{-- 4. Labs & Radiology Summary --}}
    <div class="section-title">3. ملخص التحاليل والأشعة والمرفقات الطبية</div>
    @if ($patient->medicalAttachments->isNotEmpty())
        <table class="data-table">
            <thead>
                <tr>
                    <th>تاريخ الفحص</th>
                    <th>النوع</th>
                    <th>العنوان / المعمل</th>
                    <th>ملخص النتيجة</th>
                    <th>التقييم</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($patient->medicalAttachments as $attachment)
                    <tr class="{{ $attachment->is_abnormal ? 'row-abnormal' : '' }}">
                        <td>{{ $attachment->test_date?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $attachment->type?->getLabel() ?? '—' }}</td>
                        <td>
                            <strong>{{ $attachment->title }}</strong>
                            @if ($attachment->lab_or_center_name)
                                <div style="font-size: 7.8pt; color: #64748b;">{{ $attachment->lab_or_center_name }}</div>
                            @endif
                        </td>
                        <td>{{ $attachment->result_summary ?: '—' }}</td>
                        <td>
                            @if ($attachment->is_abnormal)
                                <span class="badge-danger">نتيجة غير طبيعية</span>
                            @else
                                <span class="badge-normal">طبيعي</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty-note">لا توجد تحاليل أو أشعة مرفقة لهذا المريض.</div>
    @endif

    {{-- 5. Full Chronological Consultations & Prescriptions Timeline --}}
    <div class="section-title">4. التسلسل الزمني للكشوفات والتشخيصات والأدوية الموصوفة</div>
    @forelse ($patient->consultations as $consultation)
        @php
            $visitDate = $consultation->appointment?->appointment_date?->format('Y-m-d')
                ?? $consultation->created_at?->format('Y-m-d')
                ?? '—';
            $visitLabel = $consultation->appointment?->bookingLabel() ?? 'كشف طبي';
            $prescription = $consultation->prescription;
        @endphp

        <div class="visit-card">
            <table class="visit-header">
                <tr>
                    <td class="visit-date">تاريخ الزيارة: {{ $visitDate }}</td>
                    <td class="visit-type">{{ $visitLabel }}</td>
                </tr>
            </table>

            <div class="visit-field">
                <span class="visit-field-label">الشكوى الرئيسية:</span>
                {{ filled($consultation->chief_complaint) ? $consultation->chief_complaint : '—' }}
            </div>

            <div class="visit-field">
                <span class="visit-field-label">التشخيص:</span>
                <strong>{{ filled($consultation->diagnosis) ? $consultation->diagnosis : '—' }}</strong>
            </div>

            @if (filled($consultation->internal_notes))
                <div class="visit-field">
                    <span class="visit-field-label">ملاحظات الطبيب:</span>
                    {{ $consultation->internal_notes }}
                </div>
            @endif

            @if ($prescription && $prescription->items->isNotEmpty())
                <table class="med-table">
                    <thead>
                        <tr>
                            <th>الدواء</th>
                            <th>الجرعة</th>
                            <th>التكرار</th>
                            <th>المدة</th>
                            <th>التعليمات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($prescription->items as $item)
                            <tr>
                                <td dir="ltr" style="text-align: right; font-weight: bold;">{{ $item->medicine_name }}</td>
                                <td>{{ $item->dosage ?: '—' }}</td>
                                <td>{{ $item->frequency ?: '—' }}</td>
                                <td>{{ $item->duration ?: '—' }}</td>
                                <td>{{ $item->instructions ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if (filled($prescription->general_advice))
                    <div class="visit-field" style="margin-top: 5px; color: #0f766e;">
                        <span class="visit-field-label">إرشادات عامة:</span>
                        {{ $prescription->general_advice }}
                    </div>
                @endif
            @endif
        </div>
    @empty
        <div class="empty-note">لا توجد كشوفات طبية مسجلة لهذا المريض حتى الآن.</div>
    @endforelse
</body>

</html>
