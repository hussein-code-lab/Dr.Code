<?php

namespace App\Filament\Widgets;

use App\Actions\Finance\CloseCashShiftAction;
use App\Actions\Finance\OpenCashShiftAction;
use App\Enums\CashShiftStatus;
use App\Models\Admin;
use App\Models\CashShift;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;

class CashShiftStatusWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.cash-shift-status-widget';

    public static function canView(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && ($user->can('create_cash_shift') || $user->can('view_any_cash_shift'));
    }

    public function getActiveShift(): ?CashShift
    {
        $user = auth('admin')->user();

        if (! $user instanceof Admin) {
            return null;
        }

        $ownShift = $user->activeCashShift();

        if ($ownShift !== null) {
            return $ownShift->loadMissing('user');
        }

        if ($user->can('view_any_cash_shift')) {
            return CashShift::query()
                ->with('user')
                ->where('status', CashShiftStatus::Open)
                ->latest('opened_at')
                ->first();
        }

        return null;
    }

    public function openShiftAction(): Action
    {
        return Action::make('openShift')
            ->label('فتح وردية جديدة')
            ->icon('heroicon-o-lock-open')
            ->color('success')
            ->visible(function (): bool {
                $user = auth('admin')->user();

                return $user instanceof Admin
                    && $user->can('create_cash_shift')
                    && $this->getActiveShift() === null;
            })
            ->form([
                TextInput::make('opening_balance')
                    ->label('الرصيد الافتتاحي (العهدة النقدية)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->prefix('EGP')
                    ->required(),
            ])
            ->modalHeading('فتح وردية خزينة جديدة')
            ->modalSubmitActionLabel('فتح الوردية')
            ->action(function (array $data): void {
                /** @var Admin $admin */
                $admin = auth('admin')->user();

                app(OpenCashShiftAction::class)->execute(
                    user: $admin,
                    openingBalance: (float) ($data['opening_balance'] ?? 0),
                );

                Notification::make()
                    ->title('تم فتح وردية الخزينة بنجاح')
                    ->success()
                    ->send();
            });
    }

    public function closeShiftAction(): Action
    {
        return Action::make('closeShift')
            ->label('إغلاق وتسليم الوردية')
            ->icon('heroicon-o-lock-closed')
            ->color('warning')
            ->visible(function (): bool {
                $user = auth('admin')->user();
                $shift = $this->getActiveShift();

                return $shift !== null
                    && $user instanceof Admin
                    && $user->can('close', $shift);
            })
            ->form([
                Placeholder::make('shift_summary')
                    ->label('ملخص النقدية المتوقعة')
                    ->content(function (): string {
                        $shift = $this->getActiveShift();

                        if (! $shift) {
                            return '—';
                        }

                        return sprintf(
                            'الافتتاحي: %s ج.م | التحصيلات النقدية: %s ج.م | المصروفات النقدية: %s ج.م | المتوقع: %s ج.م',
                            number_format((float) $shift->opening_balance, 2),
                            number_format($shift->cashPaymentsTotal(), 2),
                            number_format($shift->cashExpensesTotal(), 2),
                            number_format($shift->calculateExpectedCash(), 2),
                        );
                    }),

                TextInput::make('actual_cash')
                    ->label('المبلغ النقدي الفعلي بعد الجرد')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('EGP')
                    ->required(),

                Textarea::make('closing_notes')
                    ->label('ملاحظات التسليم والإغلاق')
                    ->rows(3),
            ])
            ->modalHeading('إغلاق وتسليم وردية الخزينة')
            ->modalSubmitActionLabel('تأكيد الإغلاق')
            ->action(function (array $data): void {
                $shift = $this->getActiveShift();

                if (! $shift) {
                    return;
                }

                $closed = app(CloseCashShiftAction::class)->execute(
                    shift: $shift,
                    actualCash: (float) $data['actual_cash'],
                    closingNotes: $data['closing_notes'] ?? null,
                );

                Notification::make()
                    ->title('تم إغلاق الوردية بنجاح')
                    ->body('الفرق النقدي المسجل: '.number_format((float) $closed->difference, 2).' ج.م')
                    ->success()
                    ->send();
            });
    }

    protected function getViewData(): array
    {
        $shift = $this->getActiveShift();

        return [
            'shift' => $shift,
            'cashPayments' => $shift ? $shift->cashPaymentsTotal() : 0.0,
            'nonCashPayments' => $shift ? $shift->nonCashPaymentsTotal() : 0.0,
            'cashExpenses' => $shift ? $shift->cashExpensesTotal() : 0.0,
            'expectedCash' => $shift ? $shift->calculateExpectedCash() : 0.0,
        ];
    }
}
