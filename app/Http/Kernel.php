<?php

namespace App\Http;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TransformsRequest;
use Illuminate\Foundation\Http\Middleware\TrustProxies;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * Global middleware (runs on ALL routes)
     */
    protected $middleware = [
        // DO NOT put AuthMiddleware here ❌
        TrustProxies::class,
        HandleCors::class,
        PreventRequestsDuringMaintenance::class,
        TrimStrings::class,
    ];

    /**
     * Middleware groups
     */
    protected $middlewareGroups = [
        'web' => [
            // Web sessions & cookies
            \Illuminate\Session\Middleware\StartSession::class,
            ValidateCsrfToken::class,
            SubstituteBindings::class,
        ],

        'api' => [
            // API rate limits
            ThrottleRequests::class . ':api',
            SubstituteBindings::class,

            // DO NOT add auth middleware here ❌
            // You must manually apply `auth:sanctum` in routes/api.php
        ],
    ];

    /**
     * Route middleware (only used when applied manually)
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\AuthMiddleware::class, // your custom auth
        'role' => \App\Http\Middleware\RoleMiddleware::class, // role check

        // Optional: use default Laravel sanitizers
        'bindings' => SubstituteBindings::class,
    ];
}