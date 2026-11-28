@extends('layouts.app', ['pageTitle' => 'New ticket · '.$project->name])

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-5">
            <a href="{{ route('projects.tickets.index', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }} tickets</a>
            <h2 class="mt-1 text-xl font-semibold text-slate-100">Create a ticket</h2>
            <p class="mt-1 text-sm text-slate-400">A human-readable ID such as {{ $project->key }}-001 is assigned automatically.</p>
        </div>

        @include('tickets._form', [
            'ticket' => null,
            'project' => $project,
            'defaultParentId' => $defaultParentId ?? null,
            'defaultSprintId' => $defaultSprintId ?? null,
        ])
    </div>
@endsection
