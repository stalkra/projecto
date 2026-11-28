@extends('layouts.app', ['pageTitle' => $project->name.' · Kanban'])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Kanban board</h2>
                <p class="mt-1 text-sm text-slate-400">
                    @if ($canChangeStatus)
                        Drag cards between columns to update status. Every move is recorded in the activity timeline.
                    @else
                        You have read-only access to this board.
                    @endif
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('projects.backlog', $project) }}" class="btn-secondary">Backlog</a>
                @if ($canCreate)
                    <a href="{{ route('projects.tickets.create', $project) }}" class="btn-primary">New ticket</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('projects.board', $project) }}" class="card flex flex-wrap items-end gap-2 p-3">
            <div class="min-w-[180px] flex-1">
                <label class="label" for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Key or title…" class="input input-sm">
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
                <label class="label" for="priority">Priority</label>
                <select id="priority" name="priority" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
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
            <div>
                <label class="label" for="type">Type</label>
                <select id="type" name="type" class="input input-sm" data-auto-submit>
                    <option value="">Any</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-secondary btn-xs">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('projects.board', $project) }}" class="btn-ghost btn-xs">Clear</a>
            @endif
        </form>

        <div data-kanban class="flex gap-3 overflow-x-auto pb-4">
            @foreach ($statuses as $status)
                @php $cards = $columns[$status->value] ?? []; @endphp
                <section
                    data-kanban-column
                    data-status="{{ $status->value }}"
                    class="flex w-72 shrink-0 flex-col rounded-xl border border-slate-800 bg-slate-900/40"
                >
                    <header class="flex items-center justify-between border-b border-slate-800 px-3 py-2.5">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full {{ \App\Support\Ui::dot($status->color()) }}"></span>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-300">{{ $status->label() }}</h3>
                        </div>
                        <span data-kanban-count class="rounded-full bg-slate-800 px-2 py-0.5 text-[10px] font-medium text-slate-400">{{ count($cards) }}</span>
                    </header>

                    <div data-kanban-cards class="flex-1 space-y-2 p-2">
                        @foreach ($cards as $ticket)
                            @include('tickets._card', ['ticket' => $ticket, 'draggable' => $canChangeStatus])
                        @endforeach

                        @if (count($cards) === 0)
                            <p class="rounded-lg border border-dashed border-slate-800 px-3 py-6 text-center text-[11px] text-slate-600">No tickets</p>
                        @endif
                    </div>

                    @if ($canCreate)
                        <footer class="border-t border-slate-800 p-2">
                            <a href="{{ route('projects.tickets.create', array_filter(['project' => $project, 'sprint_id' => $filters['sprint'] ?? null])) }}" class="btn-ghost btn-xs w-full justify-start">+ Add ticket</a>
                        </footer>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
@endsection
