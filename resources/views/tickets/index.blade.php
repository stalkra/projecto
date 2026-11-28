@extends('layouts.app', ['pageTitle' => $project->name.' · Tickets'])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Tasks &amp; tickets</h2>
                <p class="mt-1 text-sm text-slate-400">{{ $tickets->total() }} {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }} in {{ $project->key }}.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('projects.board', $project) }}" class="btn-secondary">Kanban</a>
                @if ($canCreate)
                    <a href="{{ route('projects.tickets.create', $project) }}" class="btn-primary">New ticket</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('projects.tickets.index', $project) }}" class="card flex flex-wrap items-end gap-2 p-3">
            <div class="min-w-[180px] flex-1">
                <label class="label" for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Key, title or description…" class="input input-sm">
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
            <div>
                <label class="label" for="assignee">Assignee</label>
                <select id="assignee" name="assignee" class="input input-sm" data-auto-submit>
                    <option value="">Anyone</option>
                    <option value="unassigned" @selected(($filters['assignee'] ?? '') === 'unassigned')>Unassigned</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((string) ($filters['assignee'] ?? '') === (string) $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="sprint">Sprint</label>
                <select id="sprint" name="sprint" class="input input-sm" data-auto-submit>
                    <option value="">All</option>
                    <option value="backlog" @selected(($filters['sprint'] ?? '') === 'backlog')>Backlog</option>
                    @foreach ($sprints as $sprint)
                        <option value="{{ $sprint->id }}" @selected((string) ($filters['sprint'] ?? '') === (string) $sprint->id)>{{ $sprint->name }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-1.5 pb-1.5 text-xs text-slate-400">
                <input type="checkbox" name="archived" value="1" @checked(($filters['archived'] ?? '0') === '1') class="rounded border-slate-700 bg-slate-950 text-indigo-500">
                Archived
            </label>
            <button type="submit" class="btn-secondary btn-xs">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('projects.tickets.index', $project) }}" class="btn-ghost btn-xs">Clear</a>
            @endif
        </form>

        <div class="card overflow-hidden">
            @if ($tickets->isEmpty())
                <div class="p-4">
                    <x-empty title="No tickets match" message="Adjust your filters or create a new ticket.">
                        @if ($canCreate)
                            <a href="{{ route('projects.tickets.create', $project) }}" class="btn-primary btn-xs">Create ticket</a>
                        @endif
                    </x-empty>
                </div>
            @else
                <x-ticket-table :tickets="$tickets" :sprint-options="$sprints" />
            @endif
        </div>

        {{ $tickets->links() }}
    </div>
@endsection
