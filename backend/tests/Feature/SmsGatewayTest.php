<?php

namespace Tests\Feature;

use App\Services\SmsGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsGatewayTest extends TestCase
{
    public function test_smslenz_is_used_when_configured(): void
    {
        config(['services.smslenz' => ['base_url' => 'https://smslenz.lk/api', 'user_id' => '12', 'api_key' => 'key', 'sender_id' => 'GreenBrickz']]);
        Http::fake(['smslenz.lk/*' => Http::response(['success' => true, 'data' => ['status' => 'success']])]);

        $this->assertTrue(SmsGateway::send('94771234567', 'Hello')['ok']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://smslenz.lk/api/send-sms'
            && $request['contact'] === '+94771234567' && $request['sender_id'] === 'GreenBrickz' && $request['message'] === 'Hello');
    }

    public function test_smslenz_error_response_is_reported_as_failure(): void
    {
        config(['services.smslenz' => ['base_url' => 'https://smslenz.lk/api', 'user_id' => '12', 'api_key' => 'key', 'sender_id' => 'GreenBrickz']]);
        Http::fake(['smslenz.lk/*' => Http::response(['success' => false, 'message' => 'Invalid sender ID'])]);

        $result = SmsGateway::send('94771234567', 'Hello');
        $this->assertFalse($result['ok']);
        $this->assertSame('smslenz', $result['gateway']);
    }

    public function test_notify_lk_is_the_fallback_without_smslenz_credentials(): void
    {
        config(['services.smslenz.user_id' => null, 'services.smslenz.api_key' => null]);
        Http::fake(['app.notify.lk/*' => Http::response(['status' => 'success'])]);

        $this->assertSame('notify.lk', SmsGateway::send('+94 77 123 4567', 'Hello')['gateway']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://app.notify.lk/api/v1/send' && $request['to'] === '94771234567');
    }
}
