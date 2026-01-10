<?php

namespace App\Http\Requests\Customers;

use App\Rules\UniqueAcrossTables;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        $documentType = $this->input('document_type');

        return [
            'name' => ['required', 'string', 'max:255'],
            'document_type' => ['required', 'in:cpf,cnpj'],
            'document_number' => [
                'required',
                'string',
                'max:20',
                new UniqueAcrossTables(
                    ['customers', 'retailers'],
                    'document_number',
                    $documentType ? ['document_type' => $documentType] : null
                ),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                new UniqueAcrossTables(['customers', 'retailers'], 'email'),
            ],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Garantir que document_type está disponível para validação
        if ($this->has('document_type')) {
            $this->merge(['document_type' => $this->input('document_type')]);
        }
    }
}
