<?php

namespace App\Livewire\Admin;

use App\Models\Company;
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
                        Company::create($data);

                        Notification::make()->title('Empresa creada')->success()->send();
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
            TextInput::make('slug')->required(),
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
