<?php

namespace App\Livewire\Catalogs;

use App\Models\Company;
use App\Models\LeadSource;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Fuentes de leads')]
class LeadSourceCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [LeadSource::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => LeadSource::query()->forCompany($this->company->id))
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('slug'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (LeadSource $record): array => $record->only(['nombre', 'slug', 'color', 'is_active']))
                    ->schema($this->formSchema())
                    ->action(function (LeadSource $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (LeadSource $record): void {
                        $this->authorize('delete', $record);
                        $this->deleteWithFriendlyError($record);
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear fuente de leads')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [LeadSource::class, $this->company]);

                        LeadSource::create([...$data, 'company_id' => $this->company->id]);
                    }),
            ]);
    }

    /**
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    protected function formSchema(): array
    {
        return [
            TextInput::make('nombre')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
            TextInput::make('slug')->required(),
            ColorPicker::make('color')
                ->label('Color (punto de origen en los badges)')
                ->default('#8B8578'),
            Toggle::make('is_active')->label('Activo')->default(true),
        ];
    }

    /**
     * Un intento de hard-delete sobre un catálogo con relaciones (los
     * modelos hijos usan restrictOnDelete) debe fallar limpio como error de
     * validación en el panel, no como 500.
     */
    protected function deleteWithFriendlyError(LeadSource $record): void
    {
        try {
            $record->delete();

            Notification::make()->title('Eliminado')->success()->send();
        } catch (QueryException $e) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body('Tiene datos relacionados (formularios). Desactívalo en vez de eliminarlo.')
                ->danger()
                ->send();
        }
    }

    public function render(): View
    {
        return view('livewire.catalogs.lead-source-crud');
    }
}
