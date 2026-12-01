<?php

declare(strict_types=1);

use App\Mail\Drivers\LocalMailCatcher;

return [

    /*
    |--------------------------------------------------------------------------
    | Active driver
    |--------------------------------------------------------------------------
    |
    | The key (from "drivers" below) of the transport that sits behind
    | App\Contracts\Mail\MailerInterface. Application code never references a
    | driver directly, so switching mail libraries is a config change.
    |
    */

    'driver' => env('MAILER_DRIVER', 'local_catcher'),

    /*
    |--------------------------------------------------------------------------
    | Registered drivers
    |--------------------------------------------------------------------------
    |
    | Each value must implement App\Contracts\Mail\MailTransportInterface.
    | To add a real mail library: write a new class in app/Mail/Drivers,
    | register it here, and set MAILER_DRIVER to its key.
    |
    */

    'drivers' => [
        'local_catcher' => LocalMailCatcher::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default sender
    |--------------------------------------------------------------------------
    |
    | Applied to any message that does not set its own "from" address.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@icaal.local'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'ICAAL')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Local mail inbox
    |--------------------------------------------------------------------------
    |
    | The /inbox page and /api/mail/inbox endpoints show caught emails,
    | including password reset links. They are switched off in production.
    |
    */

    'inbox_enabled' => (bool) env('MAIL_INBOX_ENABLED', env('APP_ENV', 'production') !== 'production'),

];
