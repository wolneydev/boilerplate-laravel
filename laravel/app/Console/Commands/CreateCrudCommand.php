<?php

namespace App\Console\Commands;

use App\CrudGeneration\CrudGenerator;
use App\CrudGeneration\Exceptions\SpecException;
use App\CrudGeneration\Spec\SpecPathResolver;
use App\CrudGeneration\Spec\SpecValidator;
use App\CrudGeneration\Spec\YamlSpecParser;
use Illuminate\Console\Command;

class CreateCrudCommand extends Command
{
    protected $signature = 'create:crud
                            {spec : Domain and entity reference (e.g. auth/user)}
                            {--force : Overwrite existing files}
                            {--dry-run : Preview files without writing}
                            {--diff : Show diff for files that would change}';

    protected $description = 'Generate CRUD layers from a YAML domain spec (Spec-Driven Development)';

    public function handle(
        SpecPathResolver $pathResolver,
        YamlSpecParser $parser,
        SpecValidator $validator,
        CrudGenerator $generator,
    ): int {
        $specArgument = (string) $this->argument('spec');

        try {
            $resolved = $pathResolver->resolve($specArgument);
        } catch (\InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Using spec: {$resolved['path']}");

        try {
            $definition = $parser->parse($resolved['path'], $resolved['domain']);
            $validator->validate($definition);
        } catch (SpecException $e) {
            $this->components->error($e->getMessage());

            foreach ($e->errors as $error) {
                $this->line("  • {$error}");
            }

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');
        $diff = (bool) $this->option('diff');

        if ($dryRun) {
            $this->components->warn('Dry run — no files will be written.');
        }

        $results = $generator->generate($definition, $force, $dryRun, $diff);

        $this->renderResults($results);

        return self::SUCCESS;
    }

    /**
     * @param  list<array{action: string, path: string, diff?: string}>  $results
     */
    private function renderResults(array $results): void
    {
        $grouped = [];

        foreach ($results as $result) {
            $grouped[$result['action']][] = $result;
        }

        foreach ($grouped as $action => $items) {
            $label = strtoupper($action);
            $this->newLine();
            $this->components->info("{$label} (".count($items).')');

            foreach ($items as $item) {
                $relative = str_replace(base_path().'/', '', $item['path']);
                $this->line("  {$relative}");

                if ($action === 'diff' && isset($item['diff'])) {
                    $this->line($item['diff']);
                }

                if ($action === 'exists') {
                    $this->line('    Use --force to overwrite or ensure auto-generated markers exist.');
                }
            }
        }
    }
}
