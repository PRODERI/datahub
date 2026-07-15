<?php

namespace App\Livewire\MergeCandidates;

use App\Models\Company;
use App\Models\ProfileMergeCandidate;
use App\Services\ProfileMergeService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Perfiles duplicados')]
class MergeCandidateIndex extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [ProfileMergeCandidate::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ProfileMergeCandidate::query()
                ->forCompany($this->company->id)
                ->pending())
            ->columns([
                TextColumn::make('profileA.nombre_completo')->label('Perfil A'),
                TextColumn::make('profileA.numero_documento')->label('Documento A')->placeholder('—'),
                TextColumn::make('profileA.email')->label('Email A')->placeholder('—'),
                TextColumn::make('profileB.nombre_completo')->label('Perfil B'),
                TextColumn::make('profileB.numero_documento')->label('Documento B')->placeholder('—'),
                TextColumn::make('profileB.email')->label('Email B')->placeholder('—'),
                TextColumn::make('matched_by')->label('Coincide por')->badge(),
            ])
            ->recordActions([
                Action::make('fusionar')
                    ->label('Fusionar')
                    ->color('success')
                    ->schema(fn (ProfileMergeCandidate $record) => [
                        Radio::make('kept_profile_id')
                            ->label('¿Cuál perfil se conserva?')
                            ->options([
                                $record->profile_id_a => "Perfil A — {$record->profileA->nombre_completo} ({$record->profileA->numero_documento} / {$record->profileA->email})",
                                $record->profile_id_b => "Perfil B — {$record->profileB->nombre_completo} ({$record->profileB->numero_documento} / {$record->profileB->email})",
                            ])
                            ->required(),
                    ])
                    ->action(function (ProfileMergeCandidate $record, array $data, ProfileMergeService $profileMergeService): void {
                        $this->authorize('resolve', $record);

                        $merged = $profileMergeService->merge($record, $data['kept_profile_id'], auth()->user());

                        $counts = collect($merged->moved_records)->map(fn (array $ids) => count($ids));

                        Notification::make()
                            ->title('Perfiles fusionados')
                            ->body(
                                "Movido: {$counts['form_submissions']} formularios, {$counts['profile_comments']} comentarios, ".
                                "{$counts['profile_products']} compras, {$counts['profile_status_history']} cambios de estado."
                            )
                            ->success()
                            ->send();
                    }),
                Action::make('descartar')
                    ->label('Descartar')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (ProfileMergeCandidate $record, ProfileMergeService $profileMergeService): void {
                        $this->authorize('resolve', $record);

                        $profileMergeService->reject($record, auth()->user());

                        Notification::make()->title('Candidato descartado')->success()->send();
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.merge-candidates.merge-candidate-index');
    }
}
