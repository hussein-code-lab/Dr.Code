@props(['patient' => null])

@php
    $consultations = $patient
        ? $patient->consultations()
            ->with(['appointment.service', 'prescription.items'])
            ->latest('created_at')
            ->get()
        : collect();
@endphp

<style>
    .drcode-tl-root {
        --tl-border: #e5e7eb;
        --tl-surface: #f9fafb;
        --tl-card: #ffffff;
        --tl-text: #111827;
        --tl-muted: #6b7280;
        --tl-teal: #0d9488;
        --tl-teal-soft: #f0fdfa;
        --tl-teal-border: #99f6e4;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .dark .drcode-tl-root {
        --tl-border: rgba(255, 255, 255, 0.12);
        --tl-surface: rgba(255, 255, 255, 0.04);
        --tl-card: rgba(17, 24, 39, 0.7);
        --tl-text: #f9fafb;
        --tl-muted: #9ca3af;
        --tl-teal: #2dd4bf;
        --tl-teal-soft: rgba(20, 184, 166, 0.12);
        --tl-teal-border: rgba(45, 212, 191, 0.3);
    }

    .drcode-tl-card {
        border: 1px solid var(--tl-border);
        border-right: 4px solid var(--tl-teal);
        border-radius: 0.75rem;
        background: var(--tl-card);
        padding: 1rem 1.15rem;
    }

    .drcode-tl-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid var(--tl-border);
    }

    .drcode-tl-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .drcode-tl-date {
        font-size: 0.9rem;
        font-weight: 800;
        color: var(--tl-text);
        font-variant-numeric: tabular-nums;
    }

    .drcode-tl-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 9999px;
        background: var(--tl-teal-soft);
        border: 1px solid var(--tl-teal-border);
        color: var(--tl-teal);
        padding: 0.15rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .drcode-tl-print-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        border-radius: 0.5rem;
        background: var(--tl-teal);
        color: #ffffff;
        padding: 0.4rem 0.85rem;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        transition: opacity 0.15s ease;
    }

    .drcode-tl-print-link:hover {
        opacity: 0.9;
    }

    .drcode-tl-grid {
        margin-top: 0.85rem;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 0.75rem;
    }

    .drcode-tl-box {
        border-radius: 0.5rem;
        background: var(--tl-surface);
        padding: 0.65rem 0.85rem;
    }

    .drcode-tl-box-label {
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--tl-muted);
        margin-bottom: 0.25rem;
    }

    .drcode-tl-box-value {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--tl-text);
        line-height: 1.55;
    }

    .drcode-tl-rx {
        margin-top: 0.9rem;
        border-top: 1px dashed var(--tl-border);
        padding-top: 0.75rem;
    }

    .drcode-tl-rx-title {
        font-size: 0.8rem;
        font-weight: 800;
        color: var(--tl-teal);
        margin-bottom: 0.5rem;
    }

    .drcode-tl-rx-list {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .drcode-tl-rx-item {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.5rem;
        border-radius: 0.5rem;
        background: var(--tl-surface);
        padding: 0.5rem 0.75rem;
        font-size: 0.82rem;
    }

    .drcode-tl-med-name {
        font-weight: 800;
        color: var(--tl-text);
        direction: ltr;
    }

    .drcode-tl-med-details {
        color: var(--tl-muted);
    }

    .drcode-tl-empty {
        text-align: center;
        padding: 2rem 1rem;
        color: var(--tl-muted);
        font-size: 0.9rem;
    }
</style>

<div dir="rtl" class="drcode-tl-root">
    @forelse ($consultations as $consultation)
        @php
            $visitDate = $consultation->appointment?->appointment_date?->format('Y-m-d')
                ?? $consultation->created_at?->format('Y-m-d')
                ?? '—';
            $visitLabel = $consultation->appointment?->bookingLabel() ?? 'زيارة كشف';
            $prescription = $consultation->prescription;
        @endphp

        <article class="drcode-tl-card">
            <div class="drcode-tl-header">
                <div class="drcode-tl-meta">
                    <span class="drcode-tl-date">{{ $visitDate }}</span>
                    <span class="drcode-tl-pill">{{ $visitLabel }}</span>
                    @if ($consultation->appointment?->queue_number)
                        <span class="drcode-tl-pill">دور #{{ $consultation->appointment->queue_number }}</span>
                    @endif
                </div>

                @if ($prescription)
                    <a
                        href="{{ route('prescriptions.print', ['prescription' => $prescription]) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="drcode-tl-print-link"
                    >
                        <span>طباعة الروشتة PDF</span>
                    </a>
                @endif
            </div>

            <div class="drcode-tl-grid">
                <div class="drcode-tl-box">
                    <div class="drcode-tl-box-label">الشكوى الرئيسية</div>
                    <div class="drcode-tl-box-value">{{ filled($consultation->chief_complaint) ? $consultation->chief_complaint : '—' }}</div>
                </div>

                <div class="drcode-tl-box">
                    <div class="drcode-tl-box-label">التشخيص الطبي</div>
                    <div class="drcode-tl-box-value">{{ filled($consultation->diagnosis) ? $consultation->diagnosis : '—' }}</div>
                </div>

                @if (filled($consultation->internal_notes))
                    <div class="drcode-tl-box">
                        <div class="drcode-tl-box-label">ملاحظات الطبيب</div>
                        <div class="drcode-tl-box-value">{{ $consultation->internal_notes }}</div>
                    </div>
                @endif
            </div>

            @if ($prescription && $prescription->items->isNotEmpty())
                <div class="drcode-tl-rx">
                    <div class="drcode-tl-rx-title">الأدوية الموصوفة في الروشتة ({{ $prescription->items->count() }})</div>
                    <div class="drcode-tl-rx-list">
                        @foreach ($prescription->items as $item)
                            <div class="drcode-tl-rx-item">
                                <span class="drcode-tl-med-name">{{ $item->medicine_name }}</span>
                                <span class="drcode-tl-med-details">
                                    {{ collect([$item->dosage, $item->frequency, $item->duration, $item->instructions])->filter()->implode(' — ') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </article>
    @empty
        <div class="drcode-tl-empty">
            لا توجد كشوفات طبية مسجلة لهذا المريض حتى الآن.
        </div>
    @endforelse
</div>
