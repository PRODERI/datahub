<?php

namespace App\Livewire\Profiles;

use App\Enums\ProfileProductSource;
use App\Enums\TriggerType;
use App\Models\Product;
use App\Models\Profile;
use App\Services\ProfileStatusService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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

class ProfileProductsTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public Profile $profile;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->profile->profileProducts()->getQuery())
            ->columns([
                TextColumn::make('product.nombre')->label('Producto'),
                TextColumn::make('fecha_adquisicion')->label('Fecha')->date('d/m/Y'),
                TextColumn::make('monto')->label('Monto')->money('COP'),
                TextColumn::make('source')->label('Origen')->badge(),
                TextColumn::make('payment_reference')->label('Referencia')->placeholder('—'),
            ])
            ->toolbarActions([
                Action::make('registrarCompra')
                    ->label('Registrar compra')
                    ->schema([
                        Select::make('product_id')
                            ->label('Producto')
                            ->options(fn () => Product::where('company_id', $this->profile->company_id)->active()->pluck('nombre', 'id'))
                            ->helperText(fn () => Product::where('company_id', $this->profile->company_id)->active()->doesntExist()
                                ? 'No hay productos configurados todavía — un admin puede crearlos en Catálogos → Productos.'
                                : null)
                            ->required(),
                        DatePicker::make('fecha_adquisicion')->label('Fecha')->required()->default(now()),
                        TextInput::make('monto')->numeric(),
                        TextInput::make('payment_reference')->label('Referencia de pago'),
                        Textarea::make('notes')->label('Notas'),
                    ])
                    ->action(function (array $data, ProfileStatusService $profileStatusService): void {
                        $this->authorize('update', $this->profile);

                        abort_unless(is_string($data['product_id'] ?? null), 422);

                        $product = Product::findOrFail($data['product_id']);

                        $this->profile->products()->attach($product->id, [
                            'fecha_adquisicion' => $data['fecha_adquisicion'],
                            'monto' => $data['monto'] ?? null,
                            'payment_reference' => $data['payment_reference'] ?? null,
                            'source' => ProfileProductSource::Manual,
                            'registered_by_user_id' => auth()->id(),
                            'notes' => $data['notes'] ?? null,
                        ]);

                        if ($product->triggers_status_id) {
                            $profileStatusService->change(
                                profile: $this->profile,
                                toStatusId: $product->triggers_status_id,
                                trigger: TriggerType::Manual,
                                user: auth()->user(),
                            );
                        }
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-products-table');
    }
}
