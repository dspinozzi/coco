<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Cambiar mi contraseña (CU-25 FA1). Se pide la actual para que nadie que
 * agarre un celular desbloqueado pueda cambiarla. La regla "current_password"
 * la compara contra la del usuario que inició sesión (web o token).
 */
class CambiarContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'actual' => ['required', 'current_password'],
            'nueva' => ['required', 'confirmed', 'different:actual', Password::defaults()],
        ];
    }
}
