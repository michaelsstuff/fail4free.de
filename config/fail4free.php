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

    /*
    |--------------------------------------------------------------------------
    | Deploy-Route
    |--------------------------------------------------------------------------
    |
    | Ohne SSH gibt es keinen anderen Weg, migrate/config:cache nach einem
    | Upload auszulösen. Die Route /__deploy/{key} registriert sich in
    | routes/web.php nur, wenn hier ein Wert steht.
    |
    */

    'deploy_key' => env('DEPLOY_KEY'),

];
