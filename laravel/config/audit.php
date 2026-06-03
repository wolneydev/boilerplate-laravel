<?php

use App\Models\AuditLog;

return [

    'enabled' => env('AUDIT_ENABLED', true),

    'queue' => env('AUDIT_QUEUE', false),

    'connection' => env('AUDIT_QUEUE_CONNECTION'),

    'models_path' => app_path('Models'),

    /*
    |--------------------------------------------------------------------------
    | Model discovery
    |--------------------------------------------------------------------------
    |
    | all   — every model under models_path (minus exclusions)
    | trait — only models using App\Audit\Concerns\Auditable
    | list  — only models listed in auditable_models
    |
    */
    'discovery_strategy' => env('AUDIT_DISCOVERY_STRATEGY', 'all'),

    'auditable_models' => [
        // App\Models\Example::class,
    ],

    'exclude_models' => [
        AuditLog::class,
    ],

    'sensitive_attributes' => [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'api_token',
        'access_token',
        'refresh_token',
        'remember_token',
        'secret',
        'authorization',
    ],

    'sensitive_headers' => [
        'authorization',
        'cookie',
        'x-csrf-token',
        'x-xsrf-token',
    ],

    'max_payload_bytes' => (int) env('AUDIT_MAX_PAYLOAD_BYTES', 65535),

    'default_route_path' => 'internal',

    'default_method' => 'INTERNAL',

];
