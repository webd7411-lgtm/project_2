<?php

return [

    /*
    |--------------------------------------------------------------------------
    | E-Commerce Storefront Switch
    |--------------------------------------------------------------------------
    |
    | Master switch for the whole storefront + e-commerce management layer.
    | Set ECOM_ENABLED=false in the .env file to hide the website completely.
    |
    */

    'enabled' => env('ECOM_ENABLED', true),

];
