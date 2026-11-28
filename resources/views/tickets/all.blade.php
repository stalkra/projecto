@extends('layouts.app', ['pageTitle' => 'All Tasks & Tickets'])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-widest text-slate-500">Workspace</p>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">All tasks &amp; tickets</h2>
                <p class="mt-1 text-sm text-slate-400">{{ $tickets->total() }} {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }} across your visible projects.</p>
            </div>
            @if (request()->user()->role->canCreateProjects() && $projects->isNotEmpty())
                <a href="{{ route('projects.tickets.create', $projects->first()) }}" class="btn-primary">New ticket</a>
            @endif
        </div>

        <form method="GET" action="{{ route('tickets.all') }}" class="card flex flex-wrap items-end gap-2 p-3">
            <div class="min-w-[180px] flex-1">
                <label class="label" for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Key, title or description…" class="input input-sm">
            </div>
            <div>
                <label class="label" for="project">Project</label>
                <select id="project" name="project" class="input input-sm" data-auto-submit>
                    <option value="">All projects</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) ($filters['project'] ?? '') === (string) $project->id)>{{ $project->key }} · {{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="type">Type</label>
                <select id="type" name="type" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="priority">Priority</label>
                <select id="priority" name="priority" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-1.5 pb-1.5 text-xs text-slate-400">
                <input type="checkbox" name="archived" value="1" @checked(($filters['archived'] ?? '0') === '1') class="rounded border-slate-700 bg-slate-950 text-indigo-500">
                Archived
            </label>
            <button type="submit" class="btn-secondary btn-xs">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('tickets.all') }}" class="btn-ghost btn-xs">Clear</a>
            @endif
        </form>

        <div class="card overflow-hidden">
            @if ($tickets->isEmpty())
                <div class="p-4">
                    <x-empty title="No tickets found" message="Adjust the filters or create a ticket in one of your projects." />
                </div>
            @else
                <x-ticket-table :tickets="$tickets" :show-project="true" />
            @endif
        </div>

        {{ $tickets->links() }}
    </div>
@endsection
