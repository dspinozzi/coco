<?php

namespace App\Http\Requests;

use App\Enums\CodigoRol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cambiar los roles de un colaborador (CU-16): al menos uno, sin repetir. */
class RolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['distinct', Rule::enum(CodigoRol::class)],
        ];
    }

    /** @return CodigoRol[] */
    public function roles(): array
    {
        return array_map(fn (string $r) => CodigoRol::from($r), $this->validated('roles'));
    }
}
