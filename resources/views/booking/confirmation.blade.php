@extends('layouts.clinic')

@section('title', 'تأكيد الحجز | ' . (app(\App\Services\Settings\ClinicSettingsService::class)->get()->clinic_name ?? 'عيادة د. كود'))

@section('content')
    <div class="mx-auto max-w-xl">
        <article class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-lg shadow-slate-900/5">
            {{-- Digital Pass Header --}}
            <div role="status" aria-live="polite" class="relative overflow-hidden bg-gradient-to-l from-teal-700 via-teal-600 to-emerald-600 px-5 py-7 text-center text-white sm:px-8 sm:py-9">
                <div class="pointer-events-none absolute -top-12 -left-12 h-36 w-36 rounded-full bg-white/10 blur-2xl"></div>
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-xs">
                    <svg class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </div>
                <h1 class="mt-4 text-xl font-black sm:text-2xl">تم استلام حجزك بنجاح!</h1>
                <p class="mt-1.5 text-xs text-teal-50 sm:text-sm">تذكرة الحجز الرقمية — وصلت بياناتك مباشرةً إلى استقبال العيادة.</p>
            </div>

            {{-- Queue & Code Ticket Stub --}}
            <div class="p-5 sm:p-8">
                <div class="grid grid-cols-2 gap-3 rounded-2xl border border-teal-100 bg-teal-50/70 p-4 text-center sm:p-5">
                    <div class="flex flex-col items-center justify-center">
                        <p class="text-xs font-bold text-teal-800">رقم الدور</p>
                        <p class="mt-1 text-4xl font-black tabular-nums leading-none text-teal-700 sm:text-5xl">#{{ $appointment->queue_number }}</p>
                    </div>
                    <div class="flex flex-col items-center justify-center border-r border-teal-200/80 pr-3">
                        <p class="text-xs font-bold text-teal-800">كود المريض</p>
                        <p class="mt-1.5 break-all font-mono text-sm font-black text-slate-900 sm:text-lg" dir="ltr">{{ $appointment->patient->code }}</p>
                        <span class="mt-1 rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-bold text-teal-700">احتفظ به للاستعلام</span>
                    </div>
                </div>

                {{-- Perforated Ticket Divider --}}
                <div class="my-6 border-t-2 border-dashed border-slate-200"></div>

                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="shrink-0 text-slate-500">اسم المريض</dt>
                        <dd class="text-left font-extrabold text-slate-900">{{ $appointment->patient->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="shrink-0 text-slate-500">رقم الهاتف</dt>
                        <dd class="font-bold tabular-nums text-slate-900" dir="ltr">{{ $appointment->patient->phone }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="shrink-0 text-slate-500">تاريخ الزيارة</dt>
                        <dd class="font-bold tabular-nums text-slate-900">{{ $appointment->appointment_date->format('Y-m-d') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="shrink-0 text-slate-500">الخدمة / نوع الكشف</dt>
                        <dd class="text-left font-extrabold text-slate-900">{{ $appointment->bookingLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="shrink-0 text-slate-500">التكلفة</dt>
                        <dd class="font-black tabular-nums text-teal-700">{{ number_format((float) $appointment->fee, 2) }} ج.م</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="shrink-0 text-slate-500">حالة الحجز</dt>
                        <dd>
                            <span class="inline-flex rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-800 ring-1 ring-teal-200/70">
                                {{ $appointment->status->getLabel() }}
                            </span>
                        </dd>
                    </div>
                    @if ($appointment->notes)
                        <div class="py-3">
                            <dt class="mb-1.5 text-slate-500">ملاحظات الحجز</dt>
                            <dd class="rounded-xl bg-slate-50 p-3.5 text-sm leading-relaxed text-slate-700">{{ $appointment->notes }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="no-print mt-7 space-y-3 border-t border-slate-100 pt-6">
                    <button
                        type="button"
                        onclick="window.print()"
                        class="inline-flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-2xl bg-teal-600 px-5 py-3 text-sm font-extrabold text-white shadow-sm shadow-teal-600/25 transition hover:bg-teal-700"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                        </svg>
                        <span>طباعة تذكرة الحجز</span>
                    </button>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <a
                            href="{{ route('appointments.track', ['query' => $appointment->patient->phone]) }}"
                            class="inline-flex min-h-[48px] items-center justify-center rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            متابعة الحجز
                        </a>
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex min-h-[48px] items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-100"
                        >
                            حجز موعد آخر
                        </a>
                    </div>

                    @if ($cancelUrl)
                        <form method="POST" action="{{ $cancelUrl }}" onsubmit="return confirm('هل أنت متأكد من رغبتك في إلغاء هذا الحجز؟');" class="pt-2 text-center">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 px-4 py-2 text-xs font-extrabold text-rose-700 transition hover:bg-rose-100"
                            >
                                إلغاء هذا الحجز
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    </div>
@endsection
