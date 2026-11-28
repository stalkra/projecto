@extends('layouts.app', ['pageTitle' => 'Dashboard'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-widest text-slate-500">Workspace</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-100">Good to see you, {{ explode(' ', trim(request()->user()->name))[0] }}.</h2>
                <p class="mt-1 text-sm text-slate-400">Here is what needs attention across your projects.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('tickets.all') }}" class="btn-secondary">Browse all tickets</a>
                @if (request()->user()->role->canCreateProjects())
                    <a href="{{ route('projects.create') }}" class="btn-primary">New project</a>
                @endif
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Projects" :value="$stats['projects']" hint="Visible to your role" />
            <x-stat label="Open tickets" :value="$stats['open_tickets']" hint="Across visible projects" />
            <x-stat label="Assigned to you" :value="$stats['assigned']" hint="Not closed" />
            <x-stat label="Overdue" :value="$stats['overdue']" hint="Past due date" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <section class="card">
                    <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Assigned to you</h3>
                        <a href="{{ route('tickets.all', ['assignee' => request()->user()->id]) }}" class="text-xs text-indigo-300 hover:text-indigo-200">View all</a>
                    </div>

                    @if ($assignedTickets->isEmpty())
                        <div class="p-4">
                            <x-empty title="No open tickets assigned" message="You are all caught up. Pick something from the backlog or board." />
                        </div>
                    @else
                        <div class="divide-y divide-slate-800">
                            @foreach ($assignedTickets as $ticket)
                                <a href="{{ route('tickets.show', $ticket) }}" class="flex items-center gap-3 px-4 py-3 transition hover:bg-slate-900/70">
                                    <x-badge :color="$ticket->type->color()">{{ $ticket->type->icon() }} {{ $ticket->type->label() }}</x-badge>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-200">{{ $ticket->title }}</span>
                                        <span class="block text-[11px] text-slate-500">{{ $ticket->key }} · {{ $ticket->project->name }}{{ $ticket->sprint ? ' · '.$ticket->sprint->name : '' }}</span>
                                    </span>
                                    <x-badge :color="$ticket->priority->color()">{{ $ticket->priority->label() }}</x-badge>
                                    <x-badge :color="$ticket->status->color()">{{ $ticket->status->label() }}</x-badge>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section>
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-200">Your projects</h3>
                        <a href="{{ route('projects.index') }}" class="text-xs text-indigo-300 hover:text-indigo-200">All projects</a>
                    </div>

                    @if ($projects->isEmpty())
                        <x-empty title="No projects yet" message="Create a project to start organizing tasks, sprints and discussions." />
                    @else
                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach ($projects as $project)
                                <a href="{{ route('projects.show', $project) }}" class="card card-hover p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="rounded-md bg-slate-800 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-300">{{ $project->key }}</span>
                                        <x-badge :color="$project->status->color()">{{ $project->status->label() }}</x-badge>
                                    </div>
                                    <p class="mt-2 truncate text-sm font-semibold text-slate-100">{{ $project->name }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $project->description ?: 'No description.' }}</p>
                                    <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500">
                                        <span>{{ $project->tickets_count }} tickets</span>
                                        <span>{{ $project->members_count }} members</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="space-y-4">
                <div class="card">
                    <div class="border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Recent activity</h3>
                    </div>
                    @if ($recentActivity->isEmpty())
                        <p class="px-4 py-6 text-center text-xs text-slate-500">No activity yet.</p>
                    @else
                        <div class="divide-y divide-slate-800/70">
                            @foreach ($recentActivity as $log)
                                <div class="flex gap-2.5 px-4 py-3">
                                    <x-avatar :user="$log->actor" size="xs" />
                                    <div class="min-w-0">
                                        <p class="text-xs text-slate-300">
                                            <span class="font-medium text-slate-200">{{ $log->actor?->name ?? 'System' }}</span>
                                            {{ $log->label() }}
                                        </p>
                                        <a href="{{ route('tickets.show', $log->ticket) }}" class="mt-0.5 block truncate text-[11px] text-indigo-300 hover:text-indigo-200">
                                            {{ $log->ticket->key }} · {{ $log->ticket->title }}
                                        </a>
                                        <p class="mt-0.5 text-[10px] text-slate-600">{{ $log->created_at?->diffForHumans() }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="card p-4">
                    <h3 class="text-sm font-semibold text-slate-200">External agents</h3>
                    <p class="mt-1 text-xs text-slate-500">Create a scoped Bearer API key and let an agent read or update tickets.</p>
                    <a href="{{ route('settings.api-keys.index') }}" class="btn-secondary btn-xs mt-3">Manage API keys</a>
                </div>
            </aside>
        </div>
    </div>
@endsection
