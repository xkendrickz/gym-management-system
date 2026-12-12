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
        // Lockout length in seconds
        'login_decay_seconds' => (int) env('GYM_LOGIN_DECAY_SECONDS', 60),
        // Token lifetime in days, per client
        'token_days' => [
            'web'    => (int) env('GYM_WEB_TOKEN_DAYS', 7),
            'mobile' => (int) env('GYM_MOBILE_TOKEN_DAYS', 30),
        ],
        'password_min' => 8,
    ],

];
