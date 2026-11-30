<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SmsGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendListingReminderSms extends Command
{
    protected $signature = 'sms:listing-reminders
                            {--dry-run : List recipients and messages without sending anything}
                            {--limit= : Send to at most this many phone numbers}
                            {--phone= : Only send to this phone number (for a test run)}';

    protected $description = 'Monthly SMS telling customers their staff-posted ads are live and how to remove them';

    // A number is not messaged again inside this window, so a re-run in the same month is safe.
    private const DAYS_BETWEEN_REMINDERS = 25;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $onlyPhone = $this->option('phone') ? $this->mobile($this->option('phone')) : null;

        // Customers with at least one active ad that staff posted for them.
        $staffPosted = fn ($query) => $query->where('status', 'active')
            ->whereNotNull('created_by_id')->whereColumn('created_by_id', '!=', 'user_id');

        $owners = User::where('role', '!=', 'admin')->where('is_blocked', false)
            ->whereNotNull('phone')->where('phone', '!=', '')
            ->whereHas('properties', $staffPosted)
            ->withCount(['properties as reminder_ads_count' => $staffPosted])
            ->orderBy('id')->get(['id', 'name', 'phone', 'listing_reminder_sent_at']);

        // Several accounts can share one number; that customer gets a single SMS covering all their ads.
        $byPhone = $owners->groupBy(fn (User $user) => $this->mobile($user->phone));
        $invalid = $byPhone->pull('', collect())->count();
        if ($onlyPhone !== null) {
            $byPhone = $byPhone->only([$onlyPhone]);
        }

        $cutoff = now()->subDays(self::DAYS_BETWEEN_REMINDERS);
        $sent = $failed = $recent = 0;

        foreach ($byPhone as $mobile => $accounts) {
            if ($accounts->contains(fn (User $user) => $user->listing_reminder_sent_at && $user->listing_reminder_sent_at->gt($cutoff))) {
                $recent++;

                continue;
            }
            if ($limit !== null && ($sent + $failed) >= $limit) {
                break;
            }

            $to = '94'.$mobile;
            $message = $this->message((int) $accounts->sum('reminder_ads_count'));

            if ($dryRun) {
                $this->line("{$to} | accounts: {$accounts->pluck('id')->implode(',')} | {$message}");
                $sent++;

                continue;
            }

            try {
                $sms = SmsGateway::send($to, $message);
            } catch (\Throwable $e) {
                $sms = ['ok' => false, 'gateway' => 'error', 'status' => 0, 'body' => $e->getMessage()];
            }

            if ($sms['ok']) {
                $sent++;
                DB::table('users')->whereIn('id', $accounts->pluck('id'))->update(['listing_reminder_sent_at' => now()]);
            } else {
                $failed++;
                Log::error('Listing reminder SMS failed', ['to' => $to, 'gateway' => $sms['gateway'], 'status' => $sms['status'], 'body' => $sms['body']]);
            }

            // Short pause to respect gateway rate limits.
            usleep(100000);
        }

        $summary = ($dryRun ? 'DRY RUN, nothing sent. Would send: ' : 'Sent: ').$sent
            .", failed: {$failed}, skipped (messaged in the last ".self::DAYS_BETWEEN_REMINDERS." days): {$recent}, accounts without a valid mobile number: {$invalid}";
        $this->info($summary);
        if (! $dryRun) {
            Log::info('Listing reminder SMS run finished', compact('sent', 'failed', 'recent', 'invalid'));
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    // Sri Lankan mobile as its nine significant digits (7XXXXXXXX), or '' when the number cannot receive SMS.
    private function mobile(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone ?? '');
        $digits = preg_replace('/^(0094|94|0)/', '', $digits);

        return preg_match('/^7\d{8}$/', $digits) ? $digits : '';
    }

    private function message(int $ads): string
    {
        $site = preg_replace('#^https?://#', '', rtrim(config('app.frontend_url'), '/'));

        return $ads > 1
            ? "GreenBrickz: You have {$ads} property ads on {$site}. To remove any, log in at {$site}/signin with this number. To keep them, ignore this SMS."
            : "GreenBrickz: Your property ad is live on {$site}. To remove it, log in at {$site}/signin with this number. To keep it, ignore this SMS.";
    }
}
