<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CORS
|--------------------------------------------------------------------------
|
| SPA stoi pod innym portem niz API, wiec przegladarka traktuje ja jako
| inne zrodlo. Publikujemy ten plik zamiast polegac na domyslce frameworka,
| zeby lista dozwolonych adresow byla widoczna w repozytorium.
|
| Tokeny JWT jada w naglowku Authorization, nie w ciasteczku, dlatego
| supports_credentials zostaje wylaczone.
|
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_filter([
        env('FRONTEND_URL', 'http://localhost:4200'),
        'http://localhost:4200',
        'http://127.0.0.1:4200',
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    // Paginacja i limity zapytan - frontend musi widziec te naglowki.
    'exposed_headers' => ['X-Total-Count'],

    'max_age' => 0,

    'supports_credentials' => false,

];
