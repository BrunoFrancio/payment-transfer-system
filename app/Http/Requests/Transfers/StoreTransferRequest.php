<?php

namespace App\Http\Requests\Transfers;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransferRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'value' => ['required', 'numeric', 'gt:0'],
            'payer' => ['required', 'uuid'],
            'payee' => ['required', 'uuid', 'different:payer'],
        ];
    }
}
