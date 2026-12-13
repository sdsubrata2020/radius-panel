<?php

return [
    /*
    | Which gateway talks to the routers:
    |   routeros - real MikroTik RouterOS API (default)
    |   fake     - in-memory simulator (tests / demos)
    */
    'driver' => env('MIKROTIK_DRIVER', 'routeros'),

    // Socket timeout (seconds) for connecting to and reading from a router.
    'timeout' => (int) env('MIKROTIK_TIMEOUT', 5),
];
