<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Candidat master access
    |--------------------------------------------------------------------------
    |
    | The master password allows staff/developers to log into an existing
    | candidat account using the candidat e-mail/login. Either a plain
    | password or a bcrypt hash can be configured via the environment.
    | Reading through config() keeps the feature working with config:cache.
    |
    */

    'master_password' => env('CANDIDAT_MASTER_PASSWORD'),

    'master_password_hash' => env('CANDIDAT_MASTER_PASSWORD_HASH'),
];
