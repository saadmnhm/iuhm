<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin master access
    |--------------------------------------------------------------------------
    |
    | The master password allows staff/developers to log into an existing admin
    | account using the admin e-mail. Either a plain password or a bcrypt hash
    | can be configured via the environment. Reading through config() keeps the
    | feature working with config:cache.
    |
    */

    'master_password' => env('ADMIN_MASTER_PASSWORD'),

    'master_password_hash' => env('ADMIN_MASTER_PASSWORD_HASH'),
];
