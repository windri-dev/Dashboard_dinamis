<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Super Admin Role Identifier
    |--------------------------------------------------------------------------
    |
    | This value is used to identify the super admin role in the system.
    | Instead of hardcoding role IDs, we use a slug-based approach.
    |
    */
    'super_admin_slug' => env('SUPER_ADMIN_SLUG', 'superadmin'),
];
