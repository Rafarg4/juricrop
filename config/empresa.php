<?php

// Datos de la empresa que aparecen en extractos y recibos.
// Se completan en el archivo .env (EMPRESA_RUC, EMPRESA_DIRECCION, ...).
return [
    'nombre' => env('EMPRESA_NOMBRE', env('APP_NAME', 'JuriCorp')),
    'ruc' => env('EMPRESA_RUC'),
    'direccion' => env('EMPRESA_DIRECCION'),
    'telefono' => env('EMPRESA_TELEFONO'),
    'email' => env('EMPRESA_EMAIL'),
];
