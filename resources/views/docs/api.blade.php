@extends('layouts.app', ['pageTitle' => 'API documentation'])

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <a href="{{ route('settings.api-keys.index') }}" class="text-xs text-slate-500 hover:text-slate-300">← API keys</a>
                <h2 class="mt-1 text-xl font-semibold text-slate-100">API v1 documentation</h2>
            </div>
            <a href="{{ route('settings.api-keys.index') }}" class="btn-secondary">Manage keys</a>
        </div>
        <div class="card prose-ticket max-w-none p-6">
            {!! \App\Support\Markdown::render($content) !!}
        </div>
    </div>
@endsection
