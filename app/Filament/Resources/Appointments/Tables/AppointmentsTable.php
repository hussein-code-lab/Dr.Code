<?php

namespace App\Filament\Resources\Appointments\Tables;

use App\Actions\CheckInPatientAction;
use App\Actions\CollectAppointmentFeeAction;
use App\Actions\Communication\NotifyUpcomingQueuePatientsAction;
use App\Actions\Queue\MarkPatientNoShowAction;
use App\Actions\StartConsultationAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Consultations\ConsultationResource;
use App\Models\Admin;
use App\Models\Appointment;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppointmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderedForQueueDisplay())
            ->columns([
                TextColumn::make('queue_number')
                    ->label('الدور')
                    ->prefix('#')
                    ->badge()
                    ->sortable(),

                TextColumn::make('patient.name')
                    ->label('المريض')
                    ->searchable()
                    ->description(fn (Appointment $record): string => $record->patient->phone),

                TextColumn::make('appointment_date')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('النوع / الخدمة')
                    ->badge()
                    ->description(fn (Appointment $record): ?string => $record->service?->name),

                TextColumn::make('source')
                    ->label('المصدر')
                    ->badge(),

                IconColumn::make('is_emergency')
                    ->label('طوارئ')
                    ->boolean()
                    ->sortable()
                    ->trueIcon('heroicon-m-exclamation-triangle')
                    ->trueColor('danger')
                    ->falseIcon('heroicon-m-minus')
                    ->falseColor('gray'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),

                IconColumn::make('is_paid')
                    ->label('مدفوع')
                    ->boolean(),

                TextColumn::make('fee')
                    ->label('القيمة')
                    ->money('EGP'),

                TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(30)
                    ->tooltip(fn (Appointment $record): ?string => $record->notes)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('today')
                    ->label('مواعيد اليوم فقط')
                    ->query(fn ($query) => $query->whereDate('appointment_date', today())),

                SelectFilter::make('source')
                    ->label('مصدر الحجز')
                    ->options(AppointmentSource::class),

                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(AppointmentStatus::class),
            ])
            ->recordActions([
                Action::make('toggleEmergency')
                    ->label(fn (Appointment $record): string => $record->is_emergency ? 'إلغاء طوارئ' : 'تفعيل طوارئ')
                    ->icon(fn (Appointment $record): string => $record->is_emergency ? 'heroicon-m-arrow-down-circle' : 'heroicon-m-exclamation-triangle')
                    ->color(fn (Appointment $record): string => $record->is_emergency ? 'gray' : 'danger')
                    ->visible(function (Appointment $record): bool {
                        $user = auth('admin')->user();

                        return in_array($record->status, [AppointmentStatus::Booked, AppointmentStatus::Waiting], true)
                            && $user instanceof Admin
                            && (
                                $user->hasRole('super_admin')
                                || $user->can('manage_waiting_room')
                                || $user->can('override_booking_capacity')
                                || $user->can('update', $record)
                            );
                    })
                    ->action(function (Appointment $record): void {
                        $newState = ! (bool) $record->is_emergency;

                        $record->update([
                            'is_emergency' => $newState,
                        ]);

                        Notification::make()
                            ->title($newState ? 'تم تفعيل أولوية الطوارئ للمريض' : 'تم إلغاء أولوية الطوارئ للمريض')
                            ->body($newState
                                ? "تم تقديم الدور #{$record->queue_number} إلى قمة طابور الانتظار وتحديث الشاشة فوراً."
                                : "تمت إعادة الدور #{$record->queue_number} إلى ترتيبه الطبيعي في شاشة الانتظار.")
                            ->color($newState ? 'danger' : 'info')
                            ->send();
                    }),

                Action::make('checkIn')
                    ->label('تسجيل وصول')
                    ->icon('heroicon-m-arrow-right-end-on-rectangle')
                    ->color('warning')
                    ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Booked)
                    ->action(function (Appointment $record): void {
                        app(CheckInPatientAction::class)->execute($record);

                        Notification::make()
                            ->title('تم تسجيل وصول المريض لصالة الانتظار')
                            ->success()
                            ->send();
                    }),

                Action::make('startConsultation')
                    ->label('بدء الكشف')
                    ->icon('heroicon-m-play')
                    ->color('success')
                    ->visible(function (Appointment $record): bool {
                        $user = auth('admin')->user();

                        return in_array($record->status, [AppointmentStatus::Waiting, AppointmentStatus::InConsultation], true)
                            && $user instanceof Admin
                            && $user->can('create_consultation');
                    })
                    ->action(function (Appointment $record) {
                        $consultation = app(StartConsultationAction::class)->execute($record);

                        return redirect(ConsultationResource::getUrl('edit', ['record' => $consultation]));
                    }),

                Action::make('collectPayment')
                    ->label('تحصيل الرسوم')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(function (Appointment $record): bool {
                        $user = auth('admin')->user();

                        return ! $record->is_paid
                            && $record->status !== AppointmentStatus::Cancelled
                            && $user instanceof Admin
                            && $user->can('create_payment');
                    })
                    ->form([
                        Placeholder::make('patient_info')
                            ->label('المريض')
                            ->content(fn (Appointment $record): string => "{$record->patient?->name} ({$record->patient?->code})"),

                        TextInput::make('fee_display')
                            ->label('قيمة الكشف المقررة')
                            ->default(fn (Appointment $record): string => "{$record->fee} ج.م")
                            ->disabled(),

                        Select::make('payment_method')
                            ->label('طريقة الدفع')
                            ->options(PaymentMethod::class)
                            ->default(PaymentMethod::Cash)
                            ->required(),
                    ])
                    ->modalHeading('تحصيل رسوم الكشف')
                    ->modalSubmitActionLabel('تأكيد السداد وإصدار الفاتورة')
                    ->action(function (Appointment $record, array $data): void {
                        $feeAction = app(CollectAppointmentFeeAction::class);

                        $paymentMethod = $data['payment_method'] instanceof PaymentMethod
                            ? $data['payment_method']
                            : PaymentMethod::from($data['payment_method']);

                        $feeAction->execute(
                            appointment: $record,
                            paymentMethod: $paymentMethod,
                            collectedBy: auth('admin')->id()
                        );

                        Notification::make()
                            ->title('تم التحصيل بنجاح')
                            ->body("تم سداد مبلغ {$record->fee} ج.م وإصدار الفاتورة.")
                            ->success()
                            ->send();
                    }),

                Action::make('sendWhatsappAlert')
                    ->label('تنبيه واتساب')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('info')
                    ->visible(function (Appointment $record): bool {
                        $user = auth('admin')->user();

                        return in_array($record->status, [AppointmentStatus::Booked, AppointmentStatus::Waiting], true)
                            && $user instanceof Admin
                            && ($user->hasRole('super_admin') || $user->can('send_whatsapp_message'));
                    })
                    ->action(function (Appointment $record): void {
                        $log = app(NotifyUpcomingQueuePatientsAction::class)->notifySingleAppointment(
                            appointment: $record,
                            triggeredBy: auth('admin')->id(),
                        );

                        Notification::make()
                            ->title('تمت جدولة تنبيه واتساب للمريض')
                            ->body("الحالة: {$log->status->getLabel()}")
                            ->success()
                            ->send();
                    }),

                Action::make('markNoShow')
                    ->label('تسجيل غياب')
                    ->icon('heroicon-o-user-minus')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('تسجيل غياب المريض (No-Show)')
                    ->modalDescription('سيتم تحديث حالة الموعد إلى لم يحضر دون تعديل أرقام باقي المرضى.')
                    ->visible(fn (Appointment $record): bool => in_array($record->status, [AppointmentStatus::Booked, AppointmentStatus::Waiting], true))
                    ->action(function (Appointment $record): void {
                        app(MarkPatientNoShowAction::class)->execute($record);

                        Notification::make()
                            ->title('تم تسجيل غياب المريض')
                            ->warning()
                            ->send();
                    }),

                Action::make('cancel')
                    ->label('إلغاء')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('إلغاء الموعد')
                    ->modalDescription('هل أنت متأكد من إلغاء هذا الموعد؟')
                    ->visible(fn (Appointment $record): bool => in_array($record->status, [AppointmentStatus::Booked, AppointmentStatus::Waiting], true))
                    ->action(function (Appointment $record): void {
                        $record->update(['status' => AppointmentStatus::Cancelled]);

                        Notification::make()
                            ->title('تم إلغاء الموعد')
                            ->warning()
                            ->send();
                    }),

                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
