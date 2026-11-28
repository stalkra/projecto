<?php

namespace App\Http\Controllers;

use App\Enums\ApiScope;
use App\Http\Requests\StoreApiKeyRequest;
use App\Models\ApiKey;
use App\Models\Project;
use App\Services\ApiKeyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function __construct(private readonly ApiKeyService $keys) {}

    public function index(Request $request, ?Project $project = null): View
    {
        $actor = $request->user();

        if ($project !== null) {
            abort_unless($actor->can('manageApiKeys', $project), 403);
        } else {
            abort_unless($actor->can('viewAny', ApiKey::class), 403);
        }

        $keys = ApiKey::query()
            ->when($project !== null, fn ($query) => $query->where('project_id', $project->id))
            ->with(['creator', 'project'])
            ->latest()
            ->get();

        return view('settings.api-keys', [
            'project' => $project,
            'keys' => $keys,
            'scopes' => ApiScope::options(),
            'projects' => $actor->isAdmin() ? Project::query()->active()->orderBy('name')->get() : collect(),
            'newKey' => session('new_api_key'),
            'newKeyName' => session('new_api_key_name'),
        ]);
    }

    public function store(StoreApiKeyRequest $request, ?Project $project = null): RedirectResponse
    {
        $actor = $request->user();

        if ($project !== null) {
            abort_unless($actor->can('create', [ApiKey::class, $project]), 403);
        } else {
            abort_unless($actor->can('viewAny', ApiKey::class), 403);
        }

        $targetProject = $project;

        if ($targetProject === null && $request->filled('project_id')) {
            $targetProject = Project::query()->findOrFail($request->integer('project_id'));
            abort_unless($actor->can('create', [ApiKey::class, $targetProject]), 403);
        }

        ['key' => $key, 'plaintext' => $plaintext] = $this->keys->generate(
            $actor,
            $request->string('name')->toString(),
            $request->array('scopes'),
            $targetProject,
            $request->input('expires_at') ?: null,
        );

        return back()
            ->with('new_api_key', $plaintext)
            ->with('new_api_key_name', $key->name)
            ->with('success', 'API key generated. Copy it now — it will not be shown again.');
    }

    public function rotate(Request $request, ApiKey $apiKey, ?Project $project = null): RedirectResponse
    {
        $actor = $request->user();

        if ($project !== null) {
            abort_unless($apiKey->project_id === $project->id, 404);
        }

        abort_unless($actor->can('rotate', $apiKey), 403);

        ['plaintext' => $plaintext] = $this->keys->rotate($apiKey);

        return back()
            ->with('new_api_key', $plaintext)
            ->with('new_api_key_name', $apiKey->name)
            ->with('success', 'API key rotated. The previous secret no longer works.');
    }

    public function revoke(Request $request, ApiKey $apiKey, ?Project $project = null): RedirectResponse
    {
        $actor = $request->user();

        if ($project !== null) {
            abort_unless($apiKey->project_id === $project->id, 404);
        }

        abort_unless($actor->can('revoke', $apiKey), 403);

        $this->keys->revoke($apiKey);

        return back()->with('success', 'API key revoked.');
    }

    public function destroy(Request $request, ApiKey $apiKey): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('revoke', $apiKey), 403);

        if ($apiKey->revoked_at === null) {
            return back()->with('error', 'Revoke the key before deleting it.');
        }

        $apiKey->delete();

        return back()->with('success', 'API key deleted.');
    }
}
