<div class="space-y-6">
    <header class="rounded-xl border border-hairline bg-canvas p-5 sm:p-6">
        <p class="font-display text-xs font-semibold uppercase tracking-[0.16em] text-subtle">Registro de formulario</p>
        <flux:heading size="xl" class="mt-2 text-ink">{{ $contactName }}</flux:heading>

        @if ($contactSummary)
            <p class="mt-2 font-mono text-sm text-subtle">{{ $contactSummary }}</p>
        @endif
    </header>

    <section aria-labelledby="contacto-heading">
        <div class="mb-3 flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-lg bg-brand-primary/10 text-brand-primary">
                <flux:icon icon="user" class="size-4" aria-hidden="true" />
            </div>
            <flux:heading id="contacto-heading" size="lg">Datos de contacto</flux:heading>
        </div>

        @if (filled($contactFields))
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($contactFields as $field)
                    <div class="rounded-xl border border-hairline bg-white p-4">
                        <dt class="text-xs font-medium uppercase tracking-wide text-subtle">{{ $field['label'] }}</dt>
                        <dd @class(['mt-1.5 text-sm font-medium text-ink', 'font-mono' => $field['is_mono']])>{{ $field['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @else
            <p class="rounded-xl border border-dashed border-hairline p-4 text-sm text-subtle">No se recibieron datos de contacto.</p>
        @endif
    </section>

    <section class="rounded-xl bg-brand-primary p-5 text-white sm:p-6" aria-labelledby="registro-heading">
        <div class="mb-4 flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-lg bg-white/15">
                <flux:icon icon="calendar-days" class="size-4" aria-hidden="true" />
            </div>
            <flux:heading id="registro-heading" size="lg" class="text-white!">Información del registro</flux:heading>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            @foreach ($registrationFields as $field)
                <div class="border-l border-white/25 pl-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-white/65">{{ $field['label'] }}</dt>
                    <dd class="mt-1 text-sm font-medium text-white">{{ $field['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    @if (filled($customFields))
        <section aria-labelledby="adicional-heading">
            <div class="mb-3 flex items-center gap-2">
                <div class="flex size-8 items-center justify-center rounded-lg bg-brand-accent/15 text-brand-accent">
                    <flux:icon icon="clipboard-document-list" class="size-4" aria-hidden="true" />
                </div>
                <flux:heading id="adicional-heading" size="lg">Información adicional</flux:heading>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($customFields as $field)
                    <div class="rounded-xl border border-hairline bg-white p-4">
                        <dt class="text-xs font-medium uppercase tracking-wide text-subtle">{{ $field['label'] }}</dt>
                        <dd class="mt-1.5 text-sm font-medium text-ink">{{ $field['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif
</div>
