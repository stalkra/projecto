@php
    $actor = request()->user();
    $currentProject = $project ?? (request()->route('project') instanceof \App\Models\Project ? request()->route('project') : null);
    $pageTitle = $pageTitle ?? null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ? $pageTitle.' · ' : '' }}{{ config('app.name', 'Projecto') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <div class="lg:flex">
        <div data-sidebar-backdrop class="fixed inset-0 z-30 hidden bg-slate-950/70 backdrop-blur-sm lg:hidden"></div>

        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full border-r border-slate-800 bg-slate-950/95 transition-transform lg:translate-x-0">
            <div class="flex h-full flex-col">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 border-b border-slate-800 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-500 font-bold text-white">P</span>
                    <span>
                        <span class="block text-sm font-semibold tracking-tight text-slate-100">Projecto</span>
                        <span class="block text-[10px] uppercase tracking-widest text-slate-500">Project Management</span>
                    </span>
                </a>

                <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
                    <div class="space-y-1">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                            <span class="w-4 text-center text-slate-500">▦</span> Dashboard
                        </a>
                        <a href="{{ route('projects.index') }}" class="nav-link {{ request()->routeIs('projects.index', 'projects.create', 'projects.show', 'projects.edit') ? 'nav-link-active' : '' }}">
                            <span class="w-4 text-center text-slate-500">◫</span> Projects
                        </a>
                        <a href="{{ route('tickets.all') }}" class="nav-link {{ request()->routeIs('tickets.all') ? 'nav-link-active' : '' }}">
                            <span class="w-4 text-center text-slate-500">≡</span> All Tasks &amp; Tickets
                        </a>
                    </div>

                    @if ($currentProject)
                        <div>
                            <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-widest text-slate-600">
                                {{ $currentProject->key }} · {{ \Illuminate\Support\Str::limit($currentProject->name, 18) }}
                            </p>
                            <div class="space-y-1">
                                <a href="{{ route('projects.show', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.show') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">⌂</span> Overview
                                </a>
                                <a href="{{ route('projects.board', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.board') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">▤</span> Kanban Board
                                </a>
                                <a href="{{ route('projects.backlog', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.backlog') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">☰</span> Backlog
                                </a>
                                <a href="{{ route('projects.sprints.index', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.sprints.*') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">↻</span> Sprints / Batches
                                </a>
                                <a href="{{ route('projects.tickets.index', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.tickets.*') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">◈</span> Project Tickets
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-widest text-slate-600">Project Settings</p>
                            <div class="space-y-1">
                                <a href="{{ route('projects.members.index', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.members.*') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">♟</span> Members &amp; Roles
                                </a>
                                <a href="{{ route('projects.api-keys.index', $currentProject) }}" class="nav-link {{ request()->routeIs('projects.api-keys.*') ? 'nav-link-active' : '' }}">
                                    <span class="w-4 text-center text-slate-500">⚿</span> API Keys
                                </a>
                            </div>
                        </div>
                    @endif

                    <div>
                        <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-widest text-slate-600">Workspace</p>
                        <div class="space-y-1">
                            <a href="{{ route('settings.api-keys.index') }}" class="nav-link {{ request()->routeIs('settings.api-keys.*') ? 'nav-link-active' : '' }}">
                                <span class="w-4 text-center text-slate-500">⚿</span> API Keys
                            </a>
                            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'nav-link-active' : '' }}">
                                <span class="w-4 text-center text-slate-500">♟</span> Users &amp; Dummy Users
                            </a>
                        </div>
                    </div>
                </nav>

                <div class="border-t border-slate-800 p-3">
                    <div class="rounded-lg bg-slate-900/70 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">API</p>
                        <p class="mt-1 text-xs text-slate-400">Bearer-authenticated REST API</p>
                        <a href="{{ route('settings.api-keys.index') }}" class="mt-2 inline-block text-xs font-medium text-indigo-300 hover:text-indigo-200">Manage keys →</a>
                    </div>
                </div>
            </div>
        </aside>

        <div class="flex min-h-screen flex-1 flex-col lg:pl-64">
            <header class="sticky top-0 z-20 border-b border-slate-800 bg-slate-950/80 backdrop-blur">
                <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" data-sidebar-toggle class="btn-ghost btn-xs lg:hidden" aria-label="Toggle navigation">☰</button>
                        <div class="min-w-0">
                            @if ($pageTitle)
                                <h1 class="truncate text-sm font-semibold text-slate-100">{{ $pageTitle }}</h1>
                            @endif
                            <p class="truncate text-[11px] text-slate-500">
                                {{ $currentProject ? $currentProject->name.' · '.$currentProject->key : 'Workspace' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($actor)
                            <details class="relative">
                                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1.5 hover:border-slate-700">
                                    <x-avatar :user="$actor" size="xs" />
                                    <span class="hidden text-left sm:block">
                                        <span class="block text-xs font-medium text-slate-200">{{ $actor->name }}</span>
                                        <span class="block text-[10px] text-slate-500">{{ $actor->role->label() }}{{ $actor->isDummy() ? ' · dummy' : '' }}</span>
                                    </span>
                                    <span class="text-[10px] text-slate-500">▾</span>
                                </summary>
                                <div class="absolute right-0 z-30 mt-2 w-60 rounded-xl border border-slate-800 bg-slate-900 p-2 shadow-xl">
                                    <div class="flex items-center gap-2 rounded-lg px-2 py-2">
                                        <x-avatar :user="$actor" size="sm" />
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-slate-200">{{ $actor->name }}</p>
                                            <p class="truncate text-[10px] text-slate-500">{{ $actor->email }}</p>
                                        </div>
                                    </div>
                                    <div class="my-1 border-t border-slate-800"></div>
                                    <a href="{{ route('acting.select') }}" class="block rounded-lg px-2 py-1.5 text-xs text-slate-300 hover:bg-slate-800">Switch user</a>
                                    @if (\Illuminate\Support\Facades\Auth::check())
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="block w-full rounded-lg px-2 py-1.5 text-left text-xs text-slate-300 hover:bg-slate-800">Sign out</button>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" class="block rounded-lg px-2 py-1.5 text-xs text-slate-300 hover:bg-slate-800">Sign in (production auth)</a>
                                    @endif
                                </div>
                            </details>
                        @else
                            <a href="{{ route('login') }}" class="btn-secondary btn-xs">Sign in</a>
                        @endif
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @include('partials.flash')
                @yield('content')
            </main>

            <footer class="border-t border-slate-800 px-4 py-4 text-center text-[11px] text-slate-600 sm:px-6 lg:px-8">
                Projecto · Laravel {{ app()->version() }} · API v1
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
