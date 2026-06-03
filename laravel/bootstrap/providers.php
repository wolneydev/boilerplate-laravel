<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\CrudGenerationServiceProvider;

return [
    AppServiceProvider::class,
    AuditServiceProvider::class,
    CrudGenerationServiceProvider::class,
];
