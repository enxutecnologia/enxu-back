<?php

namespace App\Repositories;

use App\Models\ProyectoMiembro;
use App\Utils\Database;
use PDO;

class ProyectoMiembroRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoMiembro $miembro): int
    {
        $sql = "INSERT INTO proyecto_miembro (pro_id, usu_id, hab_id, pm_tipo, ppu_id, pm_estado, pm_fecha_ingreso)
                VALUES (:pro_id, :usu_id, :hab_id, :tipo, :ppu_id, :estado, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $miembro->pro_id,
            'usu_id' => $miembro->usu_id,
            'hab_id' => $miembro->hab_id,
            'tipo'   => $miembro->pm_tipo,
            'ppu_id' => $miembro->ppu_id,
            'estado' => $miembro->pm_estado
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function listarPorProyecto(int $proyectoId): array
    {
        $sql = "SELECT * FROM proyecto_miembro WHERE pro_id = :pro_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = new ProyectoMiembro($fila);
        }

        return $resultado;
    }

    public function existeMiembro(int $proyectoId, int $usuarioId): bool
    {
        $sql = "SELECT 1 FROM proyecto_miembro WHERE pro_id = :pro_id AND usu_id = :usu_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $proyectoId,
            'usu_id' => $usuarioId
        ]);

        return (bool)$stmt->fetchColumn();
    }

    public function contarPorUsuario(int $usuarioId): int
    {
        $sql = "SELECT COUNT(*) as total FROM proyecto_miembro WHERE usu_id = :usu_id AND pm_estado = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);

        $fila = $stmt->fetch();

        return (int)($fila['total'] ?? 0);
    }
}
