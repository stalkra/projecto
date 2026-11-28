@extends('layouts.app', ['pageTitle' => 'Edit '.$ticket->key])

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-5">
            <a href="{{ route('tickets.show', $ticket) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $ticket->key }}</a>
            <h2 class="mt-1 text-xl font-semibold text-slate-100">Edit {{ $ticket->key }}</h2>
            <p class="mt-1 text-sm text-slate-400">{{ $ticket->title }}</p>
        </div>

        @include('tickets._form', [
            'ticket' => $ticket,
            'project' => $project,
            'defaultParentId' => null,
            'defaultSprintId' => null,
        ])
    </div>
@endsection
