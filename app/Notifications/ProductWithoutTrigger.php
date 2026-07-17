<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductWithoutTrigger extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Product $product)
    {
        $this->product->loadMissing(['company', 'businessLine']);
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Producto nuevo sin estado configurado')
            ->greeting('Un pago creó un producto nuevo en '.$this->product->company->nombre)
            ->line('Producto: '.$this->product->nombre.' (sku: '.$this->product->sku.')')
            ->line('Línea de negocio: '.$this->product->businessLine->nombre)
            ->line('Este producto no tiene un estado que dispara configurado, así que las compras no cambiarán automáticamente el estado del perfil hasta que lo revises.')
            ->action('Revisar catálogo de productos', route('companies.catalogs.products', $this->product->company));
    }
}
