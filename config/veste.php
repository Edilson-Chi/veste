<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email verification gate
    |--------------------------------------------------------------------------
    |
    | While no SMTP provider is connected, verification emails only reach the
    | log, so requiring them would lock every new user out. Registration still
    | sends the verification email (to the log); this flag only controls whether
    | the `verified` route middleware blocks unverified users. Set
    | REQUIRE_EMAIL_VERIFICATION=true once real mail delivery works.
    |
    */

    'require_email_verification' => (bool) env('REQUIRE_EMAIL_VERIFICATION', false),

    /*
    |--------------------------------------------------------------------------
    | Login protection (FR010-LS010)
    |--------------------------------------------------------------------------
    |
    | After this many consecutive failed logins for the same email and IP, the
    | account is locked for the given number of minutes.
    |
    */

    'login_max_attempts' => 5,

    'login_lockout_minutes' => 15,

    /*
    |--------------------------------------------------------------------------
    | "Keep me logged in" (FR008-LS008)
    |--------------------------------------------------------------------------
    |
    | Laravel's default remember cookie lasts about five years. Cap it so a
    | forgotten device does not stay signed in indefinitely.
    |
    */

    'remember_days' => (int) env('REMEMBER_ME_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Clothing photo uploads (VSEPG6-82)
    |--------------------------------------------------------------------------
    |
    | JPG or PNG up to 10 MB. The Add page reads the same limit for its
    | in-browser check, so both sides always agree. PHP's own
    | upload_max_filesize and post_max_size must be at least this large.
    |
    */

    'upload_max_kilobytes' => 10 * 1024,

    /*
    |--------------------------------------------------------------------------
    | Reserved usernames
    |--------------------------------------------------------------------------
    |
    | Handles that must not be claimable because they collide with routes,
    | system roles or the brand.
    |
    */

    'reserved_usernames' => [
        'admin', 'administrator', 'root', 'support', 'help', 'staff', 'system',
        'veste', 'team', 'official', 'api', 'www', 'mail', 'null', 'undefined',
        'login', 'logout', 'signup', 'register', 'settings', 'closet', 'mirror',
        'add', 'calendar', 'profile', 'terms', 'privacy', 'dashboard',
    ],

];
