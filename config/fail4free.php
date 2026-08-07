<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Erster Admin
    |--------------------------------------------------------------------------
    |
    | Wird nur von AdminUserSeeder gelesen, um den allerersten Account
    | anzulegen (Henne-Ei-Problem: Registrierung läuft nur per Invite).
    |
    */

    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),

];
