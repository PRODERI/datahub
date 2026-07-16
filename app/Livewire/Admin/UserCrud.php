<?php

namespace App\Livewire\Admin;

use App\Enums\CompanyUserRole;
use App\Models\Company;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Usuarios')]
class UserCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        abort_unless(auth()->user()->roleInCompany($company) === CompanyUserRole::Admin, 403);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => User::query()->whereHas(
                'companies',
                fn (Builder $query) => $query->where('companies.id', $this->company->id),
            ))
            ->columns([
                TextColumn::make('name')->label('Nombre'),
                TextColumn::make('email')->extraCellAttributes(['class' => 'font-mono text-subtle']),
                TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->getStateUsing(fn (User $record) => $record->roleInCompany($this->company)?->value ?? '—'),
            ])
            ->recordActions([
                Action::make('cambiarRol')
                    ->label('Cambiar rol')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (User $record): array => [
                        'role' => $record->roleInCompany($this->company)?->value,
                    ])
                    ->schema([
                        Select::make('role')
                            ->label('Rol')
                            ->options([
                                CompanyUserRole::Admin->value => 'Admin',
                                CompanyUserRole::Comercial->value => 'Comercial',
                            ])
                            ->required(),
                    ])
                    ->action(function (User $record, array $data): void {
                        setPermissionsTeamId($this->company->id);
                        $record->syncRoles([$data['role']]);

                        Notification::make()->title('Rol actualizado')->success()->send();
                    }),
                Action::make('quitar')
                    ->label('Quitar de la empresa')
                    ->color('danger')
                    ->icon(Heroicon::UserMinus)
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        setPermissionsTeamId($this->company->id);
                        $record->roles()->detach();
                        $this->company->users()->detach($record->id);

                        Notification::make()->title('Usuario removido de la empresa')->success()->send();
                    }),
            ])
            ->toolbarActions([
                Action::make('invitar')
                    ->label('Agregar usuario')
                    ->color('accent')
                    ->schema([
                        TextInput::make('name')->label('Nombre')->required(),
                        TextInput::make('email')->email()->required(),
                        TextInput::make('password')->label('Contraseña')->password()->revealable()->required(),
                        Select::make('role')
                            ->label('Rol')
                            ->options([
                                CompanyUserRole::Admin->value => 'Admin',
                                CompanyUserRole::Comercial->value => 'Comercial',
                            ])
                            ->default(CompanyUserRole::Comercial->value)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $user = User::firstOrCreate(
                            ['email' => $data['email']],
                            [
                                'name' => $data['name'],
                                'password' => Hash::make($data['password']),
                                'email_verified_at' => now(),
                            ]
                        );

                        $this->company->users()->syncWithoutDetaching([$user->id]);

                        setPermissionsTeamId($this->company->id);
                        $user->syncRoles([$data['role']]);

                        Notification::make()->title('Usuario agregado')->success()->send();
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.admin.user-crud');
    }
}
