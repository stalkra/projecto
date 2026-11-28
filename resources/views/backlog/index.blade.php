@extends('layouts.app', ['pageTitle' => $project->name.' · Backlog'])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Backlog</h2>
                <p class="mt-1 text-sm text-slate-400">Tickets not yet assigned to a sprint or batch. Move them into a sprint when you are ready to plan.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('projects.board', $project) }}" class="btn-secondary">Kanban</a>
                @if ($canCreate)
                    <a href="{{ route('projects.tickets.create', $project) }}" class="btn-primary">New ticket</a>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (\App\Enums\TicketStatus::cases() as $status)
                <span class="badge {{ \App\Support\Ui::badge($status->color()) }}">{{ $status->label() }} · {{ $statusCounts[$status->value] ?? 0 }}</span>
            @endforeach
        </div>

        <form method="GET" action="{{ route('projects.backlog', $project) }}" class="card flex flex-wrap items-end gap-2 p-3">
            <div class="min-w-[180px] flex-1">
                <label class="label" for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Key, title or description…" class="input input-sm">
            </div>
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="priority">Priority</label>
                <select id="priority" name="priority" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach (\App\Enums\TicketPriority::cases() as $priority)
                        <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="assignee">Assignee</label>
                <select id="assignee" name="assignee" class="input input-sm" data-auto-submit>
                    <option value="">Anyone</option>
                    <option value="unassigned" @selected(request('assignee') === 'unassigned')>Unassigned</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((string) request('assignee') === (string) $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-secondary btn-xs">Filter</button>
            @if (request()->hasAny(['search', 'status', 'priority', 'assignee', 'type']))
                <a href="{{ route('projects.backlog', $project) }}" class="btn-ghost btn-xs">Clear</a>
            @endif
        </form>

        <div class="card overflow-hidden">
            @if ($tickets->isEmpty())
                <div class="p-4">
                    <x-empty title="Backlog is clear" message="Every ticket is assigned to a sprint, or no tickets exist yet.">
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
