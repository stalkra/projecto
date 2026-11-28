@extends('layouts.app', ['pageTitle' => $project->name.' · '.$sprint->name])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('projects.sprints.index', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← Sprints</a>
                <div class="mt-1 flex items-center gap-2">
                    <h2 class="text-xl font-semibold text-slate-100">{{ $sprint->name }}</h2>
                    <x-badge :color="$sprint->status->color()">{{ $sprint->status->label() }}</x-badge>
                </div>
                <p class="mt-1 text-sm text-slate-400">{{ $sprint->description ?: 'No description.' }}</p>
                <p class="mt-1 text-[11px] text-slate-500">{{ $sprint->start_date?->format('M j, Y') ?? 'No start' }} → {{ $sprint->end_date?->format('M j, Y') ?? 'No end' }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('projects.board', ['project' => $project, 'sprint' => $sprint->id]) }}" class="btn-secondary">Board</a>
                @if ($canCreate)
                    <a href="{{ route('projects.tickets.create', ['project' => $project, 'sprint_id' => $sprint->id]) }}" class="btn-primary">New ticket</a>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (\App\Enums\TicketStatus::cases() as $status)
                <span class="badge {{ \App\Support\Ui::badge($status->color()) }}">{{ $status->label() }} · {{ $counts[$status->value] ?? 0 }}</span>
            @endforeach
        </div>

        @if ($canManage)
            <details class="card p-4">
                <summary class="cursor-pointer text-sm font-semibold text-slate-200">Edit sprint</summary>
                <form method="POST" action="{{ route('projects.sprints.update', [$project, $sprint]) }}" class="mt-4 grid gap-3 md:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    <div class="md:col-span-2">
                        <label class="label" for="name">Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $sprint->name) }}" required class="input">
                    </div>
                    <div>
                        <label class="label" for="start_date">Start date</label>
                        <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $sprint->start_date?->toDateString()) }}" class="input">
                    </div>
                    <div>
                        <label class="label" for="end_date">End date</label>
                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $sprint->end_date?->toDateString()) }}" class="input">
                    </div>
                    <div>
                        <label class="label" for="status">Status</label>
                        <select id="status" name="status" class="input">
                            @foreach (\App\Enums\SprintStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $sprint->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="label" for="description">Description</label>
                        <textarea id="description" name="description" rows="2" class="input">{{ old('description', $sprint->description) }}</textarea>
                    </div>
                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" class="btn-primary">Save changes</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('projects.sprints.archive', [$project, $sprint]) }}" class="mt-4 border-t border-slate-800 pt-3" data-confirm="Archive this sprint? Tickets stay linked to it.">
                    @csrf
                    <button type="submit" class="btn-danger">Archive sprint</button>
                </form>
            </details>
        @endif

        <form method="GET" action="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="card flex flex-wrap items-end gap-2 p-3">
            <div class="min-w-[180px] flex-1">
                <label class="label" for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Key or title…" class="input input-sm">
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
        </form>

        <div class="card overflow-hidden">
            @if ($tickets->isEmpty())
                <div class="p-4">
                    <x-empty title="No tickets in this sprint" message="Add tickets from the backlog or create a new one." />
                </div>
            @else
                <x-ticket-table :tickets="$tickets" :sprint-options="$project->sprints()->active()->orderBy('position')->get()" />
            @endif
        </div>

        {{ $tickets->links() }}
    </div>
@endsection
