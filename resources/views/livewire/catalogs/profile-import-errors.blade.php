@if (empty($errors))
    <flux:text>{{ __('Sin errores registrados.') }}</flux:text>
@else
    <div class="max-h-96 space-y-2 overflow-y-auto">
        @foreach ($errors as $error)
            <div class="rounded-lg border border-hairline p-3">
                <flux:text class="font-mono text-subtle">{{ __('Fila') }} {{ $error['fila'] ?? '—' }}</flux:text>
                <flux:text>{{ $error['mensaje'] ?? '' }}</flux:text>
            </div>
        @endforeach
    </div>
@endif
