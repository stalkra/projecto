@extends('layouts.app', ['pageTitle' => 'Projects'])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-widest text-slate-500">Project Management</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-100">{{ $archived ? 'Archived projects' : 'Projects' }}</h2>
                <p class="mt-1 text-sm text-slate-400">{{ $projects->total() }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }} visible to your role.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('projects.index', ['archived' => $archived ? 0 : 1]) }}" class="btn-secondary">{{ $archived ? 'Active projects' : 'Archived' }}</a>
                @if (request()->user()->role->canCreateProjects())
                    <a href="{{ route('projects.create') }}" class="btn-primary">New project</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('projects.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($archived)
                <input type="hidden" name="archived" value="1">
            @endif
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search projects…" class="input max-w-xs">
            <button type="submit" class="btn-secondary">Search</button>
            @if (request()->filled('search'))
                <a href="{{ route('projects.index', ['archived' => $archived ? 1 : 0]) }}" class="btn-ghost">Clear</a>
            @endif
        </form>

        @if ($projects->isEmpty())
            <x-empty title="No projects found" message="Create a project to start planning sprints, tickets and discussions.">
                @if (request()->user()->role->canCreateProjects())
                    <a href="{{ route('projects.create') }}" class="btn-primary btn-xs">Create project</a>
                @endif
            </x-empty>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($projects as $project)
                    @php
                        $total = max(1, $project->tickets_count);
                        $progress = (int) round(($project->closed_tickets_count / $total) * 100);
                    @endphp
                    <a href="{{ route('projects.show', $project) }}" class="card card-hover flex flex-col p-4">
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-md bg-slate-800 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-300">{{ $project->key }}</span>
                            <x-badge :color="$project->status->color()">{{ $project->status->label() }}</x-badge>
                        </div>
                        <h3 class="mt-2 truncate text-base font-semibold text-slate-100">{{ $project->name }}</h3>
                        <p class="mt-1 line-clamp-2 min-h-[2.5rem] text-xs text-slate-500">{{ $project->description ?: 'No description yet.' }}</p>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span>{{ $project->closed_tickets_count }}/{{ $project->tickets_count }} closed</span>
                                <span>{{ $progress }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-800">
                                <div class="h-full rounded-full bg-indigo-500" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-800 pt-3">
                            <div class="flex items-center gap-2">
                                <x-avatar :user="$project->owner" size="xs" />
                                <span class="text-[11px] text-slate-500">{{ $project->owner?->name }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-[11px] text-slate-500">
                                <span>{{ $project->members_count }} members</span>
                                @if ($project->target_date)
                                    <span>{{ $project->target_date->format('M j') }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{ $projects->links() }}
        @endif
    </div>
@endsection
