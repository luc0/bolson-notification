<?php

return [
    // Password of the members the admin registers from the Telegram bot (/registrar <phone>).
    // They should change it from the profile.
    'initial_password' => env('MEMBER_INITIAL_PASSWORD', '12345'),

    // Days an invite link (members:invite) can be used before it expires.
    'invite_days' => (int) env('MEMBER_INVITE_DAYS', 7),
];
