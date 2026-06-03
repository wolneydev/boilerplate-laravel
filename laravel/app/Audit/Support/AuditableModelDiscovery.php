<?php

namespace App\Audit\Support;

use App\Audit\Concerns\Auditable as AuditableTrait;
use App\Audit\Contracts\Auditable as AuditableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

class AuditableModelDiscovery
{
    /**
     * @return list<class-string<Model>>
     */
    public function discover(): array
    {
        $strategy = config('audit.discovery_strategy', 'all');

        return match ($strategy) {
            'list' => $this->fromConfigList(),
            'trait' => $this->fromFilesystem(requireTrait: true),
            default => $this->fromFilesystem(requireTrait: false),
        };
    }

    /**
     * @return list<class-string<Model>>
     */
    private function fromConfigList(): array
    {
        $models = [];

        foreach (config('audit.auditable_models', []) as $class) {
            if (! is_string($class) || ! class_exists($class)) {
                continue;
            }

            if ($this->isEligibleModel($class)) {
                $models[] = $class;
            }
        }

        return array_values(array_unique($models));
    }

    /**
     * @return list<class-string<Model>>
     */
    private function fromFilesystem(bool $requireTrait): array
    {
        $path = config('audit.models_path', app_path('Models'));

        if (! is_dir($path)) {
            return [];
        }

        $models = [];
        $finder = (new Finder)->files()->in($path)->name('*.php');

        foreach ($finder as $file) {
            $class = $this->classFromPath($file->getRealPath(), $path);

            if ($class === null || ! class_exists($class)) {
                continue;
            }

            if ($requireTrait && ! $this->usesAuditableTrait($class)) {
                continue;
            }

            if ($this->isEligibleModel($class)) {
                $models[] = $class;
            }
        }

        return array_values(array_unique($models));
    }

    private function classFromPath(string $filePath, string $basePath): ?string
    {
        $relative = Str::after($filePath, rtrim($basePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
        $relative = str_replace(['/', '\\'], '\\', $relative);
        $relative = Str::beforeLast($relative, '.php');

        return 'App\\Models\\'.$relative;
    }

    /**
     * @param  class-string  $class
     */
    private function isEligibleModel(string $class): bool
    {
        if (in_array($class, config('audit.exclude_models', []), true)) {
            return false;
        }

        if (! is_subclass_of($class, Model::class)) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        return $reflection->isInstantiable() && ! $reflection->isAbstract();
    }

    /**
     * @param  class-string  $class
     */
    private function usesAuditableTrait(string $class): bool
    {
        return in_array(AuditableTrait::class, class_uses_recursive($class), true)
            || is_subclass_of($class, AuditableContract::class);
    }
}
