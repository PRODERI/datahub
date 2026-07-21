<?php

namespace App\Http\Requests;

use App\Models\DocumentType;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La autenticación ya la resuelve el middleware 'auth.api_client'.
        return true;
    }

    /**
     * @return array<string, array<int, string|\Closure>>
     */
    public function rules(): array
    {
        return [
            'submitted_at' => ['nullable', 'date'],
            'procedencia' => ['nullable', 'string'],

            'profile' => ['required', 'array'],
            'profile.document_type' => ['nullable', 'string', function ($attribute, $value, $fail): void {
                if (DocumentType::resolveId($value) === null) {
                    $fail('El tipo de documento no existe.');
                }
            }],
            'profile.numero_documento' => ['required_without:profile.email', 'nullable', 'string'],
            'profile.email' => ['required_without:profile.numero_documento', 'nullable', 'email'],
            'profile.telefono' => ['nullable', 'string'],
            'profile.nombre_completo' => ['nullable', 'string'],
            'profile.ciudad' => ['nullable', 'string'],
            'profile.pais' => ['nullable', 'string'],

            'custom_fields' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'profile.required' => 'El campo profile es obligatorio.',
            'profile.numero_documento.required_without' => 'Debe enviar al menos numero_documento o email.',
            'profile.email.required_without' => 'Debe enviar al menos numero_documento o email.',
            'profile.email.email' => 'El campo email no tiene un formato válido.',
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
