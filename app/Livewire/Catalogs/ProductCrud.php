<?php

namespace App\Livewire\Catalogs;

use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Product;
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
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Productos')]
class ProductCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [Product::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Product::query()->forCompany($this->company->id))
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('businessLine.nombre')->label('Línea de negocio'),
                TextColumn::make('sku')->placeholder('—'),
                TextColumn::make('precio_referencia')->label('Precio')->money('COP')->placeholder('—'),
                TextColumn::make('triggersStatus.nombre')->label('Dispara estado')->placeholder('—'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (Product $record): array => $record->only([
                        'nombre', 'sku', 'precio_referencia', 'business_line_id', 'triggers_status_id', 'is_active',
                    ]))
                    ->schema($this->formSchema())
                    ->action(function (Product $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (Product $record): void {
                        $this->authorize('delete', $record);
                        $this->deleteWithFriendlyError($record);
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear producto')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [Product::class, $this->company]);

                        Product::create([...$data, 'company_id' => $this->company->id]);
                    }),
            ]);
    }

    /**
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    protected function formSchema(): array
    {
        return [
            TextInput::make('nombre')->required(),
            TextInput::make('sku'),
            TextInput::make('precio_referencia')->label('Precio de referencia')->numeric(),
            Select::make('business_line_id')
                ->label('Línea de negocio')
                ->options(fn () => BusinessLine::forCompany($this->company->id)->active()->pluck('nombre', 'id'))
                ->required(),
            Select::make('triggers_status_id')
                ->label('Al comprarlo, cambia el estado a')
                ->helperText('Opcional — deja vacío si este producto no debe disparar un cambio de estado automático.')
                ->options(fn () => ProfileStatus::forCompany($this->company->id)->active()->pluck('nombre', 'id')),
            Toggle::make('is_active')->label('Activo')->default(true),
        ];
    }

    protected function deleteWithFriendlyError(Product $record): void
    {
        try {
            $record->delete();

            Notification::make()->title('Eliminado')->success()->send();
        } catch (QueryException $e) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body('Tiene compras registradas. Desactívalo en vez de eliminarlo.')
                ->danger()
                ->send();
        }
    }

    public function render(): View
    {
        return view('livewire.catalogs.product-crud');
    }
}
