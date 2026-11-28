<?php

use App\Enums\ApiScope;
use App\Models\Project;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Support\Facades\Artisan;

Artisan::command('projecto:api-key {name} {--project=} {--scope=*} {--user=}', function (ApiKeyService $keys): void {
    $user = $this->option('user')
        ? User::query()->where('email', $this->option('user'))->first()
        : User::query()->where('is_dummy', false)->orderBy('id')->first();

    if ($user === null) {
        $this->error('No matching user found. Create an admin user or pass --user=email.');

        return;
    }

    $project = $this->option('project')
        ? Project::query()->where('key', strtoupper((string) $this->option('project')))->orWhere('id', $this->option('project'))->first()
        : null;

    if ($this->option('project') && $project === null) {
        $this->error('Project not found.');

        return;
    }

    $scopes = $this->option('scope') ?: ApiScope::values();

    ['key' => $key, 'plaintext' => $plaintext] = $keys->generate(
        $user,
        (string) $this->argument('name'),
        $scopes,
        $project,
    );

    $this->info('API key generated. Copy it now; it will not be shown again.');
    $this->line($plaintext);
    $this->line('Scopes: '.implode(', ', $key->scopes));
    $this->line('Project: '.($project?->key ?? 'all accessible projects'));
})->purpose('Create a master API key for an external agent');
