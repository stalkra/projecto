@extends('layouts.app', ['pageTitle' => $project->name.' · Sprints'])

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">Sprints / batches</h2>
                <p class="mt-1 text-sm text-slate-400">Plan work in time-boxed batches. Each sprint has its own task list and status counts.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('projects.sprints.index', ['project' => $project, 'archived' => $archived ? 0 : 1]) }}" class="btn-secondary">{{ $archived ? 'Active' : 'Archived' }}</a>
                <a href="{{ route('projects.board', $project) }}" class="btn-secondary">Kanban</a>
            </div>
        </div>

        @if ($canManage)
            <details class="card p-4" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer text-sm font-semibold text-slate-200">Create a sprint</summary>
                <form method="POST" action="{{ route('projects.sprints.store', $project) }}" class="mt-4 grid gap-3 md:grid-cols-2">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="label" for="name">Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="input" placeholder="Sprint 1">
                        <x-field-error name="name" />
                    </div>
                    <div>
                        <label class="label" for="start_date">Start date</label>
                        <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}" class="input">
                        <x-field-error name="start_date" />
                    </div>
                    <div>
                        <label class="label" for="end_date">End date</label>
                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" class="input">
                        <x-field-error name="end_date" />
                    </div>
                    <div>
                        <label class="label" for="status">Status</label>
                        <select id="status" name="status" class="input">
                            @foreach ($statuses as $status)
                                <option value="{{ $status['value'] }}" @selected(old('status', 'planned') === $status['value'])>{{ $status['label'] }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="status" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="label" for="description">Description</label>
                        <textarea id="description" name="description" rows="2" class="input">{{ old('description') }}</textarea>
                        <x-field-error name="description" />
                    </div>
                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" class="btn-primary">Create sprint</button>
                    </div>
                </form>
            </details>
        @endif

        @if ($sprints->isEmpty())
            <x-empty title="No sprints yet" message="Create a sprint to group tickets into a batch of work." />
        @else
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($sprints as $sprint)
                    @php
                        $total = max(1, $sprint->tickets_count);
                        $progress = (int) round(($sprint->closed_count / $total) * 100);
                    @endphp
                    <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="card card-hover p-4">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="truncate text-sm font-semibold text-slate-100">{{ $sprint->name }}</h3>
                            <x-badge :color="$sprint->status->color()">{{ $sprint->status->label() }}</x-badge>
                        </div>
                        <p class="mt-1 line-clamp-2 min-h-[2rem] text-xs text-slate-500">{{ $sprint->description ?: 'No description.' }}</p>
                        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                            <span>{{ $sprint->start_date?->format('M j') ?? '—' }} → {{ $sprint->end_date?->format('M j') ?? '—' }}</span>
                            <span>{{ $sprint->closed_count }}/{{ $sprint->tickets_count }}</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-800">
                            <div class="h-full rounded-full bg-indigo-500" style="width: {{ $progress }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
