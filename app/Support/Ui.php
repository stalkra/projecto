<?php

namespace App\Support;

class Ui
{
    public static function badge(string $color): string
    {
        return match ($color) {
            'emerald' => 'bg-emerald-500/10 text-emerald-300 ring-emerald-500/25',
            'sky' => 'bg-sky-500/10 text-sky-300 ring-sky-500/25',
            'violet' => 'bg-violet-500/10 text-violet-300 ring-violet-500/25',
            'amber' => 'bg-amber-500/10 text-amber-300 ring-amber-500/25',
            'rose' => 'bg-rose-500/10 text-rose-300 ring-rose-500/25',
            'indigo' => 'bg-indigo-500/10 text-indigo-300 ring-indigo-500/25',
            'zinc' => 'bg-zinc-500/10 text-zinc-300 ring-zinc-500/25',
            default => 'bg-slate-500/10 text-slate-300 ring-slate-500/25',
        };
    }

    public static function dot(string $color): string
    {
        return match ($color) {
            'emerald' => 'bg-emerald-400',
            'sky' => 'bg-sky-400',
            'violet' => 'bg-violet-400',
            'amber' => 'bg-amber-400',
            'rose' => 'bg-rose-400',
            'indigo' => 'bg-indigo-400',
            default => 'bg-slate-400',
        };
    }

    public static function bar(string $color): string
    {
        return match ($color) {
            'emerald' => 'bg-emerald-500',
            'sky' => 'bg-sky-500',
            'violet' => 'bg-violet-500',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-rose-500',
            'indigo' => 'bg-indigo-500',
            default => 'bg-slate-500',
        };
    }
}
