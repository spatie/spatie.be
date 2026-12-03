<?php

namespace App\Console\Commands;

use App\Models\Ad;
use App\Models\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class RegisterPublicDocsRepositoryCommand extends Command
{
    protected $signature = 'docs:register-public {name} {description} {--language=} {--branch=main} {--alias=v1} {--category=}';

    protected $description = 'Register a public package and its documentation';

    public function handle(): int
    {
        $attributes = Validator::make([
            'name' => $this->argument('name'),
            'description' => $this->argument('description'),
            'language' => $this->option('language'),
            'branch' => $this->option('branch'),
            'version' => $this->option('alias'),
            'category' => $this->option('category') ?? $this->option('language'),
        ], [
            'name' => ['required', 'string', 'regex:/^[a-zA-Z0-9_.-]+$/', 'not_in:.,..'],
            'description' => ['required', 'string'],
            'language' => ['required', 'string'],
            'branch' => ['required', 'string'],
            'version' => ['required', 'regex:/^v[0-9]+$/'],
            'category' => ['required', 'string'],
        ])->validate();

        $repository = Repository::firstOrNew(['name' => $attributes['name']]);

        if ($repository->exists) {
            if ($repository->visibility !== 'public') {
                $this->error('This repository is restricted. Change its visibility in the admin panel before registering public docs.');

                return self::FAILURE;
            }
        }

        if (! $repository->ad_id) {
            if ($repository->ad_should_be_randomized) {
                $repository->ad()->associate(Ad::active()->inRandomOrder()->first());
            }
        }

        $repository->fill([
            'description' => $attributes['description'],
            'visibility' => 'public',
            'visible' => true,
            'type' => 'package',
            'docs_branches' => [$attributes['branch'] => $attributes['version']],
            'docs_category' => $attributes['category'],
            'language' => $attributes['language'],
            'documentation_url' => url("docs/{$attributes['name']}/{$attributes['version']}/introduction"),
        ])->save();

        $this->info('Public repository registered. Import its docs with docs:import --repo=spatie/' . $attributes['name']);

        return self::SUCCESS;
    }
}
