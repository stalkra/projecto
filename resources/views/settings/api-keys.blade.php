@extends('layouts.app', ['pageTitle' => 'API keys'])

@section('content')
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                @if ($project)
                    <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
                @endif
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Master API keys</h2>
                <p class="mt-1 max-w-2xl text-sm text-slate-400">
                    Bearer keys for external agents. Keys are stored as SHA-256 hashes, shown once, and always enforce the owner's project permissions and scopes.
                </p>
            </div>
            <a href="{{ route('docs.api') }}" class="btn-secondary">API documentation</a>
        </div>

        @if ($newKey)
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4">
                <p class="text-sm font-semibold text-emerald-200">New key for “{{ $newKeyName }}” — copy it now</p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <code class="min-w-0 flex-1 break-all rounded-lg bg-slate-950 px-3 py-2 font-mono text-xs text-emerald-200">{{ $newKey }}</code>
                    <button type="button" class="btn-secondary btn-xs" data-copy="{{ $newKey }}">Copy</button>
                </div>
                <p class="mt-2 text-[11px] text-emerald-300/80">This is the only time the plaintext key is displayed. Store it in your agent's secret manager.</p>
            </div>
        @endif

        <details class="card p-4" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-slate-200">Generate a key</summary>
            <form method="POST" action="{{ $project ? route('projects.api-keys.store', $project) : route('settings.api-keys.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="label" for="name">Key name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="input" placeholder="CI agent · staging">
                        <x-field-error name="name" />
                    </div>
                    <div>
                        <label class="label" for="expires_at">Expires at <span class="normal-case text-slate-600">(optional)</span></label>
                        <input id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" class="input">
                        <x-field-error name="expires_at" />
                    </div>
                    @if (! $project && $projects->isNotEmpty())
                        <div class="md:col-span-2">
                            <label class="label" for="project_id">Project scope</label>
                            <select id="project_id" name="project_id" class="input">
                                <option value="">All projects the owner can access</option>
                                @foreach ($projects as $option)
                                    <option value="{{ $option->id }}" @selected((string) old('project_id') === (string) $option->id)>{{ $option->key }} · {{ $option->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-slate-500">Scoping a key to one project blocks access to every other project, even for admins.</p>
                            <x-field-error name="project_id" />
                        </div>
                    @endif
                </div>

                <div>
                    <span class="label">Scopes</span>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($scopes as $scope)
                            <label class="flex items-start gap-2 rounded-lg border border-slate-800 bg-slate-950/50 p-2.5 text-xs text-slate-300">
                                <input type="checkbox" name="scopes[]" value="{{ $scope['value'] }}" @checked(in_array($scope['value'], old('scopes', \App\Enums\ApiScope::values()))) class="mt-0.5 rounded border-slate-600 bg-slate-950 text-indigo-500">
                                <span>
                                    <span class="block font-medium text-slate-200">{{ $scope['label'] }}</span>
                                    <span class="block font-mono text-[10px] text-slate-500">{{ $scope['value'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-field-error name="scopes" />
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">Generate key</button>
                </div>
            </form>
        </details>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-800 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-200">{{ $keys->count() }} {{ \Illuminate\Support\Str::plural('key', $keys->count()) }}</h3>
            </div>

            @if ($keys->isEmpty())
                <div class="p-4">
                    <x-empty title="No API keys" message="Generate a scoped key to let an external agent work with this project." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-slate-950/50">
                            <tr>
                                <th class="table-head">Name</th>
                                <th class="table-head">Prefix</th>
                                @if (! $project)
                                    <th class="table-head">Project</th>
                                @endif
                                <th class="table-head">Scopes</th>
                                <th class="table-head">Status</th>
                                <th class="table-head">Last used</th>
                                <th class="table-head text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @foreach ($keys as $key)
                                @php
                                    $rotateRoute = $project ? route('projects.api-keys.rotate', [$project, $key]) : route('settings.api-keys.rotate', $key);
                                    $revokeRoute = $project ? route('projects.api-keys.revoke', [$project, $key]) : route('settings.api-keys.revoke', $key);
                                @endphp
                                <tr>
                                    <td class="table-cell">
                                        <p class="font-medium text-slate-200">{{ $key->name }}</p>
                                        <p class="text-[10px] text-slate-500">{{ $key->creator?->name ?? 'Unknown' }} · {{ $key->created_at?->format('M j, Y') }}</p>
                                    </td>
                                    <td class="table-cell font-mono text-[11px] text-slate-500">{{ $key->prefix }}…</td>
                                    @if (! $project)
                                        <td class="table-cell text-xs text-slate-400">{{ $key->project?->key ?? 'All accessible' }}</td>
                                    @endif
                                    <td class="table-cell">
                                        <div class="flex max-w-xs flex-wrap gap-1">
                                            @foreach ($key->scopes ?? [] as $scope)
                                                <span class="rounded bg-slate-800 px-1.5 py-0.5 font-mono text-[10px] text-slate-400">{{ $scope }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="table-cell">
                                        @if ($key->revoked_at)
                                            <x-badge color="rose">Revoked</x-badge>
                                        @elseif ($key->expires_at && $key->expires_at->isPast())
                                            <x-badge color="amber">Expired</x-badge>
                                        @else
                                            <x-badge color="emerald">Active</x-badge>
                                        @endif
                                    </td>
                                    <td class="table-cell whitespace-nowrap text-[11px] text-slate-500">{{ $key->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                    <td class="table-cell">
                                        <div class="flex justify-end gap-1">
                                            @if (! $key->revoked_at)
                                                <form method="POST" action="{{ $rotateRoute }}" data-confirm="Rotate this key? The current secret stops working immediately.">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn-ghost btn-xs">Rotate</button>
                                                </form>
                                                <form method="POST" action="{{ $revokeRoute }}" data-confirm="Revoke this key? Agents using it will lose access.">
                                                    @csrf
                                                    <button type="submit" class="btn-ghost btn-xs text-rose-400">Revoke</button>
                                                </form>
                                            @elseif (! $project)
                                                <form method="POST" action="{{ route('settings.api-keys.destroy', $key) }}" data-confirm="Delete this revoked key?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-ghost btn-xs text-slate-500">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card p-4">
            <h3 class="text-sm font-semibold text-slate-200">Security model</h3>
            <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-slate-400">
                <li>Only a SHA-256 hash of each key is stored; plaintext is displayed once.</li>
                <li>Every request is authenticated with <code class="text-amber-200">Authorization: Bearer &lt;key&gt;</code>.</li>
                <li>Scopes limit which endpoints a key can call; project scope blocks cross-project access.</li>
                <li>The key acts as its creator, so project membership and role permissions still apply.</li>
                <li>Requests are rate limited and recorded in the API audit log.</li>
            </ul>
        </div>
    </div>
@endsection
