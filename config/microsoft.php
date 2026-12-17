<?php

declare(strict_types=1);

/**
 * Configuratie voor emeq/microsoft-api.
 */
return [

    /*
     * Microsoft identity platform v2. `/authorize` en `/token` hangen hierachter.
     * Tenant `organizations`: alleen werk- en schoolaccounts, elke tenant.
     */
    'auth_base_url' => env('MICROSOFT_AUTH_BASE_URL', 'https://login.microsoftonline.com/organizations/oauth2/v2.0'),

    /*
     * Microsoft Graph v1.0. Resource-paden (`/me/messages`, …) hangen hierachter.
     * Een `@odata.nextLink` moet met deze base + `/` beginnen.
     */
    'graph_base_url' => 'https://graph.microsoft.com/v1.0',

    'cache' => [
        /*
         * Cache-store voor de refresh-lock (Cache::lock). MOET een atomic-lock-
         * driver zijn (redis/database/memcached/dynamodb/array). Null = default store.
         */
        'lock_store' => env('MICROSOFT_LOCK_STORE'),

        'lock_prefix' => 'microsoft_refresh_',

        'lock_wait' => 8,

        'lock_ttl' => 10,

        /*
         * Seconden vóór de echte expiry waarop we al refreshen. Microsoft staat
         * een refresh vóór expiry toe (anders dan Exact).
         */
        'ttl_safety_margin' => 300,
    ],

    'token' => [
        'store_prefix' => 'microsoft_token_',

        /*
         * TTL van de CacheTokenStore-entry. De bundle bevat het langlevende
         * refresh-token, dus veel langer dan de access-TTL (~1 uur).
         */
        'store_ttl' => env('MICROSOFT_TOKEN_STORE_TTL', 7776000),
    ],

    'http' => [
        'timeout' => 30,

        /*
         * Alleen niet-POST requests worden geretryd: sendMail opnieuw sturen
         * verstuurt de mail dubbel.
         */
        'retry' => [
            'times' => 3,
            'sleep' => 1000,
            'on' => [429, 500, 502, 503, 504],
        ],
    ],

];
