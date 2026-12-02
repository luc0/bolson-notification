<?php

namespace App\Console\Commands;

use App\Domains\Members\Models\MemberInvite;
use Illuminate\Console\Command;

class InviteMember extends Command
{
    protected $signature = 'members:invite';

    protected $description = 'Creates a single-use link to sign someone up (with a passkey or with a password) and prints it with the alias the member will get.';

    public function handle(): int
    {
        [$invite, $token] = MemberInvite::issue();

        $this->info("Invite for {$invite->alias} (single use, expires {$invite->expires_at->format('Y-m-d H:i')}):");
        $this->line(route('invites.show', $token));

        return self::SUCCESS;
    }
}
