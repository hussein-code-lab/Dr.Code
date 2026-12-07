<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Actions\Queue\CallNextPatientAction;
use App\Actions\Scheduling\ValidateBookingAvailabilityAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Admin;
use App\Models\Appointment;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAppointments extends ListRecords
{
    protected static string $resource = AppointmentResource::class;

    public function getSubheading(): ?string
    {
        $summary = app(ValidateBookingAvailabilityAction::class)->getDayCapacitySummary(today());

        if ($summary['is_holiday']) {
            return 'حالة اليوم: إجازة استثنائية'.($summary['reason'] ? " ({$summary['reason']})" : '');
        }

        if (! $summary['is_working_day']) {
            return 'حالة اليوم: إجازة أسبوعية';
        }

        if ($summary['max_bookings'] !== null) {
            return "سعة حجوزات اليوم: {$summary['current_count']} / {$summary['max_bookings']} حجز";
        }

        return "حجوزات اليوم الفعالة: {$summary['current_count']} حجز";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('callNextPatient')
                ->label('استدعاء المريض التالي')
                ->icon('heroicon-o-megaphone')
                ->color('primary')
                ->visible(function (): bool {
                    $user = auth('admin')->user();

                    return $user instanceof Admin && ($user->hasRole('super_admin') || $user->can('manage_waiting_room'));
                })
                ->action(function (): void {
                    $next = app(CallNextPatientAction::class)->execute(triggeredBy: auth('admin')->id());

                    if (! $next) {
                        Notification::make()
                            ->title('لا يوجد مرضى في صالة الانتظار حالياً')
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title("تم استدعاء الدور #{$next->queue_number}")
                        ->body("المريض: {$next->patient?->name}")
                        ->success()
                        ->send();
                }),

            Action::make('openWaitingRoom')
                ->label('شاشة الانتظار (TV)')
                ->icon('heroicon-o-tv')
                ->color('gray')
                ->visible(function (): bool {
                    $user = auth('admin')->user();

                    return $user instanceof Admin && ($user->hasRole('super_admin') || $user->can('manage_waiting_room'));
                })
                ->url(function (): string {
                    $token = (string) config('services.waiting_room.token', '');

                    return route('waiting-room.display', array_filter(['token' => $token !== '' ? $token : null]));
                })
                ->openUrlInNewTab(),

            CreateAction::make(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    public function getTabs(): array
    {
        $todaySummary = app(ValidateBookingAvailabilityAction::class)->getDayCapacitySummary(today());
        $todayBadge = $todaySummary['max_bookings'] !== null
            ? "{$todaySummary['current_count']} / {$todaySummary['max_bookings']}"
            : (string) $todaySummary['current_count'];

        $activeTodayCount = Appointment::query()
            ->whereDate('appointment_date', today())
            ->whereIn('status', [AppointmentStatus::InConsultation, AppointmentStatus::Waiting])
            ->count();

        return [
            'active_today' => Tab::make('طابور اليوم النشط')
                ->icon('heroicon-m-queue-list')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereDate('appointment_date', today())
                    ->whereIn('status', [AppointmentStatus::InConsultation, AppointmentStatus::Waiting]))
                ->badge($activeTodayCount)
                ->badgeColor($activeTodayCount > 0 ? 'success' : 'gray'),

            'all' => Tab::make('كل الحجوزات')
                ->badge(Appointment::count()),

            'today' => Tab::make('مواعيد اليوم')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereDate('appointment_date', today()))
                ->badge($todayBadge)
                ->badgeColor($todaySummary['max_bookings'] !== null && $todaySummary['current_count'] >= $todaySummary['max_bookings'] ? 'danger' : 'primary'),

            'online' => Tab::make('الحجوزات الإلكترونية')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('source', AppointmentSource::Online))
                ->badge(
                    Appointment::where('source', AppointmentSource::Online)
                        ->whereDate('appointment_date', '>=', today())
                        ->where('status', AppointmentStatus::Booked)
                        ->count()
                )
                ->badgeColor('info'),

            'upcoming' => Tab::make('القادمة')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereDate('appointment_date', '>=', today())
                    ->whereIn('status', [AppointmentStatus::Booked, AppointmentStatus::Waiting]))
                ->badge(
                    Appointment::whereDate('appointment_date', '>=', today())
                        ->whereIn('status', [AppointmentStatus::Booked, AppointmentStatus::Waiting])
                        ->count()
                )
                ->badgeColor('warning'),
        ];
    }
}
