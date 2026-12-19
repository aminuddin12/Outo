<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Tag Manager Container ID
    |--------------------------------------------------------------------------
    |
    | Set to null or empty to disable GTM injection.
    |
    */

    'container_id' => env('GTM_CONTAINER_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | GTM Environment
    |--------------------------------------------------------------------------
    */

    'environment' => env('GTM_ENVIRONMENT', ''),

    /*
    |--------------------------------------------------------------------------
    | Data Layer Name
    |--------------------------------------------------------------------------
    */

    'data_layer_name' => 'dataLayer',

    /*
    |--------------------------------------------------------------------------
    | Inject GTM into Public Pages
    |--------------------------------------------------------------------------
    |
    | When true, GTM container script is injected into public page responses.
    |
    */

    'inject_public' => env('GTM_INJECT_PUBLIC', true),

];
