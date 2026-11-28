@extends('layouts.app', ['pageTitle' => $project->name])

@php
    $totalTickets = array_sum($statusCounts);
    $closedTickets = $statusCounts['closed'] ?? 0;
    $progress = $totalTickets > 0 ? (int) round(($closedTickets / $totalTickets) * 100) : 0;
@endphp

@section('content')
    <div class="space-y-6">
        <div class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-slate-800 px-2 py-0.5 font-mono text-xs font-semibold text-slate-300">{{ $project->key }}</span>
                        <x-badge :color="$project->status->color()">{{ $project->status->label() }}</x-badge>
                        @if ($project->isArchived())
                            <x-badge color="slate">Archived</x-badge>
                        @endif
                    </div>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-100">{{ $project->name }}</h2>
                    <p class="mt-1 max-w-3xl text-sm text-slate-400">{{ $project->description ?: 'No description yet.' }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
                        <span class="flex items-center gap-1.5"><x-avatar :user="$project->owner" size="xs" /> Owner: {{ $project->owner?->name }}</span>
                        @if ($project->start_date)<span>Started {{ $project->start_date->format('M j, Y') }}</span>@endif
                        @if ($project->target_date)<span>Target {{ $project->target_date->format('M j, Y') }}</span>@endif
                        <span>Created {{ $project->created_at?->format('M j, Y') }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('projects.board', $project) }}" class="btn-secondary">Kanban</a>
                    <a href="{{ route('projects.backlog', $project) }}" class="btn-secondary">Backlog</a>
                    @if ($can['createTicket'])
                        <a href="{{ route('projects.tickets.create', $project) }}" class="btn-primary">New ticket</a>
                    @endif
                    @if ($can['update'])
                        <a href="{{ route('projects.edit', $project) }}" class="btn-ghost">Edit</a>
                    @endif
                    @if ($can['update'] && ! $project->isArchived())
                        <form method="POST" action="{{ route('projects.archive', $project) }}" data-confirm="Archive this project? Tickets remain available in archived views.">
                            @csrf
                            <button type="submit" class="btn-danger">Archive</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="mt-5 border-t border-slate-800 pt-4">
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span>{{ $closedTickets }} of {{ $totalTickets }} tickets closed</span>
                    <span>{{ $progress }}% complete</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-800">
                    <div class="h-full rounded-full bg-indigo-500" style="width: {{ $progress }}%"></div>
                </div>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Total tickets" :value="$totalTickets" hint="Excluding archived" />
            <x-stat label="Open" :value="$totalTickets - $closedTickets" hint="Not closed" />
            <x-stat label="Members" :value="$project->members->count()" hint="Including owner" />
            <x-stat label="Active sprints" :value="$sprints->count()" hint="Planned or active" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <section class="card">
                    <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Workflow distribution</h3>
                        <a href="{{ route('projects.board', $project) }}" class="text-xs text-indigo-300 hover:text-indigo-200">Open board</a>
                    </div>
                    <div class="space-y-3 p-4">
                        @foreach ($statusCounts as $statusValue => $count)
                            @php
                                $status = \App\Enums\TicketStatus::from($statusValue);
                                $width = $totalTickets > 0 ? (int) round(($count / $totalTickets) * 100) : 0;
                            @endphp
                            <div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="flex items-center gap-2 text-slate-300">
                                        <span class="h-1.5 w-1.5 rounded-full {{ \App\Support\Ui::dot($status->color()) }}"></span>
                                        {{ $status->label() }}
                                    </span>
                                    <span class="text-slate-500">{{ $count }}</span>
                                </div>
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full rounded-full {{ \App\Support\Ui::bar($status->color()) }}" style="width: {{ $width }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="card">
                    <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Recently updated tickets</h3>
                        <a href="{{ route('projects.tickets.index', $project) }}" class="text-xs text-indigo-300 hover:text-indigo-200">All tickets</a>
                    </div>

                    @if ($recentTickets->isEmpty())
                        <div class="p-4">
                            <x-empty title="No tickets yet" message="Create the first ticket for this project.">
                                @if ($can['createTicket'])
                                    <a href="{{ route('projects.tickets.create', $project) }}" class="btn-primary btn-xs">Create ticket</a>
                                @endif
                            </x-empty>
                        </div>
                    @else
                        <div class="divide-y divide-slate-800">
                            @foreach ($recentTickets as $ticket)
                                <a href="{{ route('tickets.show', $ticket) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-900/70">
                                    <span class="w-16 shrink-0 font-mono text-[11px] text-slate-500">{{ $ticket->key }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm text-slate-200">{{ $ticket->title }}</span>
                                        <span class="block text-[11px] text-slate-500">{{ $ticket->sprint?->name ?? 'Backlog' }}</span>
                                    </span>
                                    <x-badge :color="$ticket->priority->color()">{{ $ticket->priority->label() }}</x-badge>
                                    <x-badge :color="$ticket->status->color()">{{ $ticket->status->label() }}</x-badge>
                                    <x-avatar :user="$ticket->assignee" size="xs" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="space-y-4">
                <section class="card">
                    <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Members</h3>
                        @if ($can['manageMembers'])
                            <a href="{{ route('projects.members.index', $project) }}" class="text-xs text-indigo-300 hover:text-indigo-200">Manage</a>
                        @endif
                    </div>
                    <div class="divide-y divide-slate-800/70">
                        @foreach ($project->members as $member)
                            <div class="flex items-center gap-2.5 px-4 py-2.5">
                                <x-avatar :user="$member" size="sm" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-slate-200">{{ $member->name }}</p>
                                    <p class="truncate text-[10px] text-slate-500">{{ \App\Enums\ProjectRole::from($member->pivot->role)->label() }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="card">
                    <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Sprints / batches</h3>
                        <a href="{{ route('projects.sprints.index', $project) }}" class="text-xs text-indigo-300 hover:text-indigo-200">View</a>
                    </div>
                    @if ($sprints->isEmpty())
                        <p class="px-4 py-5 text-center text-xs text-slate-500">No active sprints.</p>
                    @else
                        <div class="divide-y divide-slate-800/70">
                            @foreach ($sprints as $sprint)
                                <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="block px-4 py-3 hover:bg-slate-900/70">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-xs font-medium text-slate-200">{{ $sprint->name }}</span>
                                        <x-badge :color="$sprint->status->color()">{{ $sprint->status->label() }}</x-badge>
                                    </div>
                                    <p class="mt-1 text-[10px] text-slate-500">{{ $sprint->closed_count }}/{{ $sprint->tickets_count }} closed · {{ $sprint->end_date?->format('M j') ?? 'No end date' }}</p>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="card">
                    <div class="border-b border-slate-800 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-200">Project activity</h3>
                    </div>
                    @if ($activity->isEmpty())
                        <p class="px-4 py-5 text-center text-xs text-slate-500">No activity yet.</p>
                    @else
                        <div class="divide-y divide-slate-800/70">
                            @foreach ($activity as $log)
                                <div class="flex gap-2.5 px-4 py-2.5">
                                    <x-avatar :user="$log->actor" size="xs" />
                                    <div class="min-w-0">
                                        <p class="text-[11px] text-slate-400">
                                            <span class="font-medium text-slate-300">{{ $log->actor?->name ?? 'System' }}</span>
                                            {{ $log->label() }}
                                        </p>
                                        <a href="{{ route('tickets.show', $log->ticket) }}" class="block truncate text-[10px] text-indigo-300">{{ $log->ticket->key }}</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection
