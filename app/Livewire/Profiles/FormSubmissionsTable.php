<?php

namespace App\Livewire\Profiles;

use App\Models\Profile;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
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
                    ->label('Ver datos')
                    ->icon(Heroicon::Eye)
                    ->modalContent(fn ($record) => view('livewire.profiles.form-submission-payload', ['payload' => $record->raw_payload]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ]);
    }

    public function render(): View
    {
        return view('livewire.profiles.form-submissions-table');
    }
}
