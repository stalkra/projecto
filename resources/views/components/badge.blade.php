@props(['color' => 'slate'])

<span {{ $attributes->merge(['class' => 'badge '.\App\Support\Ui::badge($color)]) }}>
    {{ $slot }}
</span>
