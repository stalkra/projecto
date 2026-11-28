@props(['label', 'value', 'hint' => null, 'color' => 'indigo'])

<div class="card p-4">
    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
    <p class="mt-2 text-2xl font-semibold text-slate-100">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
