@props(['patient' => null])

@if ($patient && $patient->hasClinicalAlerts())
    <div dir="rtl" class="rounded-xl border-2 border-rose-500 bg-rose-50 p-4 text-rose-950 shadow-sm dark:border-rose-600 dark:bg-rose-950/40 dark:text-rose-100">
        <div class="mb-2 flex items-center gap-2 text-base font-bold text-rose-700 dark:text-rose-300">
            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5 shrink-0" />
            <span>تنبيهات طبية حرجة للمريض: {{ $patient->name }}</span>

            @if ($patient->resolvedBloodType())
                <span class="mr-auto rounded-md bg-rose-600 px-2.5 py-0.5 text-xs font-bold text-white">
                    فصيلة الدم: {{ $patient->resolvedBloodType() }}
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
            @if (! empty($patient->drug_allergies))
                <div class="rounded-lg bg-white/80 p-2.5 dark:bg-gray-900/50">
                    <div class="mb-1 font-bold text-rose-700 dark:text-rose-300">حساسية الأدوية:</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($patient->drug_allergies as $allergy)
                            <span class="inline-flex items-center rounded-full bg-rose-600 px-2.5 py-0.5 text-xs font-semibold text-white">
                                {{ $allergy }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (! empty($patient->chronic_diseases))
                <div class="rounded-lg bg-white/80 p-2.5 dark:bg-gray-900/50">
                    <div class="mb-1 font-bold text-amber-800 dark:text-amber-300">الأمراض المزمنة:</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($patient->chronic_diseases as $disease)
                            <span class="inline-flex items-center rounded-full bg-amber-500 px-2.5 py-0.5 text-xs font-semibold text-white">
                                {{ $disease }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if ($patient->is_pregnant_or_lactating)
            <div class="mt-3 flex items-center gap-2 rounded-lg border border-amber-400 bg-amber-100 px-3 py-2 text-sm font-bold text-amber-900 dark:border-amber-600 dark:bg-amber-900/40 dark:text-amber-200">
                <x-filament::icon icon="heroicon-o-shield-exclamation" class="h-4 w-4 shrink-0" />
                <span>تنبيه هام: المريضة في فترة حمل أو رضاعة — يُرجى مراعاة أمان الأدوية الموصوفة.</span>
            </div>
        @endif

        @if (filled($patient->clinical_alert_notes))
            <div class="mt-3 rounded-lg border border-rose-300 bg-white/90 px-3 py-2 text-sm dark:border-rose-700 dark:bg-gray-900/60">
                <span class="font-bold text-rose-700 dark:text-rose-300">تحذير طبي عاجل:</span>
                <span>{{ $patient->clinical_alert_notes }}</span>
            </div>
        @endif
    </div>
@endif
