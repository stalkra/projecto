@extends('layouts.app', ['pageTitle' => 'Users & Dummy Users'])

@section('content')
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-widest text-slate-500">Workspace settings</p>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Users &amp; dummy users</h2>
                <p class="mt-1 max-w-2xl text-sm text-slate-400">
                    Dummy users simulate roles during development and are separate from production authentication. Real users sign in with a password; dummy users are selected from the acting-user screen.
                </p>
            </div>
            <a href="{{ route('acting.select') }}" class="btn-secondary">Switch acting user</a>
        </div>

        <details class="card p-4" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-slate-200">Create a user</summary>
            <form method="POST" action="{{ route('users.store') }}" class="mt-4 grid gap-4 md:grid-cols-3">
                @csrf
                <div>
                    <label class="label" for="name">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="input" placeholder="Adrian Cruz">
                    <x-field-error name="name" />
                </div>
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="input" placeholder="adrian@example.test">
                    <x-field-error name="email" />
                </div>
                <div>
                    <label class="label" for="role">Global role</label>
                    <select id="role" name="role" class="input">
                        @foreach ($roles as $role)
                            <option value="{{ $role['value'] }}" @selected(old('role', 'developer') === $role['value'])>{{ $role['label'] }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="role" />
                </div>
                <div>
                    <label class="label" for="title">Title</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" class="input" placeholder="Backend Engineer">
                </div>
                <div>
                    <label class="label" for="avatar_color">Avatar color</label>
                    <select id="avatar_color" name="avatar_color" class="input">
                        @foreach (['slate', 'emerald', 'sky', 'violet', 'amber', 'rose'] as $color)
                            <option value="{{ $color }}" @selected(old('avatar_color', 'slate') === $color)>{{ ucfirst($color) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="password">Password <span class="normal-case text-slate-600">(optional)</span></label>
                    <input id="password" name="password" type="password" class="input" placeholder="Only for real users">
                    <x-field-error name="password" />
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="is_dummy" value="1" @checked(old('is_dummy', true)) class="rounded border-slate-700 bg-slate-950 text-indigo-500">
                    Dummy user (selectable from acting-user screen)
                </label>
                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-700 bg-slate-950 text-indigo-500">
                    Active
                </label>
                <div class="flex items-end justify-end">
                    <button type="submit" class="btn-primary">Create user</button>
                </div>
            </form>
        </details>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-800 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-200">{{ $users->count() }} users</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-slate-950/50">
                        <tr>
                            <th class="table-head">User</th>
                            <th class="table-head">Role</th>
                            <th class="table-head">Projects</th>
                            <th class="table-head">Type</th>
                            <th class="table-head">Status</th>
                            <th class="table-head text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($users as $user)
                            <tr>
                                <td class="table-cell">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :user="$user" size="sm" />
                                        <div>
                                            <p class="font-medium text-slate-200">{{ $user->name }}{{ $user->id === $currentUser->id ? ' · you' : '' }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $user->email }}{{ $user->title ? ' · '.$user->title : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-cell">
                                    <form method="POST" action="{{ route('users.update', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="input input-sm w-40" data-auto-submit>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role['value'] }}" @selected($user->role->value === $role['value'])>{{ $role['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <noscript><button type="submit" class="btn-secondary btn-xs mt-1">Save</button></noscript>
                                    </form>
                                </td>
                                <td class="table-cell text-xs text-slate-400">{{ $user->projects_count }}</td>
                                <td class="table-cell">
                                    @if ($user->isDummy())
                                        <x-badge color="violet">Dummy</x-badge>
                                    @else
                                        <x-badge color="sky">Real auth</x-badge>
                                    @endif
                                </td>
                                <td class="table-cell">
                                    @if ($user->is_active)
                                        <x-badge color="emerald">Active</x-badge>
                                    @else
                                        <x-badge color="rose">Inactive</x-badge>
                                    @endif
                                </td>
                                <td class="table-cell">
                                    <div class="flex justify-end gap-1">
                                        <form method="POST" action="{{ route('users.update', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                            <button type="submit" class="btn-ghost btn-xs" @disabled($user->id === $currentUser->id)>
                                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-4">
            <h3 class="text-sm font-semibold text-slate-200">How roles map to projects</h3>
            <div class="mt-2 grid gap-2 text-xs text-slate-400 sm:grid-cols-2 lg:grid-cols-3">
                <p><span class="font-medium text-slate-200">Admin</span> manages users, all projects and global API keys.</p>
                <p><span class="font-medium text-slate-200">Project Manager</span> creates projects and manages members, sprints and keys.</p>
                <p><span class="font-medium text-slate-200">Developer</span> creates and edits tickets, moves statuses and comments.</p>
                <p><span class="font-medium text-slate-200">QA / Tester</span> works with testing statuses and discussions.</p>
                <p><span class="font-medium text-slate-200">Viewer</span> has read-only access.</p>
                <p><span class="font-medium text-slate-200">Project role</span> overrides the global role inside a project.</p>
            </div>
        </div>
    </div>
@endsection
