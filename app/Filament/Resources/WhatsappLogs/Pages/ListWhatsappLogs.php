<?php

namespace App\Filament\Resources\WhatsappLogs\Pages;

use App\Actions\Communication\SendTestWhatsAppMessageAction;
use App\Filament\Resources\WhatsappLogs\WhatsappLogResource;
use App\Models\Admin;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListWhatsappLogs extends ListRecords
{
    protected static string $resource = WhatsappLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testWhatsappConnection')
                ->label('اختبار اتصال واتساب')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->visible(function (): bool {
                    $user = auth('admin')->user();

                    return $user instanceof Admin && $user->can('send_whatsapp_message');
                })
                ->form([
                    TextInput::make('phone')
                        ->label('رقم الهاتف التجريبي (مثال: 01012345678)')
                        ->required()
                        ->maxLength(25),

                    TextInput::make('template_name')
                        ->label('اسم القالب المعتمد في Meta')
                        ->default('hello_world')
                        ->required()
                        ->maxLength(100),
                ])
                ->modalHeading('إرسال رسالة اختبار عبر Meta WhatsApp Cloud API')
                ->modalSubmitActionLabel('إرسال الاختبار')
                ->action(function (array $data): void {
                    $log = app(SendTestWhatsAppMessageAction::class)->execute(
                        phone: (string) $data['phone'],
                        templateName: (string) $data['template_name'],
                        triggeredBy: auth('admin')->id(),
                    );

                    Notification::make()
                        ->title('نتيجة اختبار واتساب')
                        ->body("الحالة المسجلة: {$log->status->getLabel()}".($log->error_message ? " — {$log->error_message}" : ''))
                        ->color($log->status->getColor())
                        ->send();
                }),
        ];
    }
}
