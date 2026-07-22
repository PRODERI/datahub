<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\Profile;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class CampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * No implementa ShouldQueue a propósito: el encolado ya lo maneja
     * SendCampaignEmailJob (que sí es ShouldQueue) — encolar el Mailable
     * también sería encolar-dentro-de-encolado sin ningún beneficio.
     */
    public function __construct(
        public EmailTemplate $template,
        public Profile $profile,
    ) {}

    public function envelope(): Envelope
    {
        // El asunto es texto plano — siempre por strtr, nunca por
        // RichContentRenderer (ese solo aplica al documento Tiptap del
        // editor visual).
        return new Envelope(
            subject: $this->replaceVariables($this->template->asunto),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.campaign',
            with: [
                'contenido' => $this->renderBody(),
                'unsubscribeUrl' => URL::signedRoute('email.unsubscribe', ['profile' => $this->profile->id]),
            ],
        );
    }

    /**
     * Modo HTML crudo: `contenido` es un string con {{variables}} de
     * texto — se sustituyen por strtr()+e(), igual que el asunto.
     *
     * Editor visual: `contenido_json` es el documento Tiptap — sus merge
     * tags son nodos estructurados (no texto), así que se resuelven con
     * el propio RichContentRenderer de Filament, que los serializa como
     * nodos de texto (Prosemirror los escapa automáticamente, no hace
     * falta e() aquí).
     */
    protected function renderBody(): string
    {
        if ($this->template->es_html_crudo) {
            return $this->replaceVariables($this->template->contenido ?? '');
        }

        $this->profile->loadMissing(['company', 'status']);

        return RichContentRenderer::make($this->template->contenido_json)
            ->mergeTags([
                'nombre' => fn () => $this->profile->nombre_completo,
                'email' => fn () => $this->profile->email ?? '',
                'telefono' => fn () => $this->profile->telefono ?? '',
                'empresa' => fn () => $this->profile->company->nombre,
                'estado' => fn () => $this->profile->status?->nombre ?? '',
            ])
            ->toHtml();
    }

    /**
     * strtr() reemplaza todas las variables en una sola pasada (a
     * diferencia de str_replace encadenado, no re-procesa texto ya
     * sustituido). Cada valor pasa por e() antes de insertarse — mismo
     * escapado que hace Blade con {{ }} — así el nombre o el email de un
     * perfil no pueden inyectar HTML/XSS si contienen "<" o "&".
     */
    protected function replaceVariables(string $text): string
    {
        $this->profile->loadMissing(['company', 'status']);

        return strtr($text, [
            '{{nombre}}' => e($this->profile->nombre_completo),
            '{{email}}' => e($this->profile->email ?? ''),
            '{{telefono}}' => e($this->profile->telefono ?? ''),
            '{{empresa}}' => e($this->profile->company->nombre),
            '{{estado}}' => e($this->profile->status?->nombre ?? ''),
        ]);
    }
}
