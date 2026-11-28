@props(['tickets', 'showProject' => false, 'sprintOptions' => null])

<div class="overflow-x-auto">
    <table class="min-w-full">
        <thead class="bg-slate-950/50">
            <tr>
                <th class="table-head">Key</th>
                <th class="table-head">Ticket</th>
                @if ($showProject)
                    <th class="table-head">Project</th>
                @endif
                <th class="table-head">Status</th>
                <th class="table-head">Priority</th>
                <th class="table-head">Assignee</th>
                <th class="table-head">Sprint</th>
                <th class="table-head">Updated</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach ($tickets as $ticket)
                <tr class="hover:bg-slate-900/50">
                    <td class="table-cell whitespace-nowrap font-mono text-[11px] text-slate-500">
                        <a href="{{ route('tickets.show', $ticket) }}" class="hover:text-indigo-300">{{ $ticket->key }}</a>
                    </td>
                    <td class="table-cell">
                        <a href="{{ route('tickets.show', $ticket) }}" class="block max-w-md truncate font-medium text-slate-200 hover:text-indigo-300">{{ $ticket->title }}</a>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <x-badge :color="$ticket->type->color()">{{ $ticket->type->icon() }} {{ $ticket->type->label() }}</x-badge>
                            @foreach ($ticket->labels->take(2) as $label)
                                <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-400">{{ $label->name }}</span>
                            @endforeach
                            @if ($ticket->parent)
                                <span class="text-[10px] text-slate-600">sub of {{ $ticket->parent->key }}</span>
                            @endif
                        </div>
                    </td>
                    @if ($showProject)
                        <td class="table-cell whitespace-nowrap text-xs">
                            <a href="{{ route('projects.show', $ticket->project) }}" class="text-slate-400 hover:text-indigo-300">{{ $ticket->project->key }}</a>
                        </td>
                    @endif
                    <td class="table-cell"><x-badge :color="$ticket->status->color()">{{ $ticket->status->label() }}</x-badge></td>
                    <td class="table-cell"><x-badge :color="$ticket->priority->color()">{{ $ticket->priority->label() }}</x-badge></td>
                    <td class="table-cell whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <x-avatar :user="$ticket->assignee" size="xs" />
                            <span class="text-xs text-slate-400">{{ $ticket->assignee?->name ?? 'Unassigned' }}</span>
                        </div>
                    </td>
                    <td class="table-cell whitespace-nowrap text-xs">
                        @if ($sprintOptions !== null && request()->user()->can('update', $ticket))
                            <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                                @csrf
                                @method('PATCH')
                                <select name="sprint_id" class="input input-sm w-36" data-auto-submit>
                                    <option value="">Backlog</option>
                                    @foreach ($sprintOptions as $sprint)
                                        <option value="{{ $sprint->id }}" @selected($ticket->sprint_id === $sprint->id)>{{ $sprint->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            <span class="text-slate-500">{{ $ticket->sprint?->name ?? 'Backlog' }}</span>
                        @endif
                    </td>
                    <td class="table-cell whitespace-nowrap text-[11px] text-slate-500">{{ $ticket->updated_at?->diffForHumans() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
