<?php

namespace App\Services;

use App\Repositories\RolPermisoRepository;

class RolPermisoService
{
    private RolPermisoRepository $rolPermisoRepo;

    public function __construct()
    {
        $this->rolPermisoRepo = new RolPermisoRepository();
    }

    public function obtenerRolesYPermisos(int $usuarioId): array
    {
        $roles = $this->rolPermisoRepo->obtenerRolesPorUsuario($usuarioId);
        $permisos = $this->rolPermisoRepo->obtenerPermisosPorUsuario($usuarioId);

        return [
            'roles' => array_map(fn($rol) => $rol['rol_nombre'], $roles),
            'permisos' => array_map(fn($permiso) => $permiso['per_codigo'], $permisos)
        ];
    }

    public function validarPermiso(int $usuarioId, string $codigoPermiso): bool
    {
        return $this->rolPermisoRepo->usuarioTienePermiso($usuarioId, $codigoPermiso);
    }
}
