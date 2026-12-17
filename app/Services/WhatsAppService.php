<?php

namespace App\Services;

use App\Support\Params;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Meta WhatsApp Cloud API sender with graceful log fallback.
 *
 * When WhatsApp is disabled or credentials are missing, messages are written
 * to the application log instead of failing the surrounding workflow.
 */
class WhatsAppService
{
    public function isEnabled(): bool
    {
        return Params::bool('notifications.whatsapp.enabled', false);
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && trim(Params::string('notifications.whatsapp.phone_number_id', '')) !== ''
            && trim(Params::string('notifications.whatsapp.access_token', '')) !== '';
    }

    public function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (! is_string($digits) || $digits === '') {
            return null;
        }

        $countryCode = preg_replace('/\D+/', '', Params::string('notifications.whatsapp.default_country_code', '212'));
        if (! is_string($countryCode) || $countryCode === '') {
            $countryCode = '212';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = $countryCode.substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $digits = $countryCode.$digits;
        }

        return $digits !== '' ? $digits : null;
    }

    /**
     * Send a WhatsApp message. Returns true when delivered via API or handled
     * by the log fallback, false on invalid input or transport failure.
     *
     * @param  array<int, string>  $templateParameters
     */
    public function send(string $phone, string $message, array $templateParameters = []): bool
    {
        $recipient = $this->normalizePhone($phone);
        if ($recipient === null) {
            Log::info('[WhatsApp] Numéro invalide, message ignoré.', [
                'phone' => $phone,
                'message' => $message,
            ]);

            return false;
        }

        if (! $this->isConfigured()) {
            Log::info('[WhatsApp] Mode simulation (non configuré).', [
                'to' => $recipient,
                'message' => $message,
            ]);

            return true;
        }

        $token = trim(Params::string('notifications.whatsapp.access_token', ''));
        $phoneNumberId = trim(Params::string('notifications.whatsapp.phone_number_id', ''));
        $version = trim(Params::string('notifications.whatsapp.api_version', 'v20.0')) ?: 'v20.0';
        $url = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

        try {
            $response = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->post($url, $this->buildPayload($recipient, $message, $templateParameters));

            if ($response->failed()) {
                Log::warning('[WhatsApp] Échec de l\'envoi.', [
                    'to' => $recipient,
                    'status' => $response->status(),
                    'response' => $response->json() ?? $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp] Erreur lors de l\'envoi.', [
                'to' => $recipient,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /** @param array<int, string> $templateParameters */
    protected function buildPayload(string $recipient, string $message, array $templateParameters): array
    {
        $templateName = trim(Params::string('notifications.whatsapp.template_name', ''));

        if ($templateName !== '') {
            $language = trim(Params::string('notifications.whatsapp.template_language', 'fr')) ?: 'fr';
            $parameters = $templateParameters !== [] ? array_values($templateParameters) : [$message];

            return [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $recipient,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => $language],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => array_map(
                                fn ($value) => ['type' => 'text', 'text' => (string) $value],
                                $parameters
                            ),
                        ],
                    ],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $message,
            ],
        ];
    }
}
