<?php

namespace App\CrudGeneration;

use App\CrudGeneration\Context\GenerationContextBuilder;
use App\CrudGeneration\DTO\SpecDefinition;
use App\CrudGeneration\Engine\FileGenerator;
use App\CrudGeneration\Engine\StubEngine;
use App\CrudGeneration\Engine\StubResolver;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CrudGenerator
{
    public function __construct(
        private readonly GenerationContextBuilder $contextBuilder,
        private readonly StubEngine $stubEngine,
        private readonly StubResolver $stubResolver,
        private readonly FileGenerator $fileGenerator,
    ) {}

    /**
     * @return list<array{action: string, path: string, diff?: string}>
     */
    public function generate(
        SpecDefinition $spec,
        bool $force = false,
        bool $dryRun = false,
        bool $showDiff = false,
    ): array {
        $context = $this->contextBuilder->build($spec);
        $context['features'] = $spec->features;
        $context['database'] = array_merge([
            'soft_deletes' => $spec->usesSoftDeletes(),
            'timestamps' => $spec->usesTimestamps(),
            'uuid' => $spec->usesUuid(),
        ], $spec->database);

        $results = [];

        foreach ($this->artifacts($spec, $context) as $artifact) {
            if (! $spec->featureEnabled($artifact['feature'])) {
                continue;
            }

            $stubPath = $this->stubResolver->resolve($artifact['stub'], $spec->domain);
            $template = File::get($stubPath);
            $content = $this->stubEngine->render($template, $context);
            $targetPath = $artifact['path']($context, $spec);

            $results[] = $this->fileGenerator->write(
                $targetPath,
                $content,
                $force,
                $dryRun,
                $showDiff,
            );
        }

        if ($spec->featureEnabled('controller')) {
            $results[] = $this->appendApiRoutes($spec, $context, $force, $dryRun, $showDiff);
        }

        if ($spec->featureEnabled('repository')) {
            $results[] = $this->appendRepositoryBinding($spec, $context, $force, $dryRun);
        }

        return $results;
    }

    /**
     * @return list<array{feature: string, stub: string, path: callable}>
     */
    private function artifacts(SpecDefinition $spec, array $context): array
    {
        $domain = Str::studly($spec->domain);
        $entity = Str::studly($spec->entity);

        return [
            [
                'feature' => 'migration',
                'stub' => 'migration.stub',
                'path' => fn (array $ctx) => database_path('migrations/'.$ctx['migrationFile']),
            ],
            [
                'feature' => 'factory',
                'stub' => 'factory.stub',
                'path' => fn () => database_path("factories/{$entity}Factory.php"),
            ],
            [
                'feature' => 'seeder',
                'stub' => 'seeder.stub',
                'path' => fn () => database_path("seeders/{$entity}Seeder.php"),
            ],
            [
                'feature' => 'repository',
                'stub' => 'repository-interface.stub',
                'path' => fn () => app_path("Repositories/Contracts/{$entity}RepositoryInterface.php"),
            ],
            [
                'feature' => 'repository',
                'stub' => 'repository.stub',
                'path' => fn () => app_path("Repositories/Eloquent/{$entity}Repository.php"),
            ],
            [
                'feature' => 'service',
                'stub' => 'service.stub',
                'path' => fn () => app_path("Services/{$domain}/{$entity}Service.php"),
            ],
            [
                'feature' => 'requests',
                'stub' => 'store-request.stub',
                'path' => fn () => app_path("Http/Requests/{$domain}/{$entity}/Store{$entity}Request.php"),
            ],
            [
                'feature' => 'requests',
                'stub' => 'update-request.stub',
                'path' => fn () => app_path("Http/Requests/{$domain}/{$entity}/Update{$entity}Request.php"),
            ],
            [
                'feature' => 'resource',
                'stub' => 'resource.stub',
                'path' => fn () => app_path("Http/Resources/{$domain}/{$entity}Resource.php"),
            ],
            [
                'feature' => 'controller',
                'stub' => 'controller.stub',
                'path' => fn () => app_path("Http/Controllers/Api/{$domain}/{$entity}Controller.php"),
            ],
            [
                'feature' => 'migration',
                'stub' => 'model.stub',
                'path' => fn () => app_path("Models/{$entity}.php"),
            ],
            [
                'feature' => 'tests',
                'stub' => 'feature-test.stub',
                'path' => fn () => base_path("tests/Feature/{$domain}/{$entity}ControllerTest.php"),
            ],
            [
                'feature' => 'tests',
                'stub' => 'unit-test.stub',
                'path' => fn () => base_path("tests/Unit/{$domain}/{$entity}ServiceTest.php"),
            ],
        ];
    }

    /**
     * @return array{action: string, path: string, diff?: string}
     */
    private function appendApiRoutes(
        SpecDefinition $spec,
        array $context,
        bool $force,
        bool $dryRun,
        bool $showDiff,
    ): array {
        $routesFile = base_path('routes/api.php');
        $stubPath = $this->stubResolver->resolve('routes-api.stub', $spec->domain);
        $routeBlock = $this->stubEngine->render(File::get($stubPath), $context);

        if (! is_file($routesFile)) {
            $header = "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\n";
            $content = $header.$routeBlock."\n";

            return $this->fileGenerator->write($routesFile, $content, $force, $dryRun, $showDiff);
        }

        $marker = "// <auto-generated:{$spec->domain}/{$spec->entitySnake()}>";
        $endMarker = '// </auto-generated>';

        $existing = File::get($routesFile);

        if (str_contains($existing, $marker)) {
            $pattern = '/'.preg_quote($marker, '/').'.*?'.preg_quote($endMarker, '/').'/s';
            $updated = (string) preg_replace($pattern, trim($routeBlock), $existing, 1);
        } else {
            $updated = rtrim($existing)."\n\n{$marker}\n".trim($routeBlock)."\n{$endMarker}\n";
        }

        if ($dryRun) {
            return ['action' => 'update', 'path' => $routesFile];
        }

        if ($updated === $existing && ! $force) {
            return ['action' => 'skipped', 'path' => $routesFile];
        }

        if ($showDiff) {
            return [
                'action' => 'diff',
                'path' => $routesFile,
                'diff' => $this->fileGenerator->mergeWithExisting($existing, $updated),
            ];
        }

        File::put($routesFile, $updated);

        return ['action' => 'merged', 'path' => $routesFile];
    }

    /**
     * @return array{action: string, path: string}
     */
    private function appendRepositoryBinding(
        SpecDefinition $spec,
        array $context,
        bool $force,
        bool $dryRun,
    ): array {
        $providerPath = app_path('Providers/AppServiceProvider.php');
        $stubPath = $this->stubResolver->resolve('repository-binding.stub', $spec->domain);
        $binding = trim($this->stubEngine->render(File::get($stubPath), $context));

        $marker = '// <auto-generated:repository-bindings>';
        $endMarker = '// </auto-generated>';
        $existing = File::get($providerPath);

        if (str_contains($existing, $context['repositoryContractClass'].'::class')) {
            return ['action' => 'skipped', 'path' => $providerPath];
        }

        $updated = $this->appendUseStatements($existing, [
            "use {$context['repositoryContractNamespace']}\\{$context['repositoryContractClass']};",
            "use {$context['repositoryNamespace']}\\{$context['repositoryClass']};",
        ]);

        if (preg_match('/'.preg_quote($marker, '/').'(.*?)'.preg_quote($endMarker, '/').'/s', $updated, $matches)) {
            $block = trim($matches[1]);
            $updatedBlock = $block === '' ? "\n{$binding}\n" : "{$block}\n{$binding}";
            $updated = (string) preg_replace(
                '/'.preg_quote($marker, '/').'.*?'.preg_quote($endMarker, '/').'/s',
                "{$marker}\n{$updatedBlock}\n        {$endMarker}",
                $updated,
                1
            );
        }

        if ($dryRun) {
            return ['action' => 'update', 'path' => $providerPath];
        }

        File::put($providerPath, $updated);

        return ['action' => 'merged', 'path' => $providerPath];
    }

    /**
     * @param  list<string>  $useStatements
     */
    private function appendUseStatements(string $content, array $useStatements): string
    {
        foreach ($useStatements as $useStatement) {
            if (str_contains($content, $useStatement)) {
                continue;
            }

            if (preg_match_all('/^use .+;$/m', $content, $matches, PREG_OFFSET_CAPTURE)) {
                $lastMatch = end($matches[0]);
                $insertPos = $lastMatch[1] + strlen($lastMatch[0]);
                $content = substr($content, 0, $insertPos)."\n".$useStatement.substr($content, $insertPos);

                continue;
            }

            $content = (string) preg_replace(
                '/(namespace App\\\\Providers;\n\n)/',
                '$1'.$useStatement."\n",
                $content,
                1
            );
        }

        return $content;
    }
}
