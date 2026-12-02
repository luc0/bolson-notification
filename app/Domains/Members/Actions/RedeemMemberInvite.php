<?php

namespace App\Domains\Members\Actions;

use App\Domains\Members\Models\MemberInvite;
use App\Domains\Members\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Signs up the member of an invite (ADR-007): with a password (RegisterMember) or a passkey
 * (RegisterMemberWithPasskey), passed as $register. The invite is locked and marked used in
 * the same transaction, so it creates one member at most; if registering fails it stays usable.
 */
class RedeemMemberInvite
{
    /**
     * @param  Closure(string $alias): User  $register
     *
     * @throws ValidationException when the invite was already used or expired.
     */
    public function handle(string $token, Closure $register): User
    {
        return DB::transaction(function () use ($token, $register) {
            // Locked and read again here: two requests with the same link can't both get past this.
            $invite = MemberInvite::usable()->withToken($token)->lockForUpdate()->first();

            throw_if($invite === null, self::unusable());

            $user = $register($invite->alias);
            $invite->update(['used_at' => now(), 'user_id' => $user->id]);

            return $user;
        });
    }

    public static function unusable(): ValidationException
    {
        return ValidationException::withMessages(['invite' => 'Esta invitación ya se usó o se venció. Pedile otra a quien te la mandó.']);
    }
}
