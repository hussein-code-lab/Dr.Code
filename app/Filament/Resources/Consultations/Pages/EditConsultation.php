<?php

namespace App\Filament\Resources\Consultations\Pages;

use App\Actions\Communication\SendPrescriptionWhatsAppAction;
use App\Actions\Medical\SavePrescriptionAsTemplateAction;
use App\Filament\Resources\Consultations\ConsultationResource;
use App\Models\Admin;
use App\Models\Consultation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditConsultation extends EditRecord
{
    protected static string $resource = ConsultationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveAsTemplate')
                ->label('حفظ الروشتة كقالب جاهز')
                ->icon('heroicon-o-bookmark-square')
                ->color('success')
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
                ->color('success')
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
