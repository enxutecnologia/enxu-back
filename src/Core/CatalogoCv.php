<?php

namespace App\Core;

/**
 * Valores permitidos del CV Profesional y sus límites.
 * La app tiene la misma lista en lib/core/catalogo_cv.dart.
 */
class CatalogoCv
{
    public const MAX_REGISTROS = 20;
    public const ANIO_MINIMO = 1950;

    public const IDIOMAS = [
        'espanol'   => 'Español',
        'ingles'    => 'Inglés',
        'portugues' => 'Portugués',
        'frances'   => 'Francés',
        'aleman'    => 'Alemán',
        'italiano'  => 'Italiano',
        'chino'     => 'Chino mandarín',
        'japones'   => 'Japonés',
        'coreano'   => 'Coreano',
        'quechua'   => 'Quechua',
        'aimara'    => 'Aimara',
        'ruso'      => 'Ruso',
        'arabe'     => 'Árabe',
        'lsp'       => 'Lengua de señas peruana',
    ];

    public const NIVELES = [
        'basico'     => 'Básico',
        'intermedio' => 'Intermedio',
        'avanzado'   => 'Avanzado',
        'nativo'     => 'Nativo',
    ];
}
