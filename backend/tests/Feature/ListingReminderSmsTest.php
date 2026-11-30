<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ListingReminderSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.smslenz' => ['base_url' => 'https://smslenz.lk/api', 'user_id' => '12', 'api_key' => 'key', 'sender_id' => 'GreenBrickz'], 'app.frontend_url' => 'https://greenbrickz.com']);
        Http::fake(['smslenz.lk/*' => Http::response(['success' => true])]);
    }

    private function ad(User $owner, ?User $staff, string $status = 'active'): void
    {
        $owner->properties()->create(['title' => 'House', 'price' => 100, 'address' => '1 Main Street', 'suburb' => 'Colombo', 'state' => 'Western', 'postcode' => '10000', 'property_type' => 'house', 'description' => 'House for sale', 'agent_name' => $owner->name, 'agency_name' => $owner->name, 'status' => $status, 'created_by_id' => $staff?->id]);
    }

    public function test_one_sms_per_phone_for_customers_with_staff_posted_active_ads(): void
    {
        $staff = User::factory()->create(['role' => 'admin', 'phone' => '0700000000']);
        $single = User::factory()->create(['role' => 'seller', 'phone' => '0771111111']);
        $this->ad($single, $staff);
        // Two accounts on one number, three ads in total: one SMS.
        $first = User::factory()->create(['role' => 'seller', 'phone' => '0772222222']);
        $second = User::factory()->create(['role' => 'seller', 'phone' => '+94 77 222 2222']);
        $this->ad($first, $staff);
        $this->ad($second, $staff);
        $this->ad($second, $staff);
        // Not messaged: posted their own ad, inactive ad, landline, blocked.
        $self = User::factory()->create(['role' => 'seller', 'phone' => '0773333333']);
        $this->ad($self, null);
        $inactive = User::factory()->create(['role' => 'seller', 'phone' => '0774444444']);
        $this->ad($inactive, $staff, 'inactive');
        $landline = User::factory()->create(['role' => 'seller', 'phone' => '0112345678']);
        $this->ad($landline, $staff);
        $blocked = User::factory()->create(['role' => 'seller', 'phone' => '0775555555', 'is_blocked' => true]);
        $this->ad($blocked, $staff);

        $this->artisan('sms:listing-reminders')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request['contact'] === '+94771111111' && str_contains($request['message'], 'Your property ad is live on greenbrickz.com'));
        Http::assertSent(fn (Request $request) => $request['contact'] === '+94772222222' && str_contains($request['message'], 'You have 3 property ads'));
        $this->assertNotNull($second->fresh()->listing_reminder_sent_at);

        // A second run in the same month sends nothing.
        $this->artisan('sms:listing-reminders')->assertSuccessful();
        Http::assertSentCount(2);
    }

    public function test_dry_run_sends_nothing_and_failures_are_retried_next_run(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller', 'phone' => '0771111111']);
        $this->ad($seller, $staff);

        $this->artisan('sms:listing-reminders --dry-run')->expectsOutputToContain('DRY RUN')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertNull($seller->fresh()->listing_reminder_sent_at);

        Http::swap(new Factory);
        Http::fake(['smslenz.lk/*' => Http::response(['success' => false, 'message' => 'Insufficient credit'])]);
        $this->artisan('sms:listing-reminders')->assertFailed();
        $this->assertNull($seller->fresh()->listing_reminder_sent_at);
    }

    public function test_messages_fit_in_a_single_sms(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller', 'phone' => '0771111111']);
        foreach (range(1, 12) as $i) {
            $this->ad($seller, $staff);
        }
        $this->artisan('sms:listing-reminders')->assertSuccessful();
        Http::assertSent(fn (Request $request) => strlen($request['message']) <= 160 && mb_check_encoding($request['message'], 'ASCII'));
    }
}
