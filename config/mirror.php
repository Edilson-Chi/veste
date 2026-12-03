<?php

/*
 * Mirror settings (VSEPG6-84, VSEPG6-85).
 *
 * bg remover: Mirror shows each piece as a cut-out made by the free rembg
 * service in services/rembg. If the service is off, Mirror shows the
 * original photo instead.
 */
return [

    'rembg' => [
        'url' => env('MIRROR_REMBG_URL', 'http://127.0.0.1:7000'),

        // Seconds to wait for one cut-out. The first photo after start-up is the slowest.
        'timeout' => (int) env('MIRROR_REMBG_TIMEOUT', 60),
    ],

];
