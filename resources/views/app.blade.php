<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Runtime settings read by resources/js/config.js --}}
        <meta name="app-name" content="{{ config('app.name') }}">
        <meta name="mail-inbox-enabled" content="{{ config('mailer.inbox_enabled') ? 'true' : 'false' }}">
        <title>{{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div id="app"></div>
    </body>
</html>
