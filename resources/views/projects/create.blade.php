@extends('layouts.app', ['pageTitle' => 'New project'])

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-5">
            <a href="{{ route('projects.index') }}" class="text-xs text-slate-500 hover:text-slate-300">← Projects</a>
            <h2 class="mt-1 text-xl font-semibold text-slate-100">Create a project</h2>
            <p class="mt-1 text-sm text-slate-400">Projects group tickets, sprints, members and API access.</p>
        </div>

        <div class="card p-5">
            @include('projects._form', [
                'action' => route('projects.store'),
                'method' => 'POST',
                'project' => null,
            ])
        </div>
    </div>
@endsection
