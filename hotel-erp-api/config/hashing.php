<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | This is the default hash driver used by the application for hashing
    | passwords and other sensitive data. `bcrypt` is the default in
    | Laravel; it's tunable via the `bcrypt` options below.
    |
    */

    'driver' => env('HASH_DRIVER', 'bcrypt'),

    /*
    |--------------------------------------------------------------------------
    | Bcrypt Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the cost factor used by the Bcrypt algorithm.
    | The cost factor is used to determine the amount of time it takes to
    | hash a single password. The higher the cost, the longer it takes.
    |
    | In test environments we drop the cost to 4 to keep the suite snappy.
    |
    */

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        'verify' => true,
        'limit' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Argon Options
    |--------------------------------------------------------------------------
    |
    | Argon2id is reserved for the highest-security contexts (Module 4
    | platform admin). The defaults are conservative.
    |
    */

    'argon' => [
        'memory' => 65536,
        'threads' => 1,
        'time' => 4,
        'verify' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rehash On Login
    |--------------------------------------------------------------------------
    |
    | When a user logs in, their password hash is rehashed if the stored
    | factor is below the configured rounds. This lets us tune rounds
    | upwards over the lifetime of the system without forcing a logout.
    |
    */

    'rehash_on_login' => true,

];
