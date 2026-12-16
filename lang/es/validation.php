<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'email' => 'Ingrese un correo válido.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'different' => ':attribute debe ser distinta de la actual.',
    'current_password' => 'La contraseña no es correcta.',
    'min' => ['string' => ':Attribute debe tener al menos :min caracteres.'],
    'max' => ['string' => ':Attribute no puede tener más de :max caracteres.'],
    'password' => [
        'letters' => ':Attribute debe incluir al menos una letra.',
        'mixed' => ':Attribute debe incluir mayúsculas y minúsculas.',
        'numbers' => ':Attribute debe incluir al menos un número.',
        'symbols' => ':Attribute debe incluir al menos un símbolo.',
        'uncompromised' => ':Attribute aparece en filtraciones de datos conocidas. Elija otra.',
    ],
    'attributes' => [
        'email' => 'correo',
        'password' => 'contraseña',
        'code' => 'código',
        'recovery_code' => 'código de recuperación',
    ],
];
