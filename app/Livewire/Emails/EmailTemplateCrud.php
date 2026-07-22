<?php

namespace App\Livewire\Emails;

use App\Models\Company;
use App\Models\EmailTemplate;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\Actions\AttachFilesAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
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

    /**
     * Variables de personalización disponibles — mismo set en el asunto,
     * el editor visual (merge tags oficiales de Filament) y el modo HTML
     * crudo. Ver App\Mail\CampaignMail::renderBody().
     *
     * @var array<string, string>
     */
    protected const MERGE_TAGS = [
        'nombre' => 'Nombre',
        'email' => 'Email',
        'telefono' => 'Teléfono',
        'empresa' => 'Empresa',
        'estado' => 'Estado',
    ];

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
                    ->fillForm(fn (EmailTemplate $record): array => $record->only([
                        'nombre', 'asunto', 'contenido', 'contenido_json', 'es_html_crudo', 'is_active',
                    ]))
                    ->schema($this->formSchema())
                    ->action(function (EmailTemplate $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($this->prepareData($data));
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

                        EmailTemplate::create([...$this->prepareData($data), 'company_id' => $this->company->id]);
                    }),
            ]);
    }

    /**
     * `contenido` (HTML crudo) y `contenido_json` (editor visual) son
     * columnas separadas — solo la del modo activo debe quedar poblada,
     * la otra se limpia para no dejar contenido viejo/confuso.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepareData(array $data): array
    {
        if ($data['es_html_crudo'] ?? false) {
            $data['contenido_json'] = null;
        } else {
            $data['contenido'] = null;
        }

        return $data;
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
            Toggle::make('es_html_crudo')
                ->label('Modo HTML')
                ->live()
                ->helperText('Actívalo para pegar código HTML/CSS ya diseñado (ej. exportado de otra herramienta) en vez de usar el editor visual.'),
            RichEditor::make('contenido_json')
                ->label('Contenido')
                ->json()
                ->mergeTags(self::MERGE_TAGS)
                // Disco público explícito: el correo se abre en clientes
                // externos (Gmail/Outlook), no en el navegador — una
                // imagen en disco privado se vería rota en el correo real.
                // Requiere `php artisan storage:link` en el servidor.
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsVisibility('public')
                // Sobreescribe el schema por defecto de "Adjuntar archivos"
                // (mismo nombre de acción 'attachFiles', cacheActions() lo
                // reemplaza) solo para quitar el preview grande de la
                // imagen en el modal de subida — el resto del
                // comportamiento (guardar, insertar, alt text) es el
                // mismo de Filament, sin tocar vendor.
                ->registerActions([
                    fn (): Action => AttachFilesAction::make()
                        ->schema(fn (array $arguments, RichEditor $component): array => [
                            FileUpload::make('file')
                                ->label(filled($arguments['src'] ?? null) ? 'Reemplazar archivo' : 'Archivo')
                                ->acceptedFileTypes($component->getFileAttachmentsAcceptedFileTypes())
                                ->maxSize($component->getFileAttachmentsMaxSize())
                                ->storeFiles(false)
                                ->previewable(false)
                                ->required(blank($arguments['src'] ?? null))
                                ->hiddenLabel(blank($arguments['src'] ?? null)),
                            TextInput::make('alt')
                                ->label(filled($arguments['src'] ?? null) ? 'Cambiar texto alternativo' : 'Texto alternativo')
                                ->maxLength(1000),
                        ]),
                ])
                ->visible(fn (Get $get) => ! $get('es_html_crudo'))
                ->required(fn (Get $get) => ! $get('es_html_crudo')),
            Textarea::make('contenido')
                ->label('Contenido (HTML)')
                ->helperText('Pega aquí el HTML completo del correo (con estilos inline). Las variables {{nombre}}, {{email}}, {{telefono}}, {{empresa}}, {{estado}} igual se reemplazan al enviar. No pasa por el sanitizador del editor visual — solo quien tenga permiso de gestionar campañas puede editarlo.')
                ->rows(24)
                ->extraInputAttributes(['style' => 'font-family: ui-monospace, Menlo, monospace; font-size: 13px;'])
                ->visible(fn (Get $get) => $get('es_html_crudo'))
                ->required(fn (Get $get) => $get('es_html_crudo')),
            Toggle::make('is_active')->label('Activa')->default(true),
        ];
    }

    public function render(): View
    {
        return view('livewire.emails.email-template-crud');
    }
}
