<?php

namespace App\Livewire\Admin;

use App\Models\Company;
use Database\Seeders\BusinessLineSeeder;
use Database\Seeders\LeadSourceSeeder;
use Database\Seeders\ProfileStatusSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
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
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Empresas')]
class CompanyCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function mount(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Company::query())
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('slug')->extraCellAttributes(['class' => 'font-mono text-subtle']),
                IconColumn::make('is_active')->label('Activa')->boolean(),
                TextColumn::make('created_at')->label('Creada')->dateTime('d/m/Y')->extraCellAttributes(['class' => 'font-mono text-subtle']),
            ])
            ->recordActions([
                Action::make('perfiles')
                    ->label('Perfiles')
                    ->color('gray')
                    ->icon(Heroicon::Users)
                    ->url(fn (Company $record) => route('companies.profiles.index', $record)),
                Action::make('usuarios')
                    ->label('Usuarios')
                    ->color('gray')
                    ->icon(Heroicon::UserGroup)
                    ->url(fn (Company $record) => route('companies.users.index', $record)),
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (Company $record): array => $record->only([
                        'nombre', 'slug', 'is_active', 'epayco_p_cust_id_cliente', 'epayco_p_key',
                    ]))
                    ->schema($this->formSchema())
                    ->action(fn (Company $record, array $data) => $record->update($data)),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear empresa')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $company = Company::create($data);

                        // Sin esto, la empresa nace sin ningún estado/fuente/
                        // línea de negocio y ProfileMatchingService no tiene
                        // a qué estado por defecto asignar un perfil nuevo —
                        // mismos defaults que database/seeders para las
                        // empresas iniciales, ahora reutilizables aquí.
                        ProfileStatusSeeder::seedForCompany($company);
                        LeadSourceSeeder::seedForCompany($company);
                        BusinessLineSeeder::seedForCompany($company);
                        RoleSeeder::seedForCompany($company);

                        Notification::make()
                            ->title('Empresa creada')
                            ->body('Se le crearon catálogos por defecto (estados, fuentes, líneas de negocio). Ve a Usuarios de esta empresa para agregar su primer admin.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    protected function formSchema(): array
    {
        return [
            TextInput::make('nombre')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
            TextInput::make('slug')
                ->required()
                ->unique(table: 'companies', column: 'slug', ignoreRecord: true),
            TextInput::make('epayco_p_cust_id_cliente')->label('ePayco — p_cust_id_cliente'),
            TextInput::make('epayco_p_key')->label('ePayco — p_key')->password()->revealable(),
            Toggle::make('is_active')->label('Activa')->default(true),
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.company-crud');
    }
}
