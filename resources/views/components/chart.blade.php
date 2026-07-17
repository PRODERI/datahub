@props(['type', 'labels', 'datasets', 'options' => []])

<div
    wire:ignore
    x-data="chartWidget(@js($type), @js($labels), @js($datasets), @js($options))"
    x-destroy="destroy()"
    class="relative h-72 w-full"
>
    <canvas x-ref="canvas"></canvas>
</div>
