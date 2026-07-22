<?php

namespace App\Livewire\Emails;

use App\Enums\TriggerType;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRun;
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
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Solo lectura: no hay Policy propia de creación/edición sobre los runs —
 * reutiliza viewAny de EmailCampaign (si puedes ver campañas, puedes ver
 * su historial de disparos).
 */
#[Title('Historial de envíos')]
class EmailCampaignLogIndex extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [EmailCampaign::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => EmailCampaignRun::query()
                ->whereHas('campaign', fn (Builder $q) => $q->forCompany($this->company->id))
                ->with('campaign'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('campaign.nombre')->label('Campaña'),
                TextColumn::make('trigger_type')->label('Disparo')->badge()->formatStateUsing(fn (TriggerType $state) => $state->label()),
                TextColumn::make('total_profiles')->label('Total'),
                TextColumn::make('sent_count')->label('Enviados'),
                TextColumn::make('failed_count')->label('Fallidos'),
                TextColumn::make('started_at')->label('Encolado el')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('verDetalle')
                    ->label('Ver detalle')
                    ->color('gray')
                    ->icon(Heroicon::MagnifyingGlass)
                    ->modalHeading('Detalle de envíos')
                    ->modalContent(fn (EmailCampaignRun $record) => view('livewire.emails.email-campaign-run-detail', [
                        'logs' => $record->logs()->with('profile')->latest()->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ]);
    }

    public function render(): View
    {
        return view('livewire.emails.email-campaign-log-index');
    }
}
