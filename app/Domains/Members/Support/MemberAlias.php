<?php

namespace App\Domains\Members\Support;

use Illuminate\Support\Facades\DB;

/**
 * Anonymous alias of a member ("Coihue 4821"): a plant or bird of the Comarca and 4 digits.
 * It names the passkey in the authenticator (keychain, password manager) and identifies the
 * account for support; it's not personal data. Only the profile shows it, read-only (and the invite page,
 * where it's the username to sign in with a password).
 */
class MemberAlias
{
    /** Without ñ, so it's easy to type in a command. */
    private const WORDS = [
        'Amancay', 'Arrayán', 'Bandurria', 'Calafate', 'Cauquén', 'Chilco', 'Chucao', 'Ciprés',
        'Coihue', 'Huala', 'Huemul', 'Lenga', 'Luma', 'Maitén', 'Maqui', 'Mutisia', 'Notro',
        'Pudú', 'Radal', 'Retamo', 'Tero', 'Zorzal',
    ];

    public static function generate(): string
    {
        do {
            $alias = self::WORDS[array_rand(self::WORDS)].' '.random_int(1000, 9999);
        } while (DB::table('users')->where('name', $alias)->exists());

        return $alias;
    }
}
