<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validación del registro de una cuenta nueva (CU-09), igual para web y API.
 *
 * Un "Form Request" junta en una clase las reglas de un formulario. Laravel
 * las revisa antes de entrar al controlador: si algo falla, responde solo
 * (422 en la API, vuelve al formulario con los errores en la web).
 */
class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // cualquiera puede registrarse
    }

    /** El email se guarda siempre en minúsculas y sin espacios. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:usuarios,email'],
            'celular' => ['nullable', 'string', 'max:30'],
            // Password::defaults() = política de SEG-02 (AppServiceProvider).
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
