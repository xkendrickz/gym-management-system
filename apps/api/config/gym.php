<?php

/*
|--------------------------------------------------------------------------
| Gym business rules
|--------------------------------------------------------------------------
|
| Values the gym may change. Code reads them from here instead of keeping
| its own copies.
|
*/

return [

    // Create the demo admin, mo and kasir accounts when seeding
    'seed_demo' => (bool) env('SEED_DEMO', false),

    'auth' => [
        // Failed logins allowed per username and IP before a lockout
        'max_login_attempts' => (int) env('GYM_MAX_LOGIN_ATTEMPTS', 5),
        // Failed logins allowed per IP, over all usernames
        'max_login_attempts_per_ip' => (int) env('GYM_MAX_LOGIN_ATTEMPTS_PER_IP', 20),
        // Lockout length in seconds
        'login_decay_seconds' => (int) env('GYM_LOGIN_DECAY_SECONDS', 60),
        // Token lifetime in days, per client
        'token_days' => [
            'web'    => (int) env('GYM_WEB_TOKEN_DAYS', 7),
            'mobile' => (int) env('GYM_MOBILE_TOKEN_DAYS', 30),
        ],
        'password_min' => 8,
    ],

    'membership' => [
        // Aktivasi price in rupiah and the length of one membership period
        'price'  => 3000000,
        'months' => 12,
    ],

    'deposit_reguler' => [
        // Rp 300.000 bonus for each full Rp 3.000.000 topped up, when the
        // balance before the top-up is at least Rp 500.000 (BR-06)
        'bonus_step'        => 3000000,
        'bonus_per_step'    => 300000,
        'bonus_min_balance' => 500000,
    ],

    'paket' => [
        // Sessions paid => sessions given (BR-08)
        'sessions' => [5 => 6, 10 => 13],
        // A package is valid for one month and one day from purchase
        'valid_months' => 1,
        'valid_days'   => 1,
    ],

    'gym' => [
        'capacity' => 10,
        // Start of each 2-hour slot (BR-11)
        'slots' => ['07:00:00', '09:00:00', '11:00:00', '13:00:00', '15:00:00', '17:00:00', '19:00:00'],
        // Length of a slot in minutes: until then the kasir can book a walk-in
        'slot_duration' => 120,
    ],

    'kelas' => [
        'capacity' => 10,
        // Length of a class in minutes, to find classes that overlap
        'duration' => 60,
        // Earliest and latest start of a class
        'first_start' => '06:00',
        'last_start'  => '21:00',
    ],

    'booking' => [
        // Members can book the gym and classes up to this many days ahead (Q-4)
        'days_ahead' => 7,
        // A class booking can also be cancelled this many minutes after it was
        // made, until the class starts (BR-14)
        'cancel_grace_minutes' => 10,
    ],

    'presensi' => [
        // The MO can record attendance that was missed up to this many days
        // after the class
        'susulan_hari' => 2,
        // "Mulai sekarang" opens this many minutes before the class
        'mulai_awal_menit' => 30,
    ],

    'expiring' => [
        // The kasir's list shows memberships and packages that end within
        // this many days, and those that ended in the last lookback_days
        'days'          => 7,
        'lookback_days' => 30,
    ],

    'input' => [
        // Largest amount accepted for a tarif or a top-up, in rupiah
        'max_amount' => 1000000000,
        // Youngest age accepted, which catches mistyped birth dates
        'min_age_member' => 5,
        'min_age_staff'  => 17,
    ],

];
