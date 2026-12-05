<?php

namespace App\Filament\Widgets;

use App\Actions\Queue\CallNextPatientAction;
use App\Actions\Queue\GetLiveWaitingRoomStateAction;
use App\Models\Admin;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

class WaitingRoomControlWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.waiting-room-control-widget';

    public static function canView(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && ($user->hasRole('super_admin') || $user->can('manage_waiting_room'));
    }

    public function callNextPatientAction(): Action
    {
        return Action::make('callNextPatient')
            ->label('استدعاء المريض التالي')
            ->icon('heroicon-o-megaphone')
            ->color('primary')
            ->action(function (): void {
                $next = app(CallNextPatientAction::class)->execute(
                    triggeredBy: auth('admin')->id(),
                );

                if (! $next) {
                    Notification::make()
                        ->title('لا يوجد مرضى في صالة الانتظار حالياً')
                        ->warning()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title("تم استدعاء الدور #{$next->queue_number}")
                    ->body("المريض: {$next->patient?->name} — تم تحديث شاشة الانتظار وإرسال تنبيه للمرضى التالين.")
                    ->success()
                    ->send();
            });
    }

    public function toggleClinicStatusAction(): Action
    {
        return Action::make('toggleClinicStatus')
            ->label(fn (): string => Cache::get(GetLiveWaitingRoomStateAction::CLINIC_STATUS_CACHE_KEY, 'open') === 'break'
                ? 'استئناف الكشف (مفتوحة)'
                : 'تفعيل وضع الاستراحة')
            ->icon('heroicon-o-pause-circle')
            ->color('warning')
            ->action(function (): void {
                $current = Cache::get(GetLiveWaitingRoomStateAction::CLINIC_STATUS_CACHE_KEY, 'open');
                $next = $current === 'break' ? 'open' : 'break';
                Cache::put(GetLiveWaitingRoomStateAction::CLINIC_STATUS_CACHE_KEY, $next, now()->endOfDay());

                Notification::make()
                    ->title($next === 'break' ? 'تم تحويل الشاشة إلى وضع الاستراحة' : 'تمت إعادة الشاشة إلى وضع الاستقبال')
                    ->info()
                    ->send();
            });
    }

    public function openWaitingRoomTvAction(): Action
    {
        return Action::make('openWaitingRoomTv')
            ->label('فتح شاشة الانتظار (TV)')
            ->icon('heroicon-o-tv')
            ->color('gray')
            ->url(function (): string {
                $token = (string) config('services.waiting_room.token', '');

                return route('waiting-room.display', array_filter(['token' => $token !== '' ? $token : null]));
            })
            ->openUrlInNewTab();
    }

    protected function getViewData(): array
    {
        return [
            'state' => app(GetLiveWaitingRoomStateAction::class)->execute(),
        ];
    }
}
