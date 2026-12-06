@extends('layouts.clinic')

@section('title', 'متابعة الحجز | ' . (app(\App\Services\Settings\ClinicSettingsService::class)->get()->clinic_name ?? 'عيادة د. كود'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-8">
            <p class="text-xs font-extrabold text-teal-700">الاستعلام السريع عن المواعيد</p>
            <h1 class="mt-1 text-xl font-black text-slate-900 sm:text-2xl">متابعة حالة الحجز</h1>
            <p class="mt-1 text-sm leading-relaxed text-slate-500">أدخل رقم الهاتف أو كود المريض (مثل PAT-2026-0001) لعرض مواعيدك وحالتها فوراً.</p>

            <form method="GET" action="{{ route('appointments.track') }}" role="search" aria-label="البحث عن الحجوزات" class="mt-5 flex flex-col gap-3 sm:flex-row">
                <label for="track-query" class="sr-only">رقم الهاتف أو كود المريض</label>
                <input
                    id="track-query"
                    type="text"
                    name="query"
                    autocomplete="tel"
                    value="{{ $query }}"
                    placeholder="رقم الهاتف أو كود المريض..."
                    required
                    class="min-h-[48px] flex-1 rounded-2xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                >
                <button
                    type="submit"
                    class="inline-flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-2xl bg-teal-600 px-6 py-3 text-base font-extrabold text-white shadow-xs transition hover:bg-teal-700 sm:w-auto sm:text-sm"
                >
                    بحث عن الحجوزات
                </button>
            </form>
        </div>

        @if ($query !== '')
            @if ($patient)
                <div class="mt-5 rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:mt-6 sm:p-6">
                    <div class="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                        <div class="min-w-0">
                            <p class="truncate text-lg font-black text-slate-900">{{ $patient->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                كود المريض: <span class="font-mono font-bold text-slate-700" dir="ltr">{{ $patient->code }}</span>
                                • الهاتف: <span class="font-semibold tabular-nums" dir="ltr">{{ $patient->phone }}</span>
                            </p>
                        </div>
                        <a
                            href="{{ route('home') }}#booking"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-teal-50 px-4 py-2 text-xs font-extrabold text-teal-800 transition hover:bg-teal-100"
                        >
                            + حجز موعد جديد
                        </a>
                    </div>

                    @if ($appointments->isEmpty())
                        <p class="py-10 text-center text-sm text-slate-500">لا توجد حجوزات مسجلة لهذا الملف حتى الآن.</p>
                    @else
                        <div class="mt-4 space-y-3.5">
                            @foreach ($appointments as $item)
                                @php
                                    /** @var \App\Models\Appointment $appointment */
                                    $appointment = $item['appointment'];
                                    $badgeClasses = match ($appointment->status->getColor()) {
                                        'warning' => 'bg-amber-100 text-amber-800',
                                        'info' => 'bg-sky-100 text-sky-800',
                                        'success' => 'bg-emerald-100 text-emerald-800',
                                        'danger' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <article class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200/90 bg-slate-50/40 p-4 transition hover:border-teal-300 sm:flex-row sm:items-center">
                                    <div class="flex items-start gap-3.5">
                                        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-teal-600 text-white shadow-xs">
                                            <span class="text-[10px] font-bold text-teal-100">الدور</span>
                                            <span class="text-lg font-black tabular-nums leading-none">#{{ $appointment->queue_number }}</span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-extrabold tabular-nums text-slate-900">{{ $appointment->appointment_date->format('Y-m-d') }}</span>
                                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeClasses }}">
                                                    {{ $appointment->status->getLabel() }}
                                                </span>
                                            </div>
                                            <p class="mt-1 text-sm font-bold text-teal-800">
                                                {{ $appointment->bookingLabel() }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                <span class="font-bold tabular-nums text-slate-700">{{ number_format((float) $appointment->fee, 0) }} ج.م</span>
                                                • {{ $appointment->is_paid ? 'تم السداد' : 'السداد في العيادة' }}
                                            </p>
                                            @if ($appointment->notes)
                                                <p class="mt-1.5 rounded-lg bg-white px-2.5 py-1.5 text-xs text-slate-600 ring-1 ring-slate-200/70">{{ $appointment->notes }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($item['cancelUrl'])
                                        <form method="POST" action="{{ $item['cancelUrl'] }}" onsubmit="return confirm('هل أنت متأكد من إلغاء هذا الحجز؟');" class="shrink-0">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-white px-4 py-2 text-xs font-extrabold text-rose-600 transition hover:bg-rose-50 sm:w-auto"
                                            >
                                                إلغاء الحجز
                                            </button>
                                        </form>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-7 text-center sm:mt-6 sm:p-9">
                    <p class="text-base font-extrabold text-slate-800">لم نجد حجوزات مطابقة للبحث "{{ $query }}"</p>
                    <p class="mt-1.5 text-sm text-slate-500">تأكد من رقم الهاتف أو كود المريض، أو قم بعمل حجز جديد الآن.</p>
                    <a
                        href="{{ route('home') }}#booking"
                        class="mt-5 inline-flex min-h-[48px] w-full items-center justify-center rounded-2xl bg-teal-600 px-6 py-3 text-sm font-extrabold text-white transition hover:bg-teal-700 sm:w-auto"
                    >
                        حجز موعد جديد
                    </a>
                </div>
            @endif
        @endif
    </div>
@endsection
