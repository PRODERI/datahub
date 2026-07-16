<?php

namespace App\Livewire\Profiles;

use App\Enums\TriggerType;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Services\ProfileStatusService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProfileStatusHistoryTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public Profile $profile;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->profile->statusHistory()->getQuery())
            ->columns([
                TextColumn::make('fromStatus.nombre')->label('Desde')->placeholder('—'),
                TextColumn::make('to_status_badge')
                    ->label('Hacia')
                    ->html()
                    ->getStateUsing(fn ($record) => view('components.status-badge', ['status' => $record->toStatus])->render()),
                TextColumn::make('trigger_type')->label('Disparado por')->formatStateUsing(fn (TriggerType $state) => $state->label()),
                TextColumn::make('changedByUser.name')->label('Comercial')->placeholder('Sistema'),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->extraCellAttributes(['class' => 'font-mono text-subtle']),
            ])
            ->toolbarActions([
                Action::make('cambiarEstado')
                    ->label('Cambiar estado')
                    ->schema([
                        Select::make('to_status_id')
                            ->label('Nuevo estado')
                            ->options(fn () => ProfileStatus::where('company_id', $this->profile->company_id)->active()->pluck('nombre', 'id'))
                            ->required(),
                        Textarea::make('note')->label('Nota (opcional)'),
                    ])
                    ->action(function (array $data, ProfileStatusService $profileStatusService): void {
                        $this->authorize('changeStatus', $this->profile);

                        $profileStatusService->change(
                            profile: $this->profile,
                            toStatusId: $data['to_status_id'],
                            trigger: TriggerType::Manual,
                            user: auth()->user(),
                            note: $data['note'] ?? null,
                        );
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-status-history-table');
    }
}
