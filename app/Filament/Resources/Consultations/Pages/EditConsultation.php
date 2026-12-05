<?php

namespace App\Filament\Resources\Consultations\Pages;

use App\Actions\Communication\SendPrescriptionWhatsAppAction;
use App\Actions\CompleteConsultationAction;
use App\Actions\Medical\SavePrescriptionAsTemplateAction;
use App\Actions\Scheduling\ScheduleFollowUpAppointmentAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Consultations\ConsultationResource;
use App\Models\Admin;
use App\Models\Consultation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditConsultation extends EditRecord
{
    protected static string $resource = ConsultationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('completeConsultation')
                ->label('إنهاء الكشف واعتماد الروشتة')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('إنهاء الكشف واعتماد الروشتة')
                ->modalDescription('سيتم حفظ بيانات الكشف ومزامنة العلامات الحيوية وتحويل الموعد إلى "مكتمل" وإخفاؤه من شاشة الانتظار.')
                ->modalSubmitActionLabel('تأكيد إنهاء الكشف')
                ->visible(function (): bool {
                    /** @var Consultation $record */
                    $record = $this->record;

                    return $record->appointment?->status !== AppointmentStatus::Completed;
                })
                ->action(function () {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    /** @var Consultation $record */
                    $record = $this->record->fresh(['appointment', 'prescription.items']);

                    app(CompleteConsultationAction::class)->execute($record);

                    Notification::make()
                        ->title('تم إنهاء الكشف واعتماد الروشتة بنجاح')
                        ->body('تمت مزامنة العلامات الحيوية وتحديث حالة الموعد إلى مكتمل.')
                        ->success()
                        ->send();

                    return redirect(AppointmentResource::getUrl('index'));
                }),

            Action::make('scheduleFollowUp')
                ->label('حجز موعد متابعة')
                ->icon('heroicon-o-calendar-days')
                ->color('warning')
                ->form([
                    DatePicker::make('follow_up_date')
                        ->label('تاريخ موعد المتابعة')
                        ->minDate(today()->addDay())
                        ->default(today()->addWeek())
                        ->required(),

                    Select::make('type')
                        ->label('نوع الزيارة')
                        ->options(AppointmentType::class)
                        ->default(AppointmentType::FollowUp)
                        ->required(),

                    Textarea::make('notes')
                        ->label('ملاحظات للمتابعة')
                        ->placeholder('مثال: مراجعة نتائج التحاليل بعد أسبوع...')
                        ->rows(2),
                ])
                ->modalHeading('حجز موعد متابعة / إعادة للمريض')
                ->modalSubmitActionLabel('تأكيد حجز المتابعة')
                ->action(function (array $data): void {
                    /** @var Consultation $record */
                    $record = $this->record;
                    $type = $data['type'] instanceof AppointmentType
                        ? $data['type']
                        : AppointmentType::from($data['type']);

                    $followUp = app(ScheduleFollowUpAppointmentAction::class)->execute(
                        consultation: $record,
                        followUpDate: $data['follow_up_date'],
                        type: $type,
                        notes: $data['notes'] ?? null,
                    );

                    Notification::make()
                        ->title('تم حجز موعد المتابعة بنجاح')
                        ->body("تاريخ {$followUp->appointment_date->format('Y-m-d')} — دور #{$followUp->queue_number}")
                        ->success()
                        ->send();
                }),

            Action::make('saveAsTemplate')
                ->label('حفظ الروشتة كقالب جاهز')
                ->icon('heroicon-o-bookmark-square')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var Consultation $record */
                    $record = $this->record;
                    $user = auth('admin')->user();

                    return $user instanceof Admin
                        && $user->can('create_prescription_template')
                        && $record->prescription()->whereHas('items')->exists();
                })
                ->form([
                    TextInput::make('name')
                        ->label('اسم القالب الجديد')
                        ->placeholder('مثال: بروتوكول التهاب اللوزتين الحاد')
                        ->required()
                        ->maxLength(255),
                ])
                ->modalHeading('حفظ الروشتة الحالية كقالب سريع')
                ->modalSubmitActionLabel('حفظ القالب')
                ->action(function (array $data): void {
                    /** @var Consultation $record */
                    $record = $this->record;

                    $template = app(SavePrescriptionAsTemplateAction::class)->execute(
                        source: $record,
                        name: (string) $data['name'],
                        createdBy: auth('admin')->id(),
                    );

                    Notification::make()
                        ->title("تم حفظ القالب \"{$template->name}\" بنجاح")
                        ->success()
                        ->send();
                }),

            Action::make('sendPrescriptionWhatsApp')
                ->label('إرسال الروشتة واتساب')
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('إرسال الروشتة عبر واتساب')
                ->modalDescription('سيتم توليد ملف PDF للروشتة وإرسال رابط تحميل آمن للمريض على واتساب.')
                ->visible(function (): bool {
                    /** @var Consultation $record */
                    $record = $this->record;
                    $user = auth('admin')->user();

                    return $user instanceof Admin
                        && ($user->hasRole('super_admin') || $user->can('send_whatsapp_message'))
                        && $record->prescription()->exists();
                })
                ->action(function (): void {
                    /** @var Consultation $record */
                    $record = $this->record;
                    $prescription = $record->prescription;

                    if (! $prescription) {
                        return;
                    }

                    $log = app(SendPrescriptionWhatsAppAction::class)->execute($prescription, auth('admin')->id());

                    Notification::make()
                        ->title('تمت جدولة إرسال الروشتة عبر واتساب')
                        ->body("الحالة: {$log->status->getLabel()}")
                        ->color($log->status->getColor())
                        ->send();
                }),

            Action::make('printPrescription')
                ->label('طباعة الروشتة')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->visible(fn (): bool => $this->record->prescription()->exists())
                ->url(fn (): string => route('prescriptions.print', ['prescription' => $this->record->prescription]))
                ->openUrlInNewTab(),

            DeleteAction::make(),
        ];
    }
}
