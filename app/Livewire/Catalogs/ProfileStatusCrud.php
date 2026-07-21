<?php

namespace App\Livewire\Catalogs;

use App\Models\Company;
use App\Models\ProfileStatus;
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

#[Title('Estados de perfil')]
class ProfileStatusCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [ProfileStatus::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ProfileStatus::query()->forCompany($this->company->id)->ordered())
            ->columns([
                TextColumn::make('nombre_badge')
                    ->label('Nombre')
                    ->html()
                    ->getStateUsing(fn (ProfileStatus $record) => view('components.status-badge', ['status' => $record])->render()),
                TextColumn::make('slug'),
                TextColumn::make('orden'),
                IconColumn::make('is_default')->label('Por defecto')->boolean(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (ProfileStatus $record): array => $record->only([
                        'nombre', 'slug', 'color', 'is_default', 'orden', 'is_active',
                    ]))
                    ->schema($this->formSchema())
                    ->action(function (ProfileStatus $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (ProfileStatus $record): void {
                        $this->authorize('delete', $record);
                        $this->deleteWithFriendlyError($record);
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear estado')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [ProfileStatus::class, $this->company]);

                        ProfileStatus::create([...$data, 'company_id' => $this->company->id]);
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
            ColorPicker::make('color')->default('#6b7280'),
            TextInput::make('orden')->numeric()->default(0),
            Toggle::make('is_default')
                ->label('Estado por defecto para perfiles nuevos')
                ->helperText('Solo debería haber un estado por defecto activo por empresa.'),
            Toggle::make('is_active')->label('Activo')->default(true),
        ];
    }

    protected function deleteWithFriendlyError(ProfileStatus $record): void
    {
        try {
            $record->delete();

            Notification::make()->title('Eliminado')->success()->send();
        } catch (QueryException $e) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body('Ya fue usado en historial de perfiles o productos. Desactívalo en vez de eliminarlo.')
                ->danger()
                ->send();
        }
    }

    public function render(): View
    {
        return view('livewire.catalogs.profile-status-crud');
    }
}
