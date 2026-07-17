<?php

namespace App\Livewire\Admin;

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\Role;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Roles')]
class RoleCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        abort_unless(auth()->user()->hasPermissionInCompany($company, CompanyPermission::ManageRoles), 403);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Role::query()
                ->where('guard_name', 'web')
                ->where('company_id', $this->company->id)
                ->withCount('permissions'))
            ->columns([
                TextColumn::make('name')->label('Rol'),
                TextColumn::make('permissions_count')->label('Permisos'),
            ])
            ->recordActions([
                Action::make('editarPermisos')
                    ->label('Editar permisos')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (Role $record): array => [
                        'permisos' => $record->permissions->pluck('name')->all(),
                    ])
                    ->schema([
                        CheckboxList::make('permisos')
                            ->label('Permisos')
                            ->options(self::permissionOptions())
                            ->columns(1),
                    ])
                    ->action(function (Role $record, array $data): void {
                        $record->syncPermissions($data['permisos'] ?? []);

                        Notification::make()->title('Permisos actualizados')->success()->send();
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (Role $record): void {
                        $tieneUsuarios = DB::table('model_has_roles')
                            ->where('role_id', $record->id)
                            ->where('company_id', $this->company->id)
                            ->exists();

                        if ($tieneUsuarios) {
                            Notification::make()
                                ->title('No se puede eliminar')
                                ->body('Hay usuarios con este rol asignado. Cámbiales el rol primero.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->delete();

                        Notification::make()->title('Rol eliminado')->success()->send();
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear rol')
                    ->color('accent')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre')
                            ->required()
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail): void {
                                if (Role::query()->where('company_id', $this->company->id)->where('name', $value)->where('guard_name', 'web')->exists()) {
                                    $fail('Ya existe un rol con ese nombre en esta empresa.');
                                }
                            }),
                        CheckboxList::make('permisos')
                            ->label('Permisos')
                            ->options(self::permissionOptions())
                            ->columns(1),
                    ])
                    ->action(function (array $data): void {
                        setPermissionsTeamId($this->company->id);

                        $role = Role::create(['name' => $data['nombre'], 'guard_name' => 'web']);
                        $role->syncPermissions($data['permisos'] ?? []);

                        Notification::make()->title('Rol creado')->success()->send();
                    }),
            ]);
    }

    /**
     * @return array<string, string>
     */
    protected static function permissionOptions(): array
    {
        return collect(CompanyPermission::cases())
            ->mapWithKeys(fn (CompanyPermission $permission) => [$permission->value => $permission->label()])
            ->all();
    }

    public function render(): View
    {
        return view('livewire.admin.role-crud');
    }
}
