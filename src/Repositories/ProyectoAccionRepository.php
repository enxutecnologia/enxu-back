<?php

namespace App\Repositories;

use App\Models\ProyectoAccion;
use App\Utils\Database;
use PDO;

class ProyectoAccionRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoAccion $accion): int
    {
        $sql = "INSERT INTO proyecto_acciones (pro_id, pro_acc_descripcion, pro_acc_estado)
                VALUES (:pro_id, :descripcion, :estado)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $accion->pro_id,
            'descripcion' => $accion->pro_acc_descripcion,
            'estado' => $accion->pro_acc_estado,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function crearMultiples(int $proyectoId, array $descripciones): void
    {
        if (empty($descripciones)) {
            return;
        }

        $sql = "INSERT INTO proyecto_acciones (pro_id, pro_acc_descripcion, pro_acc_estado)
                VALUES (:pro_id, :descripcion, 0)";
        $stmt = $this->db->prepare($sql);

        foreach ($descripciones as $descripcion) {
            $stmt->execute([
                'pro_id' => $proyectoId,
                'descripcion' => $descripcion,
            ]);
        }
    }

    public function eliminarPorProyecto(int $proyectoId): void
    {
        $sql = "DELETE FROM proyecto_acciones WHERE pro_id = :pro_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);
    }

    public function actualizarEstado(int $accionId, int $proyectoId, int $estado): bool
    {
        $sql = "UPDATE proyecto_acciones SET pro_acc_estado = :estado
                WHERE pro_acc_id = :accion_id AND pro_id = :pro_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'estado'    => $estado,
            'accion_id' => $accionId,
            'pro_id'    => $proyectoId,
        ]);
    }

    public function buscarPorId(int $accionId): ?ProyectoAccion
    {
        $sql = "SELECT * FROM proyecto_acciones WHERE pro_acc_id = :accion_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['accion_id' => $accionId]);

        $fila = $stmt->fetch();
        return $fila ? new ProyectoAccion($fila) : null;
    }

    public function listarPorProyecto(int $proyectoId): array
    {
        $sql = "SELECT * FROM proyecto_acciones WHERE pro_id = :pro_id ORDER BY pro_acc_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);

        $acciones = [];
        while ($fila = $stmt->fetch()) {
            $accion = new ProyectoAccion($fila);
            $acciones[] = $accion->toArray();
        }

        return $acciones;
    }
}
