@php
    $sharedClinicSettings = $clinicSettings ?? app(\App\Services\Settings\ClinicSettingsService::class)->get();
    $logoUrl = $sharedClinicSettings->logoUrl();
    $isHome = request()->routeIs('home');
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($sharedClinicSettings->clinic_name ?? 'عيادة د. كود') . ' | ' . ($sharedClinicSettings->doctor_name ?? 'حجز المواعيد'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased selection:bg-teal-100 selection:text-teal-900">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:right-3 focus:z-50 focus:rounded-xl focus:bg-teal-700 focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white focus:shadow-lg">
        تخطّي إلى المحتوى الرئيسي
    </a>
    <header class="no-print sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $sharedClinicSettings->clinic_name }}" class="h-11 w-11 rounded-xl object-cover shadow-xs ring-1 ring-slate-200">
                @else
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white shadow-sm shadow-teal-600/25">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </span>
                @endif
                <div>
                    <p class="text-base font-extrabold leading-tight text-slate-900">{{ $sharedClinicSettings->clinic_name }}</p>
                    <p class="text-xs font-semibold text-teal-700">{{ $sharedClinicSettings->doctor_name }}</p>
                </div>
            </a>

            <nav aria-label="التنقل الرئيسي" class="hidden items-center gap-1 md:flex">
                <a href="{{ $isHome ? '#about' : route('home') . '#about' }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-teal-700">
                    عن الطبيب
                </a>
                <a href="{{ $isHome ? '#services' : route('home') . '#services' }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-teal-700">
                    الخدمات والأسعار
                </a>
                <a href="{{ $isHome ? '#schedule' : route('home') . '#schedule' }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-teal-700">
                    مواعيد العمل
                </a>
                <a href="{{ route('appointments.track') }}" class="rounded-lg px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('appointments.track') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-teal-700' }}">
                    متابعة الحجز
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('appointments.track') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:border-teal-300 hover:text-teal-700 md:hidden">
                    متابعة الحجز
                </a>
                @if ($sharedClinicSettings->phone)
                    <a href="tel:{{ $sharedClinicSettings->phone }}" class="hidden items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-teal-300 hover:text-teal-700 lg:inline-flex" dir="ltr">
                        <span>{{ $sharedClinicSettings->phone }}</span>
                        <svg class="h-4 w-4 text-teal-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                        </svg>
                    </a>
                @endif
                <a href="{{ $isHome ? '#booking' : route('home') . '#booking' }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm shadow-teal-600/25 transition hover:bg-teal-700 sm:text-sm">
                    <span>احجز موعدك</span>
                </a>
            </div>
        </div>
    </header>

    <main id="main-content" role="main" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
        @if (session('success'))
            <div role="status" aria-live="polite" class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" aria-live="assertive" class="mb-6 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                <svg class="h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="no-print mt-16 border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-3">
                <div>
                    <p class="text-lg font-extrabold text-slate-900">{{ $sharedClinicSettings->clinic_name }}</p>
                    <p class="mt-1 text-sm font-semibold text-teal-700">{{ $sharedClinicSettings->doctor_name }} — {{ $sharedClinicSettings->doctor_specialty }}</p>
                    @if ($sharedClinicSettings->doctor_qualifications)
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $sharedClinicSettings->doctor_qualifications }}</p>
                    @endif
                </div>

                <div class="space-y-2 text-sm text-slate-600">
                    <p class="font-bold text-slate-900">التواصل والموقع</p>
                    @if ($sharedClinicSettings->address)
                        <p>{{ $sharedClinicSettings->address }}</p>
                    @endif
                    @if ($sharedClinicSettings->phone)
                        <p>هاتف الحجز: <a href="tel:{{ $sharedClinicSettings->phone }}" class="font-bold text-teal-700 hover:underline" dir="ltr">{{ $sharedClinicSettings->phone }}</a></p>
                    @endif
                </div>

                <div class="space-y-2 text-sm text-slate-600">
                    <p class="font-bold text-slate-900">روابط سريعة</p>
                    <div class="flex flex-wrap gap-3 text-xs font-semibold">
                        <a href="{{ route('home') }}#booking" class="text-teal-700 hover:underline">حجز موعد جديد</a>
                        <a href="{{ route('appointments.track') }}" class="text-teal-700 hover:underline">متابعة الحجز</a>
                        <a href="{{ route('home') }}#services" class="text-teal-700 hover:underline">الخدمات والأسعار</a>
                        <a href="{{ route('home') }}#schedule" class="text-teal-700 hover:underline">مواعيد العمل</a>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col items-center justify-between gap-2 border-t border-slate-100 pt-6 text-xs text-slate-400 sm:flex-row">
                <p>&copy; {{ now()->year }} {{ $sharedClinicSettings->clinic_name }} — جميع الحقوق محفوظة.</p>
                <p>تأكيد فوري للحجز مع حفظ كامل لسرية الملف الطبي.</p>
            </div>
        </div>
    </footer>
</body>

</html>
