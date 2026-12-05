<?php

namespace App\Filament\Widgets;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Expense;
use App\Models\Payment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ClinicStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = auth('admin')->user();
        $canViewFinancial = ! ($user instanceof Admin) || $user->hasRole('super_admin') || $user->can('view_financial_stats') || $user->can('view_any_invoice');
        $canViewMedical = ! ($user instanceof Admin) || $user->hasRole('super_admin') || $user->can('view_medical_stats') || $user->can('view_any_appointment');

        $stats = [];

        if ($canViewFinancial) {
            $todayGross = (float) Payment::whereDate('paid_at', today())
                ->where('type', PaymentType::Payment)
                ->sum('amount');
            $todayRefunds = (float) Payment::whereDate('paid_at', today())
                ->where('type', PaymentType::Refund)
                ->sum('amount');
            $todayRevenue = round($todayGross - $todayRefunds, 2);

            $todayCash = round(
                (float) Payment::whereDate('paid_at', today())
                    ->where('type', PaymentType::Payment)
                    ->where('payment_method', PaymentMethod::Cash)
                    ->sum('amount')
                - (float) Payment::whereDate('paid_at', today())
                    ->where('type', PaymentType::Refund)
                    ->where('payment_method', PaymentMethod::Cash)
                    ->sum('amount'),
                2
            );

            $todayElectronic = round($todayRevenue - $todayCash, 2);

            $todayExpenses = (float) Expense::whereDate('expense_date', today())->sum('amount');

            $stats[] = Stat::make('تحصيلات الخزينة اليوم', number_format($todayRevenue, 2).' ج.م')
                ->description('كاش: '.number_format($todayCash, 0).' | إلكتروني: '.number_format($todayElectronic, 0).' | مصروفات: '.number_format($todayExpenses, 0))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success');
        }

        if ($canViewMedical) {
            $todayAppointmentsCount = Appointment::whereDate('appointment_date', today())->count();
            $waitingCount = Appointment::whereDate('appointment_date', today())
                ->where('status', AppointmentStatus::Waiting)
                ->count();
            $completedCount = Appointment::whereDate('appointment_date', today())
                ->where('status', AppointmentStatus::Completed)
                ->count();
            $upcomingOnlineCount = Appointment::whereDate('appointment_date', '>=', today())
                ->where('source', AppointmentSource::Online)
                ->where('status', AppointmentStatus::Booked)
                ->count();

            $stats[] = Stat::make('حجوزات إلكترونية جديدة', "{$upcomingOnlineCount} حجز")
                ->description('حجوزات أونلاين بانتظار حضور المرضى')
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color($upcomingOnlineCount > 0 ? 'info' : 'gray');

            $stats[] = Stat::make('حالات الانتظار اليوم', "{$waitingCount} مريض")
                ->description("من أصل {$todayAppointmentsCount} حجز اليوم")
                ->descriptionIcon('heroicon-m-clock')
                ->color($waitingCount > 0 ? 'warning' : 'gray');

            $stats[] = Stat::make('الكشوفات المكتملة', "{$completedCount} مريض")
                ->description('تم الانتهاء وكتابة الروشتة')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('primary');
        }

        return $stats;
    }
}
