<?php

return [

    /*
     * Cuenta que crea `php artisan db:seed`. Si no se define la contraseña, en
     * producción se genera una al azar y se muestra una sola vez en la terminal.
     */
    'admin' => [
        'email' => env('SICE_ADMIN_EMAIL', 'admin@sice.test'),
        'password' => env('SICE_ADMIN_PASSWORD'),
    ],

];
