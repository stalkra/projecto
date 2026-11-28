@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="card p-6">
        <h1 class="text-lg font-semibold text-slate-100">Sign in</h1>
        <p class="mt-1 text-sm text-slate-400">Production authentication. Dummy users remain available separately.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input" autocomplete="email">
                <x-field-error name="email" />
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input id="password" name="password" type="password" required class="input" autocomplete="current-password">
                <x-field-error name="password" />
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-400">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-700 bg-slate-950 text-indigo-500">
                Remember me
            </label>
            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>

        @if (app()->environment('local'))
            <div class="mt-5 rounded-lg border border-slate-800 bg-slate-950/60 p-3 text-[11px] text-slate-500">
                Seeded admin: <span class="text-slate-300">admin@projecto.test</span> / <span class="text-slate-300">password</span>
            </div>
        @endif

        <div class="mt-5 border-t border-slate-800 pt-4">
            <a href="{{ route('acting.select') }}" class="text-sm font-medium text-indigo-300 hover:text-indigo-200">← Continue as a dummy user</a>
        </div>
    </div>
@endsection
