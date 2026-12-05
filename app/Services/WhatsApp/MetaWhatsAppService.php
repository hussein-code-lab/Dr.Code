<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsappLogStatus;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

final class MetaWhatsAppService
{
    public function formatEgyptianPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '2'.$digits;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '20'.$digits;
        }

        return $digits;
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.whatsapp.enabled', false)
            && filled(config('services.whatsapp.phone_number_id'))
            && filled(config('services.whatsapp.access_token'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $components
     * @return array{
     *     status: WhatsappLogStatus,
     *     meta_message_id: string|null,
     *     error: string|null,
     *     payload: array<string, mixed>,
     * }
     */
    public function sendTemplateMessage(
        string $phone,
        string $templateName,
        string $languageCode = 'ar',
        array $components = [],
    ): array {
        $formattedPhone = $this->formatEgyptianPhone($phone);

        $templatePayload = [
            'name' => $templateName,
            'language' => [
                'code' => $languageCode,
            ],
        ];

        if ($components !== []) {
            $templatePayload['components'] = $components;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $formattedPhone,
            'type' => 'template',
            'template' => $templatePayload,
        ];

        if (! $this->isConfigured()) {
            return [
                'status' => WhatsappLogStatus::Skipped,
                'meta_message_id' => null,
                'error' => 'تكامل واتساب معطّل حالياً أو بيانات اعتماد Meta Cloud API غير مكتملة.',
                'payload' => $payload,
            ];
        }

        $apiVersion = (string) config('services.whatsapp.api_version', 'v21.0');
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');
        $accessToken = (string) config('services.whatsapp.access_token');
        $endpoint = "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages";
        $retryDelayMs = app()->runningUnitTests() ? 1 : 2000;

        try {
            /** @var Response $response */
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->retry(3, $retryDelayMs, throw: false)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return [
                    'status' => WhatsappLogStatus::Sent,
                    'meta_message_id' => $response->json('messages.0.id'),
                    'error' => null,
                    'payload' => $payload,
                ];
            }

            $errorMessage = (string) ($response->json('error.message')
                ?? "فشل الاتصال بـ Meta WhatsApp API (HTTP {$response->status()})");

            return [
                'status' => WhatsappLogStatus::Failed,
                'meta_message_id' => null,
                'error' => $errorMessage,
                'payload' => $payload,
            ];
        } catch (Throwable $exception) {
            return [
                'status' => WhatsappLogStatus::Failed,
                'meta_message_id' => null,
                'error' => $exception->getMessage(),
                'payload' => $payload,
            ];
        }
    }

    /**
     * @param  array<int, string>  $bodyParameters
     * @return array<int, array<string, mixed>>
     */
    public function buildTextBodyComponents(array $bodyParameters): array
    {
        if ($bodyParameters === []) {
            return [];
        }

        return [
            [
                'type' => 'body',
                'parameters' => array_map(
                    fn (string $text): array => [
                        'type' => 'text',
                        'text' => $text,
                    ],
                    array_values($bodyParameters)
                ),
            ],
        ];
    }

    /**
     * @param  array<int, string>  $bodyParameters
     * @return array<int, array<string, mixed>>
     */
    public function buildDocumentTemplateComponents(
        string $documentUrl,
        string $filename,
        array $bodyParameters = [],
    ): array {
        $components = [
            [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'document',
                        'document' => [
                            'link' => $documentUrl,
                            'filename' => $filename,
                        ],
                    ],
                ],
            ],
        ];

        if ($bodyParameters !== []) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(
                    fn (string $text): array => [
                        'type' => 'text',
                        'text' => $text,
                    ],
                    array_values($bodyParameters)
                ),
            ];
        }

        return $components;
    }
}
