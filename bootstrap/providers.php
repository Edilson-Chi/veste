<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

// Service providers loaded when the app starts.
return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
];
