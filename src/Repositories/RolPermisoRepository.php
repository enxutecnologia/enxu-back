<?php

namespace App\Repositories;

use App\Utils\Database;
use PDO;

class RolPermisoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function obtenerRolesPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT r.* FROM rol r
                INNER JOIN usuario_rol ur ON r.rol_id = ur.rol_id
                WHERE ur.usu_id = :usu_id AND r.rol_estado = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);
        
        return $stmt->fetchAll();
    }

    public function obtenerPermisosPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT DISTINCT p.* FROM permiso p
                INNER JOIN rol_permiso rp ON p.per_id = rp.per_id
                INNER JOIN usuario_rol ur ON rp.rol_id = ur.rol_id
                WHERE ur.usu_id = :usu_id AND p.per_estado = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);
        
        return $stmt->fetchAll();
    }

    public function usuarioTienePermiso(int $usuarioId, string $codigoPermiso): bool
    {
        $sql = "SELECT COUNT(*) as total FROM permiso p
                INNER JOIN rol_permiso rp ON p.per_id = rp.per_id
                INNER JOIN usuario_rol ur ON rp.rol_id = ur.rol_id
                WHERE ur.usu_id = :usu_id AND p.per_codigo = :codigo AND p.per_estado = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $usuarioId,
            'codigo' => $codigoPermiso
        ]);
        
        $resultado = $stmt->fetch();
        return $resultado['total'] > 0;
    }
}
