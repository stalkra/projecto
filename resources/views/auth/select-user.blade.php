@extends('layouts.guest')

@section('title', 'Choose a user')

@section('content')
    <div class="card p-6">
        <h1 class="text-lg font-semibold text-slate-100">Choose an acting user</h1>
        <p class="mt-1 text-sm text-slate-400">
            Pick a dummy user to explore the workspace with that role. This simulation never replaces real authentication.
        </p>

        @if (! $enabled)
            <div class="mt-4 rounded-lg border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                Dummy users are disabled in this environment. Sign in with a real account instead.
            </div>
        @elseif ($users->isEmpty())
            <div class="mt-4 rounded-lg border border-slate-800 bg-slate-900 px-4 py-3 text-sm text-slate-400">
                No dummy users exist yet. Run <code class="text-amber-200">php artisan db:seed</code> or ask an admin to create one.
            </div>
        @else
            <div class="mt-5 grid gap-2 sm:grid-cols-2">
                @foreach ($users as $user)
                    <form method="POST" action="{{ route('acting.store', $user) }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/60 p-3 text-left transition hover:border-indigo-500/40 hover:bg-slate-900">
                            <x-avatar :user="$user" size="md" />
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-slate-100">{{ $user->name }}</span>
                                <span class="block truncate text-[11px] text-slate-500">{{ $user->role->label() }}{{ $user->title ? ' · '.$user->title : '' }}</span>
                            </span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif

        <div class="mt-6 flex items-center justify-between border-t border-slate-800 pt-4">
            <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-300 hover:text-indigo-200">Sign in with a real account →</a>
            <span class="text-[11px] text-slate-600">Dummy mode</span>
        </div>
    </div>
@endsection
