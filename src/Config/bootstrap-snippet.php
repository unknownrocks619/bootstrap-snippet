<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    | The URL prefix for all snippet builder routes.
    | Access the builder at: /your-prefix
    */
    'prefix' => 'snippet-builder',

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    | Middleware applied to all builder routes.
    | Default is ['web'] (no auth). Add 'auth' or a custom middleware here.
    | Example: ['web', 'auth']
    */
    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    */
    'upload_disk' => 'public',
    'upload_path' => 'snippet-uploads',

    /*
    |--------------------------------------------------------------------------
    | Database Table Prefix
    |--------------------------------------------------------------------------
    | Optional prefix prepended to all package table names.
    | If set to "test", tables become:
    |   test_bsnippet_component_bsc
    |   test_bsnippet_layout_bsl
    |   test_bsnippet_snippetable_bss
    |
    | Leave empty (default) for no prefix.
    | Note: change this BEFORE running migrations.
    */
    'db_prefix' => '',

    /*
    |--------------------------------------------------------------------------
    | Auth / Admin Configuration
    |--------------------------------------------------------------------------
    | When auth.enabled = true, the builder checks if the current user is
    | authenticated using the specified guard.
    |
    | - Authenticated users see BOTH draft and published components (drafts shown
    |   with a distinct visual separator / badge).
    | - Guests / unauthenticated users see only published components.
    |
    | Set auth.middleware in the 'middleware' array above to protect the builder
    | routes entirely (recommended for production).
    */
    'auth' => [
        'enabled'    => false,   // Set true to enable auth-based draft visibility
        'guard'      => 'web',   // Auth guard to check (web, api, admin, etc.)
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Component Settings
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'layout_type' => 'container',   // container | container-fluid
        'status'      => 'draft',
        'bg_color'    => '',
    ],

];
