<?php

namespace App\Livewire\Profiles;

use App\Models\FormSubmission;
use App\Models\Profile;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FormSubmissionsTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public Profile $profile;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->profile->formSubmissions()->getQuery())
            ->columns([
                TextColumn::make('form.nombre')->label('Formulario')->placeholder('—'),
                TextColumn::make('procedencia')->label('Procedencia')->placeholder('—'),
                TextColumn::make('submitted_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('verPayload')
                    ->label('Ver registro')
                    ->icon(Heroicon::Eye)
                    ->modalHeading('Datos recibidos del formulario')
                    ->modalWidth('4xl')
                    ->modalContent(fn (FormSubmission $record) => view(
                        'livewire.profiles.form-submission-payload',
                        $this->presentSubmission($record),
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ]);
    }

    /**
     * Convierte la carga técnica del formulario en datos entendibles para el equipo comercial.
     *
     * @return array{contactName: string, contactSummary: string, contactFields: array<int, array<string, mixed>>, registrationFields: array<int, array<string, string>>, customFields: array<int, array<string, string>>}
     */
    private function presentSubmission(FormSubmission $submission): array
    {
        $payload = $submission->raw_payload ?? [];
        $profile = (array) ($payload['profile'] ?? []);

        $contactLabels = [
            'nombre_completo' => 'Nombre completo',
            'document_type' => 'Tipo de documento',
            'numero_documento' => 'Número de documento',
            'email' => 'Correo electrónico',
            'telefono' => 'Teléfono',
            'ciudad' => 'Ciudad',
            'pais' => 'País',
        ];

        $contactFields = [];

        foreach ($contactLabels as $key => $label) {
            if (array_key_exists($key, $profile)) {
                $contactFields[] = [
                    'label' => $label,
                    'value' => $this->displayValue($profile[$key]),
                    'is_mono' => in_array($key, ['numero_documento', 'telefono'], true),
                ];
            }
        }

        foreach (array_diff_key($profile, $contactLabels) as $key => $value) {
            $contactFields[] = [
                'label' => $this->humanizeLabel($key),
                'value' => $this->displayValue($value),
                'is_mono' => false,
            ];
        }

        return [
            'contactName' => $this->displayValue($profile['nombre_completo'] ?? null),
            'contactSummary' => collect([
                $profile['document_type'] ?? null,
                $profile['numero_documento'] ?? null,
                $profile['email'] ?? null,
            ])->filter()->implode(' · '),
            'contactFields' => $contactFields,
            'registrationFields' => [
                ['label' => 'Procedencia', 'value' => $this->displayValue($payload['procedencia'] ?? null)],
                ['label' => 'Fecha de envío', 'value' => $submission->submitted_at->format('d/m/Y · H:i')],
            ],
            'customFields' => collect((array) ($payload['custom_fields'] ?? []))
                ->map(fn ($value, $key) => [
                    'label' => $this->humanizeLabel($key),
                    'value' => $this->displayValue($value),
                ])
                ->values()
                ->all(),
        ];
    }

    private function humanizeLabel(string $key): string
    {
        return match ($key) {
            'empresa' => 'Empresa',
            'cargo' => 'Cargo',
            'acepta_politica' => 'Acepta política',
            'origen_campana' => 'Origen de campaña',
            default => Str::of($key)->replace(['_', '-'], ' ')->headline()->toString(),
        };
    }

    private function displayValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_array($value)) {
            return collect($value)
                ->map(fn ($item) => $this->displayValue($item))
                ->implode(' · ');
        }

        return filled($value) ? (string) $value : '—';
    }

    public function render(): View
    {
        return view('livewire.profiles.form-submissions-table');
    }
}
