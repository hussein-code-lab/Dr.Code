<?php

namespace App\Filament\Resources\Patients\Widgets;

use App\Models\Admin;
use App\Models\Patient;
use Filament\Widgets\ChartWidget;

class PatientVitalsChartWidget extends ChartWidget
{
    public ?Patient $record = null;

    protected ?string $heading = 'تطور العلامات الحيوية عبر الزيارات';

    protected ?string $description = 'متابعة الضغط الانقباضي، الوزن (كجم)، ومستوى سكر الدم';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->can('view_any_patient_vitals');
    }

    protected function getData(): array
    {
        if (! $this->record) {
            return [
                'datasets' => [],
                'labels' => [],
            ];
        }

        $vitals = $this->record->vitals()
            ->reorder('recorded_at', 'asc')
            ->limit(15)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'الضغط الانقباضي (mmHg)',
                    'data' => $vitals->pluck('blood_pressure_systolic')->all(),
                    'borderColor' => '#e11d48',
                    'backgroundColor' => 'rgba(225, 29, 72, 0.15)',
                ],
                [
                    'label' => 'الوزن (كجم)',
                    'data' => $vitals->pluck('weight_kg')->map(fn ($v) => $v !== null ? (float) $v : null)->all(),
                    'borderColor' => '#0d9488',
                    'backgroundColor' => 'rgba(13, 148, 136, 0.15)',
                ],
                [
                    'label' => 'سكر الدم (mg/dL)',
                    'data' => $vitals->pluck('blood_sugar')->all(),
                    'borderColor' => '#d97706',
                    'backgroundColor' => 'rgba(217, 119, 6, 0.15)',
                ],
            ],
            'labels' => $vitals->map(fn ($vital): string => $vital->recorded_at?->format('Y-m-d') ?? '')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
