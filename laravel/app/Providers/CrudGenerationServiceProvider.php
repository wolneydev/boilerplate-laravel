<?php

namespace App\Providers;

use App\CrudGeneration\Context\GenerationContextBuilder;
use App\CrudGeneration\CrudGenerator;
use App\CrudGeneration\Engine\FileGenerator;
use App\CrudGeneration\Engine\StubEngine;
use App\CrudGeneration\Engine\StubResolver;
use App\CrudGeneration\Spec\SpecPathResolver;
use App\CrudGeneration\Spec\SpecValidator;
use App\CrudGeneration\Spec\YamlSpecParser;
use Illuminate\Support\ServiceProvider;

class CrudGenerationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('crud-generator.php'), 'crud-generator');

        $this->app->singleton(SpecPathResolver::class, function () {
            return new SpecPathResolver(config('crud-generator.specs_path'));
        });

        $this->app->singleton(StubResolver::class, function () {
            return new StubResolver(
                config('crud-generator.stubs_path'),
                config('crud-generator.domain_stubs_path'),
            );
        });

        $this->app->singleton(FileGenerator::class, function () {
            return new FileGenerator(
                config('crud-generator.auto_generated_start'),
                config('crud-generator.auto_generated_end'),
            );
        });

        $this->app->singleton(StubEngine::class);
        $this->app->singleton(YamlSpecParser::class);
        $this->app->singleton(SpecValidator::class);
        $this->app->singleton(GenerationContextBuilder::class);
        $this->app->singleton(CrudGenerator::class);
    }
}
