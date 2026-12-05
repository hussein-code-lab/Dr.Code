<?php

namespace App\Filament\Pages;

use App\Actions\Finance\GenerateFinancialReportAction;
use App\Models\Admin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FinancialReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'التقرير المالي الدوري';

    protected static ?string $title = 'التقرير المالي الدوري (الإيرادات والمصروفات وصافي الربح)';

    protected static string|UnitEnum|null $navigationGroup = 'الحسابات والمالية';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.financial-report-page';

    public string $startDate = '';

    public string $endDate = '';

    public static function canAccess(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && ($user->hasRole('super_admin') || $user->can('view_financial_stats'));
    }

    public function mount(): void
    {
        $this->startDate = today()->startOfMonth()->toDateString();
        $this->endDate = today()->toDateString();
    }

    public function setPreset(string $preset): void
    {
        match ($preset) {
            'today' => [
                $this->startDate = today()->toDateString(),
                $this->endDate = today()->toDateString(),
            ],
            'week' => [
                $this->startDate = today()->startOfWeek()->toDateString(),
                $this->endDate = today()->toDateString(),
            ],
            'month' => [
                $this->startDate = today()->startOfMonth()->toDateString(),
                $this->endDate = today()->toDateString(),
            ],
            default => null,
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printPdf')
                ->label('طباعة التقرير PDF')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->url(fn (): string => route('reports.financial.print', [
                    'start_date' => $this->startDate,
                    'end_date' => $this->endDate,
                ]))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportProperty(): array
    {
        return app(GenerateFinancialReportAction::class)->execute(
            $this->startDate ?: today()->startOfMonth()->toDateString(),
            $this->endDate ?: today()->toDateString(),
        );
    }
}
