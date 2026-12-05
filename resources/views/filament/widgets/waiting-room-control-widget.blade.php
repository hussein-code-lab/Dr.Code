<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-950 dark:text-white">
                    التحكم السريع في الطابور وشاشة الانتظار الحية (TV)
                </h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    @if ($state['current_patient'])
                        داخل الكشف الآن: <strong>دور #{{ $state['current_patient']['queue_number'] }} ({{ $state['current_patient']['display_name'] }})</strong>
                    @else
                        لا توجد حالة داخل غرفة الكشف حالياً
                    @endif
                    — المنتظرون بالصالة: <strong>{{ $state['waiting_count'] }}</strong>
                    — الحالة: <strong>{{ $state['clinic_status_label'] }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{ $this->callNextPatientAction }}
                {{ $this->toggleClinicStatusAction }}
                {{ $this->openWaitingRoomTvAction }}
            </div>
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
