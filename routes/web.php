<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// The Vue single-page app handles every non-API URL; Vue Router takes over
// in the browser.
Route::view('/{any?}', 'app')->where('any', '^(?!api(?:/|$)|up$).*$');
