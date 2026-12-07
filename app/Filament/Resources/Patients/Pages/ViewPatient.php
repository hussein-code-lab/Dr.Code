<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\Patients\Widgets\PatientVitalsChartWidget;
use App\Models\Admin;
use App\Models\Patient;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPatient extends ViewRecord
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printMedicalReport')
                ->label('طباعة التقرير الطبي الشامل PDF')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->visible(function (): bool {
                    $user = auth('admin')->user();
                    /** @var Patient $patient */
                    $patient = $this->record;

                    return $user instanceof Admin && $user->can('viewMedicalRecord', $patient);
                })
                ->url(fn (): string => route('patients.print-report', ['patient' => $this->record]))
                ->openUrlInNewTab(),

            EditAction::make()
                ->label('تعديل البيانات'),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            PatientVitalsChartWidget::class,
        ];
    }
}
