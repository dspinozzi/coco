<?php

namespace App\Http\Requests;

use App\Enums\CodigoRol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Invitar colaborador (CU-14): rol con el que entra y, opcional, su email. */
class InvitacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rol' => ['required', Rule::enum(CodigoRol::class)],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }
}
