<?php

namespace App\Console\Commands;

use App\Domains\Members\Models\User;
use App\Domains\Subscriptions\Models\Subscriber;
use Illuminate\Console\Command;

class ExtendSubscription extends Command
{
    protected $signature = 'subscriptions:extend
        {member : Phone of the member, as registered, or their id (members with a passkey may have no phone)}
        {--days= : Days to add (default: subscriptions.duration_days)}';

    protected $description = 'Renews the subscription of the member with this phone (or id): adds the days from the current expiry, or from now if it already expired.';

    public function handle(): int
    {
        $user = User::findByPhoneOrId($this->argument('member'));
        if ($user === null) {
            $this->error("No member with phone or id {$this->argument('member')}.");

            return self::FAILURE;
        }

        $days = $this->option('days');
        $isInvalidDays = $days !== null && (! ctype_digit((string) $days) || (int) $days === 0);
        if ($isInvalidDays) {
            $this->error('--days must be a positive number.');

            return self::FAILURE;
        }

        $subscriber = Subscriber::forUser($user);
        $subscriber->extend($days === null ? null : (int) $days);

        $this->info("Subscription of {$user->displayName()} now expires on {$subscriber->expires_at->format('d/m/Y H:i')}.");

        return self::SUCCESS;
    }
}
