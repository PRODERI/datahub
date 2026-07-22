@if ($logs->isEmpty())
    <flux:text>{{ __('Sin envíos registrados todavía.') }}</flux:text>
@else
    <div class="max-h-96 space-y-2 overflow-y-auto">
        @foreach ($logs as $log)
            <div class="rounded-lg border border-hairline p-3">
                <div class="flex items-center justify-between">
                    <flux:text class="font-medium">{{ $log->profile?->nombre_completo ?? __('Perfil eliminado') }}</flux:text>
                    <flux:badge :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
                </div>
                @if ($log->error)
                    <flux:text class="mt-1 text-subtle">{{ $log->error }}</flux:text>
                @endif
            </div>
        @endforeach
    </div>
@endif
