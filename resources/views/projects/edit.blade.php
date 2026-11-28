@extends('layouts.app', ['pageTitle' => 'Edit project'])

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-5">
            <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-500 hover:text-slate-300">← {{ $project->name }}</a>
            <h2 class="mt-1 text-xl font-semibold text-slate-100">Edit project</h2>
        </div>

        <div class="card p-5">
            @include('projects._form', [
                'action' => route('projects.update', $project),
                'method' => 'PATCH',
            ])
        </div>
    </div>
@endsection
