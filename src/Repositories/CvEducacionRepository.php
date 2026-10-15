<?php

namespace App\Repositories;

use App\Models\CvEducacion;
use App\Utils\Database;
use PDO;

class CvEducacionRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    /** Más reciente primero. */
    public function listarPorPerfil(int $perfilId): array
    {
        $sql = "SELECT * FROM perfil_cv_educacion
                WHERE per_id = :per_id AND pcd_estado = 1
                ORDER BY pcd_anio_fin DESC, pcd_id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId]);

        return array_map(fn(array $fila) => new CvEducacion($fila), $stmt->fetchAll());
    }

    public function contarPorPerfil(int $perfilId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM perfil_cv_educacion WHERE per_id = :per_id AND pcd_estado = 1");
        $stmt->execute(['per_id' => $perfilId]);

        return (int)$stmt->fetchColumn();
    }

    public function buscarDelPerfil(int $id, int $perfilId): ?CvEducacion
    {
        $sql = "SELECT * FROM perfil_cv_educacion
                WHERE pcd_id = :id AND per_id = :per_id AND pcd_estado = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id, 'per_id' => $perfilId]);
        $datos = $stmt->fetch();

        return $datos ? new CvEducacion($datos) : null;
    }

    public function crear(CvEducacion $edu, int $usuarioId): int
    {
        $sql = "INSERT INTO perfil_cv_educacion
                    (per_id, pcd_nombre, pcd_institucion, pcd_anio_inicio, pcd_anio_fin, pcd_descripcion, creado_por)
                VALUES (:per_id, :nombre, :institucion, :inicio, :fin, :descripcion, :usuario)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->parametros($edu) + ['per_id' => $edu->per_id, 'usuario' => $usuarioId]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizar(CvEducacion $edu, int $usuarioId): bool
    {
        $sql = "UPDATE perfil_cv_educacion
                SET pcd_nombre = :nombre, pcd_institucion = :institucion, pcd_anio_inicio = :inicio,
                    pcd_anio_fin = :fin, pcd_descripcion = :descripcion, actualizado_por = :usuario
                WHERE pcd_id = :id AND per_id = :per_id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($this->parametros($edu) + [
            'usuario' => $usuarioId,
            'id' => $edu->pcd_id,
            'per_id' => $edu->per_id,
        ]);
    }

    public function eliminar(int $id, int $perfilId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM perfil_cv_educacion WHERE pcd_id = :id AND per_id = :per_id");
        $stmt->execute(['id' => $id, 'per_id' => $perfilId]);

        return $stmt->rowCount() > 0;
    }

    private function parametros(CvEducacion $edu): array
    {
        return [
            'nombre' => $edu->pcd_nombre,
            'institucion' => $edu->pcd_institucion,
            'inicio' => $edu->pcd_anio_inicio,
            'fin' => $edu->pcd_anio_fin,
            'descripcion' => $edu->pcd_descripcion,
        ];
    }
}
