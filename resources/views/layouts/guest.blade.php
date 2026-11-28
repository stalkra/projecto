<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Welcome' }} · {{ config('app.name', 'Projecto') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="w-full max-w-lg">
        <div class="mb-6 flex items-center justify-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-500 font-bold text-white">P</span>
            <div>
                <p class="text-sm font-semibold text-slate-100">Projecto</p>
                <p class="text-[10px] uppercase tracking-widest text-slate-500">Project Management</p>
            </div>
        </div>

        @include('partials.flash')

        @yield('content')

        <p class="mt-6 text-center text-[11px] text-slate-600">Dummy-user simulation is separate from production authentication.</p>
    </div>
</body>
</html>
