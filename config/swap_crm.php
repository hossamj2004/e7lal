<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Secret URL path prefix
    |--------------------------------------------------------------------------
    |
    | All Swap CRM routes are mounted under this hard-to-guess path. There is
    | intentionally no login — knowledge of the URL is the access control.
    | Override via SWAP_CRM_SECRET_PATH in .env after deploy if needed.
    |
    */
    'secret_path' => env(
        'SWAP_CRM_SECRET_PATH',
        'crm-x9k4m2p7q8r5v3w6n1b4t8z2h7c5'
    ),

    /*
    |--------------------------------------------------------------------------
    | Daily outreach soft cap
    |--------------------------------------------------------------------------
    |
    | Counts today's new → contacted stage transitions shown in the CRM header.
    |
    */
    'daily_outreach_cap' => (int) env('SWAP_CRM_DAILY_OUTREACH_CAP', 30),

];
