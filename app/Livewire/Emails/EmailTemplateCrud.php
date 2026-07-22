<?php

namespace App\Livewire\Emails;

use App\Models\Company;
use App\Models\EmailTemplate;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\RichEditor;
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
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Plantillas de email')]
class EmailTemplateCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [EmailTemplate::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => EmailTemplate::query()->forCompany($this->company->id))
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('asunto'),
                IconColumn::make('is_active')->label('Activa')->boolean(),
            ])
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (EmailTemplate $record): array => $record->only(['nombre', 'asunto', 'contenido', 'is_active']))
                    ->schema($this->formSchema())
                    ->action(function (EmailTemplate $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (EmailTemplate $record): void {
                        $this->authorize('delete', $record);

                        $record->delete();

                        Notification::make()->title('Plantilla eliminada')->success()->send();
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear plantilla')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [EmailTemplate::class, $this->company]);

                        EmailTemplate::create([...$data, 'company_id' => $this->company->id]);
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
            TextInput::make('asunto')
                ->label('Asunto')
                ->helperText('Puedes usar {{nombre}}, {{email}}, {{telefono}}, {{empresa}} y {{estado}}.')
                ->required(),
            RichEditor::make('contenido')
                ->label('Contenido')
                ->helperText('Variables disponibles: {{nombre}}, {{email}}, {{telefono}}, {{empresa}}, {{estado}}. Se reemplazan automáticamente al enviar.')
                // Disco público explícito: el correo se abre en clientes
                // externos (Gmail/Outlook), no en el navegador — una
                // imagen en disco privado se vería rota en el correo real.
                // Requiere `php artisan storage:link` en el servidor.
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsVisibility('public')
                ->required(),
            Toggle::make('is_active')->label('Activa')->default(true),
        ];
    }

    public function render(): View
    {
        return view('livewire.emails.email-template-crud');
    }
}
