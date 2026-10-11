<?php

namespace App\Middleware;

use App\Core\Response;
use App\Services\RolPermisoService;

class PermisosMiddleware
{
    public static function validar(string $codigoPermiso): void
    {
        // Primero validar autenticación
        $usuarioAutenticado = AutenticacionMiddleware::validar();

        // Validar permiso
        $rolPermisoService = new RolPermisoService();
        $tienePermiso = $rolPermisoService->validarPermiso($usuarioAutenticado->usu_id, $codigoPermiso);

        if (!$tienePermiso) {
            Response::error('No tienes permisos para realizar esta acción', 403);
        }
    }
}
