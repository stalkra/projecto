@props(['user' => null, 'size' => 'md'])

@php
    $sizes = [
        'xs' => 'h-6 w-6 text-[10px]',
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-9 w-9 text-xs',
        'lg' => 'h-12 w-12 text-sm',
    ];
@endphp

@if ($user)
    <span
        {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full font-semibold ring-1 ring-inset '.$sizes[$size].' '.$user->avatarClasses()]) }}
        title="{{ $user->name }}"
    >
        {{ $user->initials() }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full bg-slate-800 font-semibold text-slate-500 ring-1 ring-inset ring-slate-700 '.$sizes[$size]]) }}>?</span>
@endif
