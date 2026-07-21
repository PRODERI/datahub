<?php

namespace App\Livewire\Catalogs;

use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\ProfileStatus;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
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

#[Title('Líneas de negocio')]
class BusinessLineCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [BusinessLine::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => BusinessLine::query()->forCompany($this->company->id))
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('slug'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (BusinessLine $record): array => $record->only(['nombre', 'slug', 'default_triggers_status_id', 'is_active']))
                    ->schema($this->formSchema())
                    ->action(function (BusinessLine $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (BusinessLine $record): void {
                        $this->authorize('delete', $record);
                        $this->deleteWithFriendlyError($record);
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear línea de negocio')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [BusinessLine::class, $this->company]);

                        BusinessLine::create([...$data, 'company_id' => $this->company->id]);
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
            Select::make('default_triggers_status_id')
                ->label('Estado que dispara por defecto')
                ->helperText('Si el webhook de compras crea un producto nuevo en esta línea de negocio (sku desconocido), hereda este estado. Opcional — si lo dejas vacío, se avisa por correo a los admins para que lo configuren manualmente.')
                ->options(fn () => ProfileStatus::forCompany($this->company->id)->active()->pluck('nombre', 'id')),
            Toggle::make('is_active')->label('Activo')->default(true),
        ];
    }

    protected function deleteWithFriendlyError(BusinessLine $record): void
    {
        try {
            $record->delete();

            Notification::make()->title('Eliminado')->success()->send();
        } catch (QueryException $e) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body('Tiene datos relacionados (productos). Desactívala en vez de eliminarla.')
                ->danger()
                ->send();
        }
    }

    public function render(): View
    {
        return view('livewire.catalogs.business-line-crud');
    }
}
