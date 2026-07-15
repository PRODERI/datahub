---
name: filament-standalone-components
description: Uso de los componentes standalone de Filament v5 (Form, Table, Actions, Notifications) dentro de componentes Livewire propios, SIN el Panel Builder. Usar cuando se construyan listados, formularios, o vistas de detalle en el panel interno de este proyecto. Trigger en "componente Livewire", "tabla de perfiles", "formulario de", "listado de", o cualquier pantalla del panel interno.
---

# Filament Standalone Components (sin Panel Builder)

**Decisión de arquitectura de este proyecto — no se debe revertir sin
confirmar con el usuario:** el panel interno usa Livewire + los paquetes
standalone de Filament (`filament/forms`, `filament/tables`,
`filament/actions`, `filament/notifications`). **NO se usa `filament/filament`
(Panel Builder)** — por lo tanto NO hay Resources, NO hay Tenancy automática
de Filament, y NO hay RelationManagers. Si ves código con
`extends Resource`, `PanelProvider`, o `RelationManager`, está mal — no es el
patrón de este proyecto.

## Cuándo usar este skill

- ✅ Crear un listado con tabla filtrable/buscable (reemplaza `Resource::table()`)
- ✅ Crear un formulario de creación/edición (reemplaza `Resource::form()`)
- ✅ Agregar una acción con modal de confirmación (reemplaza `Tables\Actions\Action`)
- ✅ Construir una vista de detalle con "pestañas" de datos relacionados
  (reemplaza RelationManagers)
- ✅ Scoping por empresa (`{company}` en la ruta — reemplaza la Tenancy
  automática del Panel Builder)

## Patrón base: componente Livewire con Table

```php
namespace App\Livewire;

use App\Models\Company;
use App\Models\Profile;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Livewire\Component;

class ProfileIndex extends Component implements HasTable
{
    use InteractsWithTable;

    public Company $company;

    // El scoping por empresa es MANUAL — no hay Tenancy automática.
    // {company} llega por route model binding, se autoriza aquí.
    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [Profile::class, $company]);
        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Profile::query()->forCompany($this->company->id))
            ->columns([
                TextColumn::make('nombre_completo')->searchable(['nombres', 'apellidos']),
                TextColumn::make('email')->searchable(),
                TextColumn::make('status.nombre')->badge()->color(fn ($record) => $record->status->color),
                TextColumn::make('created_at')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('profile_status_id')
                    ->label('Estado')
                    ->options(fn () => $this->company->profileStatuses()->pluck('nombre', 'id')),
            ]);
    }

    public function render()
    {
        return view('livewire.profile-index');
    }
}
```

```blade
{{-- resources/views/livewire/profile-index.blade.php --}}
<div>
    {{ $this->table }}
</div>
```

## Patrón: Action con Form embebido (reemplaza acciones de Resource)

```php
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use App\Services\ProfileStatusService;
use App\Enums\TriggerType;

Action::make('cambiarEstado')
    ->label('Cambiar estado')
    ->form([
        Select::make('status_id')
            ->label('Nuevo estado')
            ->options(fn () => $this->company->profileStatuses()->pluck('nombre', 'id'))
            ->required(),
    ])
    ->action(function (array $data) {
        app(ProfileStatusService::class)->change(
            profile: $this->profile,
            toStatusId: (int) $data['status_id'],
            trigger: TriggerType::Manual,
            user: auth()->user(),
        );
        \Filament\Notifications\Notification::make()
            ->title('Estado actualizado')
            ->success()
            ->send();
    });
```

## Patrón: reemplazo de RelationManagers (vista 360° del perfil)

No existen RelationManagers standalone. El equivalente es: componentes
Livewire hijos, cada uno con su propia `table()` scoped por `profile_id`,
compuestos en el Blade del padre con tabs manuales.

```php
class ProfileCommentsTable extends Component implements HasTable
{
    use InteractsWithTable;

    public Profile $profile;

    public function table(Table $table): Table
    {
        return $table
            ->query($this->profile->comments()->getQuery())
            ->columns([
                TextColumn::make('comment')->wrap(),
                TextColumn::make('user.name')->label('Comercial'),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->headerActions([
                \Filament\Actions\Action::make('agregar')
                    ->form([\Filament\Forms\Components\Textarea::make('comment')->required()])
                    ->action(fn (array $data) => $this->profile->comments()->create([
                        'user_id' => auth()->id(),
                        'comment' => $data['comment'],
                    ])),
            ]);
    }

    public function render()
    {
        return view('livewire.profile-comments-table');
    }
}
```

```blade
{{-- dentro del blade de ProfileShow, tabs manuales --}}
<div x-data="{ tab: 'comentarios' }">
    <nav>
        <button @click="tab = 'comentarios'">Comentarios</button>
        <button @click="tab = 'historial'">Historial</button>
        <button @click="tab = 'compras'">Compras</button>
    </nav>

    <div x-show="tab === 'comentarios'">
        @livewire('profile-comments-table', ['profile' => $profile])
    </div>
    <div x-show="tab === 'historial'">
        @livewire('profile-status-history-table', ['profile' => $profile])
    </div>
    <div x-show="tab === 'compras'">
        @livewire('profile-products-table', ['profile' => $profile])
    </div>
</div>
```

## Patrón: creación manual — SIEMPRE vía Service, nunca `Model::create()`

No hay `CreateRecord::handleRecordCreation()` de Resource que lo haga por
ti. El hook equivalente es el propio método `create()`/`submit()` del
componente:

```php
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use App\Services\ProfileMatchingService;

class ProfileCreate extends Component implements HasForms
{
    use InteractsWithForms;

    public function create(): void
    {
        $data = $this->form->getState();

        $result = app(ProfileMatchingService::class)->createOrMatch(
            array_merge($data, ['company_id' => $this->company->id]),
            source: 'manual'
        );

        // Si status = matched o conflict, avisar en vez de fingir que se creó uno nuevo.
        match ($result->status) {
            \App\Enums\ProfileMatchStatus::Created => $this->notifySuccess('Perfil creado.'),
            \App\Enums\ProfileMatchStatus::Matched => $this->notifyWarning('Ya existía este perfil, se actualizó con los datos nuevos.'),
            \App\Enums\ProfileMatchStatus::Conflict => $this->notifyWarning('Conflicto detectado, revisa la cola de fusión.'),
        };
    }
}
```

## Checklist antes de dar por terminado un componente

- [ ] ¿`mount()` recibe `Company $company` y llama `$this->authorize(...)`?
- [ ] ¿La query del `table()` está scoped por `company_id` (o `profile_id`
      para sub-componentes)?
- [ ] ¿Ningún `Profile::create()` ni `->update(['profile_status_id' => ...])`
      fuera de los Services? (ver regla en `.claude/rules/laravel-domain-invariants.md`)
- [ ] ¿Cero referencias a `Resource`, `PanelProvider`, o `RelationManager`?
- [ ] ¿El componente está registrado y la ruta tiene el middleware
      `['auth', 'company.access']`?
