<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SmsGateway
{
    /**
     * Send one SMS. Uses SMSlenz when its credentials are configured, otherwise the legacy notify.lk account.
     *
     * @return array{ok: bool, gateway: string, status: int, body: string}
     */
    public static function send(string $to, string $message): array
    {
        $digits = preg_replace('/\D/', '', $to);
        // TLS verification is skipped only on local dev boxes that lack a CA bundle.
        $http = Http::withOptions(['verify' => ! app()->isLocal()])->timeout(20);

        if (filled(config('services.smslenz.user_id')) && filled(config('services.smslenz.api_key'))) {
            $response = $http->post(rtrim(config('services.smslenz.base_url'), '/').'/send-sms', [
                'user_id' => config('services.smslenz.user_id'),
                'api_key' => config('services.smslenz.api_key'),
                'sender_id' => config('services.smslenz.sender_id'),
                'contact' => '+'.$digits,
                'message' => $message,
            ]);

            return ['ok' => $response->successful() && $response->json('success') === true, 'gateway' => 'smslenz', 'status' => $response->status(), 'body' => $response->body()];
        }

        $response = $http->post('https://app.notify.lk/api/v1/send', [
            'user_id' => config('services.notify_lk.user_id'),
            'api_key' => config('services.notify_lk.api_key'),
            'sender_id' => config('services.notify_lk.service_id'),
            'to' => $digits,
            'message' => $message,
        ]);

        return ['ok' => $response->successful() && $response->json('status') === 'success', 'gateway' => 'notify.lk', 'status' => $response->status(), 'body' => $response->body()];
    }
}
