@extends('layouts.app', ['pageTitle' => 'Members & Roles'])

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Members &amp; roles</h2>
                <p class="mt-1 text-sm text-slate-400">Project roles determine what each user can do in the UI and through the API.</p>
            </div>
            <a href="{{ route('projects.api-keys.index', $project) }}" class="btn-secondary">API keys</a>
        </div>

        <div class="card p-4">
            <h3 class="text-sm font-semibold text-slate-200">Add a member</h3>
            @if ($availableUsers->isEmpty())
                <p class="mt-2 text-xs text-slate-500">Every active user is already a member. Create a dummy user from Users &amp; Dummy Users.</p>
            @else
                <form method="POST" action="{{ route('projects.members.store', $project) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <div class="min-w-[220px] flex-1">
                        <label class="label" for="user_id">User</label>
                        <select id="user_id" name="user_id" class="input">
                            @foreach ($availableUsers as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} — {{ $user->role->label() }}{{ $user->isDummy() ? ' (dummy)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-44">
                        <label class="label" for="role">Project role</label>
                        <select id="role" name="role" class="input">
                            @foreach ($roles as $role)
                                <option value="{{ $role['value'] }}">{{ $role['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Add member</button>
                </form>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-800 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-200">{{ $members->count() }} members</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-slate-950/50">
                        <tr>
                            <th class="table-head">User</th>
                            <th class="table-head">Global role</th>
                            <th class="table-head">Project role</th>
                            <th class="table-head">Joined</th>
                            <th class="table-head text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($members as $member)
                            <tr>
                                <td class="table-cell">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :user="$member->user" size="sm" />
                                        <div>
                                            <p class="font-medium text-slate-200">{{ $member->user->name }}{{ $project->owner_id === $member->user_id ? ' · owner' : '' }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $member->user->email }}{{ $member->user->isDummy() ? ' · dummy' : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-cell"><x-badge color="slate">{{ $member->user->role->label() }}</x-badge></td>
                                <td class="table-cell">
                                    <form method="POST" action="{{ route('projects.members.update', [$project, $member]) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="input input-sm w-40" data-auto-submit>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role['value'] }}" @selected($member->role->value === $role['value'])>{{ $role['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <noscript><button type="submit" class="btn-secondary btn-xs">Save</button></noscript>
                                    </form>
                                </td>
                                <td class="table-cell text-xs text-slate-500">{{ $member->joined_at?->format('M j, Y') ?? '—' }}</td>
                                <td class="table-cell text-right">
                                    @if ($project->owner_id !== $member->user_id)
                                        <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}" data-confirm="Remove {{ $member->user->name }} from this project?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger btn-xs">Remove</button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-600">Owner</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
