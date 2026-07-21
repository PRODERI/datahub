<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePurchaseWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La autenticación (firma HMAC) ya la resuelve el middleware
        // 'auth.purchases_webhook'.
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'string'],

            'cliente' => ['required', 'array'],
            'cliente.tipo_documento' => ['nullable', 'string'],
            'cliente.numero_documento' => ['required_without:cliente.email', 'nullable', 'string'],
            'cliente.email' => ['required_without:cliente.numero_documento', 'nullable', 'email'],

            'producto' => ['required', 'array'],
            'producto.codigo' => ['required', 'string'],
            'producto.nombre' => ['required', 'string'],
            'producto.linea_negocio' => ['required', 'string'],

            'monto' => ['required', 'numeric'],
            'moneda' => ['nullable', 'string'],
            'fecha_compra' => ['nullable', 'date'],
            'referencia_pago' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente.required' => 'El campo cliente es obligatorio.',
            'cliente.numero_documento.required_without' => 'Debe enviar al menos numero_documento o email en cliente.',
            'cliente.email.required_without' => 'Debe enviar al menos numero_documento o email en cliente.',
            'cliente.email.email' => 'El campo cliente.email no tiene un formato válido.',
            'producto.codigo.required' => 'El campo producto.codigo es obligatorio.',
            'producto.nombre.required' => 'El campo producto.nombre es obligatorio.',
            'producto.linea_negocio.required' => 'El campo producto.linea_negocio es obligatorio.',
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json([
            'error' => [
                'code' => 'validation_error',
                'message' => $validator->errors()->first(),
                'details' => $validator->errors()->toArray(),
            ],
        ], 422));
    }
}
