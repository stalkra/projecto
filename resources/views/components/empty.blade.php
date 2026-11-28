@props(['title' => 'Nothing here yet', 'message' => null, 'icon' => '◇'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-800 bg-slate-900/30 px-6 py-12 text-center']) }}>
    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-slate-800 text-lg text-slate-500">{{ $icon }}</div>
    <p class="text-sm font-medium text-slate-300">{{ $title }}</p>
    @if ($message)
        <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $message }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
