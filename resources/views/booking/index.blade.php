@extends('layouts.clinic')

@section('title', ($clinicSettings->clinic_name ?? 'عيادة د. كود') . ' | ' . ($clinicSettings->doctor_name ?? 'احجز موعدك أونلاين'))

@php
    $hasServices = $services->isNotEmpty();
    $oldServiceId = old('service_id');
    $defaultService = $hasServices
        ? ($oldServiceId ? $services->firstWhere('id', (int) $oldServiceId) : $consultationServices->first() ?? $services->first())
        : null;

    $defaultTypeValue = old('type', $defaultService?->inferredAppointmentType()->value ?? \App\Enums\AppointmentType::Examination->value);
    $defaultTypeEnum = \App\Enums\AppointmentType::tryFrom($defaultTypeValue) ?? \App\Enums\AppointmentType::Examination;

    $initialSummaryName = $defaultService?->name ?? $defaultTypeEnum->getLabel();
    $initialSummaryPrice = $defaultService !== null
        ? (float) $defaultService->default_price
        : $defaultTypeEnum->defaultFee();
    $initialSummaryCategory = $defaultService?->category?->getLabel() ?? 'زيارة طبية';
@endphp

@section('content')
    {{-- 1. Hero Section — Mobile-First Doctor Personal Brand Identity --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-gradient-to-bl from-slate-900 via-teal-950 to-slate-900 text-white shadow-xl shadow-slate-900/15">
        <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-teal-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-16 h-72 w-72 rounded-full bg-emerald-400/15 blur-3xl"></div>

        <div class="relative grid items-center gap-7 px-4 py-7 sm:px-8 sm:py-11 lg:grid-cols-12 lg:gap-12 lg:px-14 lg:py-16">
            {{-- Doctor Identity & Primary CTAs --}}
            <div class="order-2 space-y-5 lg:order-1 lg:col-span-7 lg:space-y-6">
                <div class="inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-full border border-teal-400/30 bg-teal-500/15 px-3.5 py-1.5 text-xs font-bold text-teal-200 backdrop-blur-xs">
                    <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-400"></span>
                    <span>{{ $clinicSettings->clinic_name }}</span>
                    <span class="text-teal-400/60" aria-hidden="true">•</span>
                    <span>{{ $clinicSettings->doctor_specialty }}</span>
                </div>

                <div>
                    <h1 class="text-2xl font-black leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                        {{ $clinicSettings->doctor_name }}
                    </h1>
                    @if ($clinicSettings->doctor_qualifications)
                        <p class="mt-2 text-xs font-semibold leading-relaxed text-teal-300 sm:text-base">
                            {{ $clinicSettings->doctor_qualifications }}
                        </p>
                    @endif
                </div>

                <p class="max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                    {{ $clinicSettings->doctor_bio ?: 'رعاية طبية شاملة مبنية على أحدث البروتوكولات العلمية، مع تشخيص دقيق ومتابعة مستمرة لكل مريض داخل ملف طبي إلكتروني آمن ومنظم.' }}
                </p>

                <div class="flex flex-col gap-2.5 pt-1 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                    <a href="#booking" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-2xl bg-teal-500 px-6 py-3 text-sm font-extrabold text-slate-950 shadow-lg shadow-teal-500/30 transition hover:bg-teal-400 sm:w-auto sm:px-7">
                        <span>احجز موعدك الآن</span>
                        <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>

                    <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-3">
                        <a href="{{ route('appointments.track') }}" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-xs font-bold text-white backdrop-blur-xs transition hover:bg-white/20 sm:px-6 sm:text-sm">
                            <span>متابعة حجز سابق</span>
                        </a>

                        @if ($clinicSettings->phone)
                            <a href="tel:{{ $clinicSettings->phone }}" class="inline-flex min-h-[48px] items-center justify-center gap-1.5 rounded-2xl border border-teal-400/30 bg-teal-950/60 px-3.5 py-3 text-xs font-bold text-teal-200 transition hover:border-teal-300 hover:text-white sm:px-5 sm:text-sm" dir="ltr">
                                <span class="truncate">{{ $clinicSettings->phone }}</span>
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                </svg>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Live Clinic Metrics Strip --}}
                <div class="grid grid-cols-2 gap-2.5 pt-2 sm:grid-cols-3 sm:gap-3">
                    <div class="col-span-2 rounded-2xl border border-white/10 bg-white/5 px-3.5 py-3 backdrop-blur-xs sm:col-span-1 sm:px-4 sm:py-3.5">
                        <p class="text-[11px] font-medium text-slate-400 sm:text-xs">مواعيد العمل</p>
                        <p class="mt-1 text-xs font-extrabold leading-snug text-white sm:text-sm">{{ $workingHoursLabel }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3.5 py-3 backdrop-blur-xs sm:px-4 sm:py-3.5">
                        <p class="text-[11px] font-medium text-slate-400 sm:text-xs">قيمة الكشف الجديد</p>
                        <p class="mt-1 text-base font-extrabold tabular-nums text-teal-300">
                            {{ number_format(\App\Enums\AppointmentType::Examination->defaultFee(), 0) }} ج.م
                        </p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3.5 py-3 backdrop-blur-xs sm:px-4 sm:py-3.5">
                        <p class="text-[11px] font-medium text-slate-400 sm:text-xs">حجوزات اليوم</p>
                        <p class="mt-1 text-base font-extrabold tabular-nums text-emerald-300">
                            {{ $todayBookedCount }}
                            @if (! empty($todayCapacity['max_bookings']))
                                <span class="text-xs font-semibold text-slate-400">/ {{ $todayCapacity['max_bookings'] }}</span>
                            @else
                                <span class="text-xs font-semibold text-slate-400">حجز</span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Doctor Portrait Card --}}
            <div class="order-1 lg:order-2 lg:col-span-5">
                <div class="relative mx-auto max-w-[260px] sm:max-w-xs lg:max-w-md">
                    <div class="overflow-hidden rounded-3xl border-2 border-teal-400/30 bg-slate-800 shadow-2xl shadow-black/40">
                        <img
                            src="{{ $clinicSettings->doctorPhotoUrl() }}"
                            alt="{{ $clinicSettings->doctor_name }}"
                            class="aspect-[4/4.3] w-full object-cover object-top sm:aspect-[3/4]"
                        >
                    </div>

                    @if ($clinicSettings->years_of_experience)
                        <div class="absolute -top-2.5 -right-2.5 rounded-2xl border border-teal-300/40 bg-teal-600 px-3.5 py-2 text-center shadow-lg shadow-teal-950/50 sm:-top-3 sm:-right-3 sm:px-4 sm:py-2.5">
                            <p class="text-lg font-black leading-none tabular-nums text-white sm:text-xl">+{{ $clinicSettings->years_of_experience }}</p>
                            <p class="mt-0.5 text-[10px] font-bold text-teal-100 sm:text-[11px]">عاماً من الخبرة</p>
                        </div>
                    @endif

                    <div class="absolute inset-x-3 bottom-3 rounded-2xl border border-white/15 bg-slate-950/85 p-3 backdrop-blur-md sm:inset-x-4 sm:bottom-4 sm:p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold text-white sm:text-sm">{{ $clinicSettings->doctor_name }}</p>
                                <p class="truncate text-[11px] text-teal-300 sm:text-xs">{{ $clinicSettings->doctor_specialty }}</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-500/20 px-2.5 py-1 text-[10px] font-bold text-emerald-300 ring-1 ring-emerald-400/30 sm:px-3 sm:text-[11px]">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                متاح الآن
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. About the Doctor & Care Standards --}}
    <section id="about" class="mt-10 scroll-mt-24 sm:mt-14">
        <div class="mb-5 sm:mb-8">
            <p class="text-xs font-extrabold tracking-wide text-teal-700">لماذا يثق بنا مرضانا؟</p>
            <h2 class="mt-1 text-xl font-black text-slate-900 sm:text-3xl">رعاية طبية احترافية وتجربة مريحة منذ لحظة الحجز</h2>
        </div>

        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-teal-300 sm:p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                </span>
                <h3 class="mt-3.5 text-base font-extrabold text-slate-900">ملف طبي إلكتروني آمن</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">حفظ كامل لتاريخك المرضي، الحساسية الدوائية، والتحاليل والأشعة بخصوصية تامة للطبيب فقط.</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-teal-300 sm:p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <h3 class="mt-3.5 text-base font-extrabold text-slate-900">تنظيم دقيق للأدوار</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">رقم دور فوري عند الحجز وسعة يومية محددة لتقليل وقت الانتظار داخل العيادة.</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-teal-300 sm:p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
                <h3 class="mt-3.5 text-base font-extrabold text-slate-900">روشتة إلكترونية واضحة</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">روشتة مطبوعة ومنظمة بالجرعات ومواعيد التناول لتفادي أخطاء الخط اليدوي.</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-teal-300 sm:p-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                </span>
                <h3 class="mt-3.5 text-base font-extrabold text-slate-900">متابعة العلامات الحيوية</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">تتبع تطور الضغط والوزن والسكر عبر الزيارات لخطة علاجية دقيقة ومستمرة.</p>
            </div>
        </div>
    </section>

    {{-- 3. Clinic Services & Transparent Pricing — Linked directly to Booking Form --}}
    @if ($hasServices)
        <section id="services" class="mt-12 scroll-mt-24 sm:mt-16">
            <div class="mb-6 flex flex-col justify-between gap-2 sm:mb-8 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-extrabold tracking-wide text-teal-700">شفافية كاملة في الأسعار وحجز مباشر للخدمة</p>
                    <h2 class="mt-1 text-xl font-black text-slate-900 sm:text-3xl">الخدمات الطبية والإجراءات المتاحة بالعيادة</h2>
                </div>
                <p class="text-xs font-semibold text-slate-500 sm:text-sm">اضغط على أي خدمة لتحديدها تلقائياً داخل نموذج الحجز</p>
            </div>

            <div class="space-y-8">
                @if ($consultationServices->isNotEmpty())
                    <div>
                        <div class="mb-4 flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-teal-600"></span>
                            <h3 class="text-base font-extrabold text-slate-900 sm:text-lg">أنواع الكشف والاستشارة</h3>
                            <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-bold text-teal-700">{{ $consultationServices->count() }}</span>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
                            @foreach ($consultationServices as $service)
                                @php
                                    $badgeTone = match ($service->category) {
                                        \App\Enums\ServiceCategory::FollowUp => 'bg-sky-50 text-sky-800 ring-sky-200/70',
                                        default => 'bg-teal-50 text-teal-800 ring-teal-200/70',
                                    };
                                @endphp
                                <article
                                    data-service-card="{{ $service->id }}"
                                    class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-teal-400 hover:shadow-md"
                                >
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $badgeTone }}">
                                                {{ $service->category?->getLabel() ?? 'كشف / استشارة' }}
                                            </span>
                                            <span class="shrink-0 text-lg font-black tabular-nums text-slate-900">
                                                {{ number_format((float) $service->default_price, 0) }} <span class="text-xs font-bold text-slate-500">ج.م</span>
                                            </span>
                                        </div>
                                        <h4 class="mt-3.5 text-base font-extrabold text-slate-900">{{ $service->name }}</h4>
                                        <p class="mt-1 text-xs text-slate-500">كود الخدمة: <span class="font-mono font-semibold text-slate-600">{{ $service->code }}</span></p>
                                    </div>

                                    <div class="mt-5 border-t border-slate-100 pt-4">
                                        <button
                                            type="button"
                                            data-select-service="{{ $service->id }}"
                                            class="inline-flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-teal-600/20 bg-teal-50 px-4 py-2.5 text-sm font-extrabold text-teal-800 transition hover:bg-teal-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        >
                                            <span>احجز هذه الخدمة</span>
                                            <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($procedureServices->isNotEmpty())
                    <div>
                        <div class="mb-4 flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            <h3 class="text-base font-extrabold text-slate-900 sm:text-lg">الإجراءات والفحوصات المتاحة للحجز</h3>
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ $procedureServices->count() }}</span>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
                            @foreach ($procedureServices as $service)
                                @php
                                    $badgeTone = match ($service->category) {
                                        \App\Enums\ServiceCategory::Lab => 'bg-emerald-50 text-emerald-800 ring-emerald-200/70',
                                        \App\Enums\ServiceCategory::Procedure => 'bg-amber-50 text-amber-800 ring-amber-200/70',
                                        default => 'bg-slate-100 text-slate-700 ring-slate-200',
                                    };
                                @endphp
                                <article
                                    data-service-card="{{ $service->id }}"
                                    class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-teal-400 hover:shadow-md"
                                >
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $badgeTone }}">
                                                {{ $service->category?->getLabel() ?? 'إجراء طبي' }}
                                            </span>
                                            <span class="shrink-0 text-lg font-black tabular-nums text-slate-900">
                                                {{ number_format((float) $service->default_price, 0) }} <span class="text-xs font-bold text-slate-500">ج.م</span>
                                            </span>
                                        </div>
                                        <h4 class="mt-3.5 text-base font-extrabold text-slate-900">{{ $service->name }}</h4>
                                        <p class="mt-1 text-xs text-slate-500">كود الخدمة: <span class="font-mono font-semibold text-slate-600">{{ $service->code }}</span></p>
                                    </div>

                                    <div class="mt-5 border-t border-slate-100 pt-4">
                                        <button
                                            type="button"
                                            data-select-service="{{ $service->id }}"
                                            class="inline-flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-teal-600/20 bg-teal-50 px-4 py-2.5 text-sm font-extrabold text-teal-800 transition hover:bg-teal-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                                        >
                                            <span>احجز هذه الخدمة</span>
                                            <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 4. Weekly Schedule & Clinic Location --}}
    <section id="schedule" class="mt-12 scroll-mt-24 sm:mt-16">
        <div class="grid gap-5 lg:grid-cols-12 lg:gap-6">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-8 lg:col-span-7">
                <p class="text-xs font-extrabold text-teal-700">جدول العيادة الأسبوعي</p>
                <h2 class="mt-1 text-lg font-black text-slate-900 sm:text-2xl">مواعيد تواجد {{ $clinicSettings->doctor_name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $workingHoursLabel }}</p>

                @if ($weeklySchedules->isNotEmpty())
                    <div class="mt-5 divide-y divide-slate-100 rounded-2xl border border-slate-100 bg-slate-50/70 px-3.5 sm:px-4">
                        @foreach ($weeklySchedules as $schedule)
                            @php
                                $startFormatted = $schedule->is_working_day
                                    ? str_replace(['AM', 'PM'], ['ص', 'م'], \Carbon\Carbon::parse($schedule->start_time)->format('h:i A'))
                                    : null;
                                $endFormatted = $schedule->is_working_day
                                    ? str_replace(['AM', 'PM'], ['ص', 'م'], \Carbon\Carbon::parse($schedule->end_time)->format('h:i A'))
                                    : null;
                            @endphp
                            <div class="flex items-center justify-between gap-2 py-3 text-sm">
                                <span class="font-bold text-slate-800">{{ $schedule->day_of_week->getLabel() }}</span>
                                @if ($schedule->is_working_day)
                                    <span class="font-semibold text-teal-700">{{ $startFormatted }} – {{ $endFormatted }}</span>
                                @else
                                    <span class="rounded-full bg-rose-50 px-3 py-0.5 text-xs font-bold text-rose-700">إجازة أسبوعية</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex flex-col justify-between rounded-3xl border border-teal-200/80 bg-gradient-to-br from-teal-50 via-white to-emerald-50/70 p-5 shadow-xs sm:p-8 lg:col-span-5">
                <div>
                    <p class="text-xs font-extrabold text-teal-700">العنوان والتواصل المباشر</p>
                    <h2 class="mt-1 text-lg font-black text-slate-900 sm:text-2xl">تشرّفنا بزيارتك في العيادة</h2>

                    <div class="mt-5 space-y-4 text-sm text-slate-700">
                        @if ($clinicSettings->address)
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-600 text-white">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                    </svg>
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900">العنوان</p>
                                    <p class="mt-0.5 leading-relaxed text-slate-600">{{ $clinicSettings->address }}</p>
                                </div>
                            </div>
                        @endif

                        @if ($clinicSettings->phone)
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-600 text-white">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                    </svg>
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900">هاتف الحجز والاستعلام</p>
                                    <a href="tel:{{ $clinicSettings->phone }}" class="mt-0.5 inline-block text-base font-extrabold text-teal-700 hover:underline" dir="ltr">{{ $clinicSettings->phone }}</a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-6 flex flex-col gap-2.5 pt-4">
                    @if ($clinicSettings->resolvedMapUrl())
                        <a href="{{ $clinicSettings->resolvedMapUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl border border-teal-600 bg-white px-4 py-2.5 text-sm font-bold text-teal-700 transition hover:bg-teal-600 hover:text-white">
                            <span>عرض الموقع على خرائط جوجل</span>
                        </a>
                    @endif
                    <a href="#booking" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-3 text-sm font-extrabold text-white shadow-sm shadow-teal-600/25 transition hover:bg-teal-700">
                        <span>احجز موعدك الآن</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Integrated Service-Aware Online Booking Section --}}
    <section id="booking" class="mt-12 scroll-mt-24 sm:mt-16">
        <div class="grid gap-6 lg:grid-cols-12 lg:gap-8">
            <div class="lg:col-span-8">
                <div id="booking-card" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-shadow duration-300 sm:p-8">
                    <div class="mb-6 border-b border-slate-100 pb-4">
                        <p class="text-xs font-extrabold text-teal-700">حجز إلكتروني فوري</p>
                        <h2 class="mt-1 text-xl font-black text-slate-900 sm:text-2xl">نموذج حجز موعد جديد</h2>
                        <p class="mt-1 text-sm text-slate-500">اختر الخدمة المطلوبة وأدخل بياناتك بدقة لإصدار رقم دورك فوراً.</p>
                    </div>

                    @if ($errors->any())
                        <div role="alert" aria-live="assertive" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                            <p class="font-bold">يرجى مراجعة البيانات التالية:</p>
                            <ul class="mt-2 list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="online-booking-form" method="POST" action="{{ route('appointments.book') }}" class="space-y-6">
                        @csrf

                        {{-- Live Selected Service Summary Strip --}}
                        <div id="selected-service-banner" aria-live="polite" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-teal-200 bg-teal-50/75 px-4 py-3.5">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold text-teal-700">الخدمة المختارة للحجز</p>
                                <p id="summary-service-name" class="mt-0.5 truncate text-sm font-black text-slate-900 sm:text-base">{{ $initialSummaryName }}</p>
                            </div>
                            <div class="text-left">
                                <p class="text-[11px] font-bold text-slate-500">التكلفة التقديرية</p>
                                <p class="mt-0.5 text-lg font-black tabular-nums text-teal-800">
                                    <span id="summary-service-price">{{ number_format($initialSummaryPrice, 0) }}</span>
                                    <span class="text-xs font-bold text-teal-700">ج.م</span>
                                </p>
                            </div>
                        </div>

                        <fieldset>
                            <legend class="mb-3 block text-sm font-extrabold text-slate-800">
                                اختر الخدمة أو نوع الكشف <span class="text-rose-500" aria-hidden="true">*</span>
                            </legend>

                            @if ($hasServices)
                                <input type="hidden" name="type" id="booking-type-input" value="{{ $defaultTypeEnum->value }}">

                                <div class="space-y-5">
                                    @if ($consultationServices->isNotEmpty())
                                        <div>
                                            <p class="mb-2.5 text-xs font-bold text-slate-500">أنواع الكشف والاستشارة</p>
                                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                @foreach ($consultationServices as $service)
                                                    @php
                                                        $isSelected = $defaultService && $defaultService->id === $service->id;
                                                        $inferredType = $service->inferredAppointmentType()->value;
                                                    @endphp
                                                    <label
                                                        data-option-label="service-{{ $service->id }}"
                                                        class="relative flex min-h-[60px] cursor-pointer items-center justify-between gap-3 rounded-2xl border p-3.5 transition focus-within:ring-2 focus-within:ring-teal-500 {{ $isSelected ? 'border-teal-600 bg-teal-50/70 ring-2 ring-teal-600/20' : 'border-slate-200 bg-white hover:border-teal-300' }}"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="service_id"
                                                            value="{{ $service->id }}"
                                                            data-service-name="{{ $service->name }}"
                                                            data-service-price="{{ (float) $service->default_price }}"
                                                            data-appointment-type="{{ $inferredType }}"
                                                            class="peer sr-only"
                                                            @checked($isSelected)
                                                        >
                                                        <div class="min-w-0">
                                                            <span class="block text-sm font-extrabold text-slate-900">{{ $service->name }}</span>
                                                            <span class="mt-0.5 block text-xs text-slate-500">{{ $service->category?->getLabel() }}</span>
                                                        </div>
                                                        <span class="shrink-0 rounded-full bg-teal-100 px-3 py-1 text-xs font-extrabold tabular-nums text-teal-800">
                                                            {{ number_format((float) $service->default_price, 0) }} ج.م
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($procedureServices->isNotEmpty())
                                        <div>
                                            <p class="mb-2.5 text-xs font-bold text-slate-500">الإجراءات والفحوصات المتاحة للحجز</p>
                                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                @foreach ($procedureServices as $service)
                                                    @php
                                                        $isSelected = $defaultService && $defaultService->id === $service->id;
                                                        $inferredType = $service->inferredAppointmentType()->value;
                                                    @endphp
                                                    <label
                                                        data-option-label="service-{{ $service->id }}"
                                                        class="relative flex min-h-[60px] cursor-pointer items-center justify-between gap-3 rounded-2xl border p-3.5 transition focus-within:ring-2 focus-within:ring-teal-500 {{ $isSelected ? 'border-teal-600 bg-teal-50/70 ring-2 ring-teal-600/20' : 'border-slate-200 bg-white hover:border-teal-300' }}"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="service_id"
                                                            value="{{ $service->id }}"
                                                            data-service-name="{{ $service->name }}"
                                                            data-service-price="{{ (float) $service->default_price }}"
                                                            data-appointment-type="{{ $inferredType }}"
                                                            class="peer sr-only"
                                                            @checked($isSelected)
                                                        >
                                                        <div class="min-w-0">
                                                            <span class="block text-sm font-extrabold text-slate-900">{{ $service->name }}</span>
                                                            <span class="mt-0.5 block text-xs text-slate-500">{{ $service->category?->getLabel() }}</span>
                                                        </div>
                                                        <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold tabular-nums text-amber-900">
                                                            {{ number_format((float) $service->default_price, 0) }} ج.م
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    @foreach ($appointmentTypes as $type)
                                        @php
                                            $isSelected = $defaultTypeEnum === $type;
                                        @endphp
                                        <label
                                            data-option-label="type-{{ $type->value }}"
                                            class="relative flex min-h-[68px] cursor-pointer flex-col justify-between rounded-2xl border p-4 transition focus-within:ring-2 focus-within:ring-teal-500 {{ $isSelected ? 'border-teal-600 bg-teal-50/70 ring-2 ring-teal-600/20' : 'border-slate-200 bg-white hover:border-teal-300' }}"
                                        >
                                            <input
                                                type="radio"
                                                name="type"
                                                value="{{ $type->value }}"
                                                data-service-name="{{ $type->getLabel() }}"
                                                data-service-price="{{ $type->defaultFee() }}"
                                                class="peer sr-only"
                                                @checked($isSelected)
                                                required
                                            >
                                            <div>
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-sm font-extrabold text-slate-900">{{ $type->getLabel() }}</span>
                                                    <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-extrabold tabular-nums text-teal-800">
                                                        {{ number_format($type->defaultFee(), 0) }} ج.م
                                                    </span>
                                                </div>
                                                <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $type->getDescription() }}</p>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </fieldset>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                            <div>
                                <label for="name" class="mb-1.5 block text-sm font-bold text-slate-800">
                                    اسم المريض بالكامل <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    autocomplete="name"
                                    value="{{ old('name') }}"
                                    placeholder="مثال: أحمد محمد علي"
                                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                                    required
                                    class="min-h-[48px] w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                                >
                            </div>

                            <div>
                                <label for="phone" class="mb-1.5 block text-sm font-bold text-slate-800">
                                    رقم الهاتف <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    inputmode="tel"
                                    dir="ltr"
                                    autocomplete="tel"
                                    aria-describedby="phone-help"
                                    aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                                    value="{{ old('phone') }}"
                                    placeholder="01012345678"
                                    required
                                    class="min-h-[48px] w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-right text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                                >
                                <p id="phone-help" class="mt-1 text-xs text-slate-500">يُستخدم لإرسال تأكيد الحجز ومتابعة رقم دورك.</p>
                            </div>

                            <div>
                                <label for="gender" class="mb-1.5 block text-sm font-bold text-slate-800">
                                    النوع <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="gender"
                                    name="gender"
                                    required
                                    class="min-h-[48px] w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                                >
                                    <option value="" disabled @selected(! old('gender'))>اختر النوع</option>
                                    @foreach ($genders as $gender)
                                        <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>
                                            {{ $gender->getLabel() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="birth_date" class="mb-1.5 block text-sm font-bold text-slate-800">
                                    تاريخ الميلاد <span class="text-xs font-normal text-slate-400">(اختياري)</span>
                                </label>
                                <input
                                    id="birth_date"
                                    name="birth_date"
                                    type="date"
                                    autocomplete="bday"
                                    max="{{ today()->toDateString() }}"
                                    value="{{ old('birth_date') }}"
                                    class="min-h-[48px] w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="appointment_date" class="mb-1.5 block text-sm font-bold text-slate-800">
                                تاريخ الحجز المطلوب <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="appointment_date"
                                name="appointment_date"
                                type="date"
                                aria-describedby="appointment-date-help"
                                aria-invalid="{{ $errors->has('appointment_date') ? 'true' : 'false' }}"
                                min="{{ today()->toDateString() }}"
                                max="{{ today()->addDays(60)->toDateString() }}"
                                value="{{ old('appointment_date', today()->toDateString()) }}"
                                required
                                class="min-h-[48px] w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 sm:max-w-xs"
                            >
                            <p id="appointment-date-help" class="mt-1 text-xs text-slate-500">مواعيد العمل المتاحة: {{ $workingHoursLabel }}</p>
                        </div>

                        <div>
                            <label for="notes" class="mb-1.5 block text-sm font-bold text-slate-800">
                                الشكوى أو ملاحظات للطبيب <span class="text-xs font-normal text-slate-400">(اختياري)</span>
                            </label>
                            <textarea
                                id="notes"
                                name="notes"
                                rows="3"
                                maxlength="500"
                                placeholder="اكتب باختصار سبب الزيارة أو أي ملاحظات تود إيصالها للعيادة..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-2xs transition focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs leading-relaxed text-slate-500">
                                الدفع يتم في العيادة عند الحضور، ويصلك رقم الدور فور تأكيد الحجز.
                            </p>
                            <button
                                type="submit"
                                class="inline-flex min-h-[52px] w-full cursor-pointer items-center justify-center gap-2 rounded-2xl bg-teal-600 px-7 py-3.5 text-base font-extrabold text-white shadow-sm shadow-teal-600/25 transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 sm:w-auto sm:text-sm"
                            >
                                <span>تأكيد الحجز الآن</span>
                                <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <aside class="space-y-5 lg:col-span-4">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
                    <h3 class="text-base font-extrabold text-slate-900">كيف يعمل الحجز الإلكتروني؟</h3>
                    <ol class="mt-4 space-y-4 text-sm text-slate-600">
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-extrabold text-teal-800">1</span>
                            <span>اختر الخدمة أو نوع الكشف المطلوب وأدخل بياناتك وتاريخ الزيارة.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-extrabold text-teal-800">2</span>
                            <span>يصل حجزك فوراً إلى لوحة العيادة مع إشعار مباشر لموظف الاستقبال.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-extrabold text-teal-800">3</span>
                            <span>احتفظ برقم الدور وكود المريض لتقديمه عند الوصول للعيادة.</span>
                        </li>
                    </ol>
                </div>

                <div class="rounded-3xl border border-teal-200 bg-teal-50/70 p-5 sm:p-6">
                    <h3 class="text-base font-extrabold text-teal-950">لديك حجز مسبق بالفعل؟</h3>
                    <p class="mt-2 text-sm leading-relaxed text-teal-900/80">
                        يمكنك الاستعلام عن موعدك ورقم دورك وحالة الكشف في أي وقت باستخدام رقم هاتفك أو كود المريض.
                    </p>
                    <a
                        href="{{ route('appointments.track') }}"
                        class="mt-4 inline-flex min-h-[48px] w-full items-center justify-center rounded-xl border border-teal-600 bg-white px-4 py-2.5 text-sm font-bold text-teal-700 transition hover:bg-teal-600 hover:text-white"
                    >
                        متابعة حالة الحجز
                    </a>
                </div>
            </aside>
        </div>
    </section>

    <script>
        (function () {
            const form = document.getElementById('online-booking-form');
            const bookingSection = document.getElementById('booking');
            const bookingCard = document.getElementById('booking-card');
            const hiddenTypeInput = document.getElementById('booking-type-input');
            const summaryNameEl = document.getElementById('summary-service-name');
            const summaryPriceEl = document.getElementById('summary-service-price');
            const stickyNameEl = document.getElementById('sticky-service-name');
            const stickyPriceEl = document.getElementById('sticky-service-price');
            const stickySubmitBtn = document.getElementById('sticky-book-btn');

            function formatPrice(val) {
                const num = Number(val || 0);
                return Math.round(num).toLocaleString('en-US');
            }

            function syncSelectionUI(checkedInput) {
                if (!checkedInput) return;

                const serviceName = checkedInput.dataset.serviceName || '';
                const servicePrice = checkedInput.dataset.servicePrice || '0';
                const appointmentType = checkedInput.dataset.appointmentType;

                if (hiddenTypeInput && appointmentType) {
                    hiddenTypeInput.value = appointmentType;
                }

                if (summaryNameEl) summaryNameEl.textContent = serviceName;
                if (summaryPriceEl) summaryPriceEl.textContent = formatPrice(servicePrice);
                if (stickyNameEl) stickyNameEl.textContent = serviceName;
                if (stickyPriceEl) stickyPriceEl.textContent = formatPrice(servicePrice);

                document.querySelectorAll('[data-option-label]').forEach((label) => {
                    label.classList.remove('border-teal-600', 'bg-teal-50/70', 'ring-2', 'ring-teal-600/20');
                    label.classList.add('border-slate-200', 'bg-white');
                });

                const parentLabel = checkedInput.closest('[data-option-label]');
                if (parentLabel) {
                    parentLabel.classList.remove('border-slate-200', 'bg-white');
                    parentLabel.classList.add('border-teal-600', 'bg-teal-50/70', 'ring-2', 'ring-teal-600/20');
                }

                document.querySelectorAll('[data-service-card]').forEach((card) => {
                    const isMatch = checkedInput.name === 'service_id' && card.dataset.serviceCard === checkedInput.value;
                    card.classList.toggle('border-teal-600', isMatch);
                    card.classList.toggle('ring-2', isMatch);
                    card.classList.toggle('ring-teal-600/20', isMatch);
                });
            }

            const radioInputs = form ? form.querySelectorAll('input[type="radio"][name="service_id"], input[type="radio"][name="type"]') : [];
            radioInputs.forEach((input) => {
                input.addEventListener('change', () => syncSelectionUI(input));
                if (input.checked) {
                    syncSelectionUI(input);
                }
            });

            document.querySelectorAll('[data-select-service]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const serviceId = btn.dataset.selectService;
                    const radio = form ? form.querySelector(`input[type="radio"][name="service_id"][value="${serviceId}"]`) : null;
                    if (radio) {
                        radio.checked = true;
                        syncSelectionUI(radio);
                    }
                    if (bookingSection) {
                        bookingSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                    if (bookingCard) {
                        bookingCard.classList.add('ring-2', 'ring-teal-500/40');
                        setTimeout(() => bookingCard.classList.remove('ring-2', 'ring-teal-500/40'), 1400);
                    }
                });
            });

            if (stickySubmitBtn && form) {
                stickySubmitBtn.addEventListener('click', () => {
                    const nameInput = document.getElementById('name');
                    const phoneInput = document.getElementById('phone');
                    const genderInput = document.getElementById('gender');

                    if (!nameInput?.value.trim() || !phoneInput?.value.trim() || !genderInput?.value) {
                        if (bookingSection) {
                            bookingSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                        setTimeout(() => {
                            if (!nameInput?.value.trim()) {
                                nameInput?.focus();
                            } else if (!phoneInput?.value.trim()) {
                                phoneInput?.focus();
                            } else {
                                genderInput?.focus();
                            }
                        }, 350);
                        return;
                    }

                    form.requestSubmit();
                });
            }
        })();
    </script>
@endsection

@section('mobile_sticky_bar')
    <div class="no-print fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/90 bg-white/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-10px_28px_rgba(15,23,42,0.10)] backdrop-blur-md lg:hidden">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p id="sticky-service-name" class="truncate text-xs font-extrabold text-slate-900">{{ $initialSummaryName }}</p>
                <p class="mt-0.5 text-sm font-black tabular-nums text-teal-700">
                    <span id="sticky-service-price">{{ number_format($initialSummaryPrice, 0) }}</span>
                    <span class="text-xs font-bold">ج.م</span>
                </p>
            </div>
            <button
                id="sticky-book-btn"
                type="button"
                class="inline-flex min-h-[48px] shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm shadow-teal-600/30 transition hover:bg-teal-700 active:scale-[0.99]"
            >
                <span>تأكيد الحجز الآن</span>
            </button>
        </div>
    </div>
@endsection
