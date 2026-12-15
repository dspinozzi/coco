<?php

/*
|--------------------------------------------------------------------------
| Mensajes de validación en español
|--------------------------------------------------------------------------
| Laravel trae estos textos solo en inglés. Acá están traducidos los de las
| reglas que usa CoCo, con un tono simple y cercano (las personas usuarias
| tienen poca práctica con sistemas). ":attribute" se reemplaza por el nombre
| amigable del campo, definido al final en "attributes".
*/

return [
    'accepted' => 'Tenés que aceptar :attribute.',
    'array' => ':attribute tiene que ser una lista.',
    'between' => [
        'numeric' => ':attribute tiene que estar entre :min y :max.',
        'string' => ':attribute tiene que tener entre :min y :max caracteres.',
        'array' => ':attribute tiene que tener entre :min y :max elementos.',
    ],
    'boolean' => ':attribute tiene que ser sí o no.',
    'confirmed' => 'Las dos contraseñas no coinciden.',
    'current_password' => 'La contraseña actual no es correcta.',
    'date' => ':attribute no es una fecha válida.',
    'date_format' => ':attribute tiene que tener el formato :format.',
    'decimal' => ':attribute puede tener como máximo 3 decimales.',
    'different' => ':attribute tiene que ser distinta de :other.',
    'distinct' => ':attribute está repetido.',
    'email' => ':attribute no es un email válido.',
    'enum' => 'El valor elegido en :attribute no es válido.',
    'exists' => 'El valor elegido en :attribute no existe.',
    'in' => 'El valor elegido en :attribute no es válido.',
    'integer' => ':attribute tiene que ser un número entero.',
    'max' => [
        'numeric' => ':attribute no puede ser mayor que :max.',
        'string' => ':attribute no puede tener más de :max caracteres.',
        'array' => ':attribute no puede tener más de :max elementos.',
    ],
    'min' => [
        'numeric' => ':attribute tiene que ser al menos :min.',
        'string' => ':attribute tiene que tener al menos :min caracteres.',
        'array' => 'Elegí al menos :min en :attribute.',
    ],
    'numeric' => ':attribute tiene que ser un número.',
    'password' => [
        'letters' => 'La contraseña tiene que tener al menos una letra.',
        'mixed' => 'La contraseña tiene que tener al menos una mayúscula y una minúscula.',
        'numbers' => 'La contraseña tiene que tener al menos un número.',
        'symbols' => 'La contraseña tiene que tener al menos un símbolo (por ejemplo # o !).',
        'uncompromised' => 'Esa contraseña apareció en filtraciones de datos de internet. Elegí otra.',
    ],
    'gt' => [
        'numeric' => ':attribute tiene que ser mayor que :value.',
    ],
    'prohibited' => ':attribute no se puede cambiar acá.',
    'regex' => ':attribute no tiene un formato válido.',
    'required_if' => 'Completá :attribute.',
    'required_unless' => 'Completá :attribute.',
    'present' => 'Falta :attribute.',
    'required' => 'Completá :attribute.',
    'same' => ':attribute y :other tienen que coincidir.',
    'string' => ':attribute tiene que ser un texto.',
    'unique' => 'Ya existe :attribute con ese valor.',

    /*
    | Mensajes especiales para un campo y una regla puntuales.
    */
    'custom' => [
        'email' => ['unique' => 'Ya hay una cuenta con ese email. ¿Te olvidaste la contraseña?'],
        'codigo_barras' => ['regex' => 'El código de barras tiene que tener entre 8 y 14 números.'],
        'nombre' => ['unique' => 'Ya hay un turno con ese nombre.'],
    ],

    /*
    | Nombres amigables de los campos (en vez de "dias_aviso_vencimiento").
    */
    'attributes' => [
        'nombre' => 'el nombre',
        'apellido' => 'el apellido',
        'email' => 'el email',
        'celular' => 'el celular',
        'password' => 'la contraseña',
        'actual' => 'la contraseña actual',
        'nueva' => 'la contraseña nueva',
        'direccion' => 'la dirección',
        'localidad' => 'la localidad',
        'provincia' => 'la provincia',
        'codigo_postal' => 'el código postal',
        'dias_aviso_vencimiento' => 'los días de anticipación',
        'hora_avisos' => 'la hora de los avisos',
        'hora' => 'la hora',
        'modalidad' => 'la modalidad',
        'orden' => 'el orden',
        'rol' => 'el rol',
        'roles' => 'los roles',
        'roles.*' => 'el rol',
        'codigo' => 'el código',
        'dispositivo' => 'el nombre del celular',
        'marca' => 'la marca',
        'categoria_id' => 'la categoría',
        'unidad_medida_id' => 'la unidad',
        'codigo_barras' => 'el código de barras',
        'stock_minimo' => 'el stock mínimo',
        'stock_inicial' => 'el stock inicial',
        'fecha_vencimiento' => 'la fecha de vencimiento',
        'tipo' => 'el tipo',
        'cantidad' => 'la cantidad',
        'cantidad_contada' => 'la cantidad contada',
        'observacion' => 'el motivo',
    ],
];
