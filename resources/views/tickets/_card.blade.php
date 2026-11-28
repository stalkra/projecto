@props(['ticket', 'draggable' => false])

@php
    $overdue = $ticket->due_date && ! $ticket->isClosed() && $ticket->due_date->isPast();
@endphp

<a
    href="{{ route('tickets.show', $ticket) }}"
    data-kanban-card
    data-ticket-key="{{ $ticket->key }}"
    data-status="{{ $ticket->status->value }}"
    data-draggable="{{ $draggable ? 'true' : 'false' }}"
    draggable="{{ $draggable ? 'true' : 'false' }}"
    class="block cursor-pointer rounded-lg border border-slate-800 bg-slate-900 p-3 shadow-sm transition hover:border-slate-700 hover:bg-slate-800/80 {{ $draggable ? 'active:cursor-grabbing' : '' }}"
>
    <div class="flex items-center justify-between gap-2">
        <span class="font-mono text-[11px] text-slate-500">{{ $ticket->key }}</span>
        <span class="flex items-center gap-1">
            <x-badge :color="$ticket->type->color()">{{ $ticket->type->icon() }} {{ $ticket->type->label() }}</x-badge>
            <x-badge :color="$ticket->priority->color()">{{ $ticket->priority->label() }}</x-badge>
        </span>
    </div>

    <p class="mt-2 line-clamp-2 text-sm font-medium leading-5 text-slate-200">{{ $ticket->title }}</p>

    @if ($ticket->labels->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-1">
            @foreach ($ticket->labels->take(3) as $label)
                <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-400">{{ $label->name }}</span>
            @endforeach
            @if ($ticket->labels->count() > 3)
                <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-500">+{{ $ticket->labels->count() - 3 }}</span>
            @endif
        </div>
    @endif

    <div class="mt-3 flex items-center justify-between border-t border-slate-800 pt-2">
        <div class="flex items-center gap-1.5 text-[10px] text-slate-500">
            @if ($ticket->sprint)
                <span class="truncate">{{ $ticket->sprint->name }}</span>
            @else
                <span>Backlog</span>
            @endif
            @if ($ticket->due_date)
                <span class="{{ $overdue ? 'font-medium text-rose-400' : '' }}">· {{ $ticket->due_date->format('M j') }}</span>
            @endif
        </div>
        <x-avatar :user="$ticket->assignee" size="xs" />
    </div>
</a>
