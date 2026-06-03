<?php

namespace App\Providers;

use App\Audit\Context\AuditContext;
use App\Audit\Observers\AuditObserver;
use App\Audit\Support\AuditableModelDiscovery;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('audit.php'), 'audit');

        $this->app->singleton(AuditContext::class);
    }

    public function boot(): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        $this->registerGlobalObserver();
    }

    private function registerGlobalObserver(): void
    {
        $observer = $this->app->make(AuditObserver::class);
        $discovery = $this->app->make(AuditableModelDiscovery::class);

        foreach ($discovery->discover() as $modelClass) {
            /** @var class-string<Model> $modelClass */
            $modelClass::observe($observer);
        }
    }
}
