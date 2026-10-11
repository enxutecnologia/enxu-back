<?php

namespace App\Repositories;

use App\Models\ProyectoPostulacion;
use App\Utils\Database;
use PDO;

class ProyectoPostulacionRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoPostulacion $postulacion): int
    {
        $sql = "INSERT INTO proyecto_postulacion (pro_id, usu_id, hab_id, ppo_estado, ppo_fecha, creado_por, creado_fecha)
                VALUES (:pro_id, :usu_id, :hab_id, :estado, NOW(), :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $postulacion->pro_id,
            'usu_id' => $postulacion->usu_id,
            'hab_id' => $postulacion->hab_id,
            'estado' => $postulacion->ppo_estado,
            'creado_por' => $postulacion->creado_por,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function existePostulacionPorProyecto(int $proyectoId, int $usuarioId): bool
    {
        $sql = "SELECT 1 FROM proyecto_postulacion WHERE pro_id = :pro_id AND usu_id = :usu_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $proyectoId,
            'usu_id' => $usuarioId
        ]);

        return (bool)$stmt->fetchColumn();
    }

    public function obtenerPorProyectoYUsuario(int $proyectoId, int $usuarioId): ?ProyectoPostulacion
    {
        $sql = "SELECT * FROM proyecto_postulacion WHERE pro_id = :pro_id AND usu_id = :usu_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $proyectoId,
            'usu_id' => $usuarioId
        ]);

        $datos = $stmt->fetch();

        return $datos ? new ProyectoPostulacion($datos) : null;
    }

    public function obtenerPorId(int $postulacionId): ?ProyectoPostulacion
    {
        $sql = "SELECT * FROM proyecto_postulacion WHERE ppo_id = :ppo_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ppo_id' => $postulacionId]);
        $datos = $stmt->fetch();

        return $datos ? new ProyectoPostulacion($datos) : null;
    }

    public function obtenerDetalle(int $postulacionId): ?array
    {
        $sql = "SELECT ppo.*, pro.pro_titulo, pro.pro_estado, pro.usu_id AS propietario_id
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                WHERE ppo.ppo_id = :ppo_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ppo_id' => $postulacionId]);

        $datos = $stmt->fetch();

        return $datos ?: null;
    }

    public function listarPorPostulante(int $usuarioId): array
    {
        $sql = "SELECT
                    ppo.ppo_id,
                    ppo.ppo_estado,
                    ppo.ppo_fecha,
                    pro.pro_id,
                    pro.pro_titulo,
                    pro.pro_imagen
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                WHERE ppo.usu_id = :usu_id
                ORDER BY ppo.ppo_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);

        return $stmt->fetchAll();
    }

    public function listarPorPropietario(int $propietarioId, ?int $proyectoId = null, ?int $estado = null): array
    {
        $sql = "SELECT ppo.*, pro.pro_titulo, pro.pro_estado
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                WHERE pro.usu_id = :propietario";

        $params = ['propietario' => $propietarioId];

        if ($proyectoId) {
            $sql .= " AND pro.pro_id = :proyecto_id";
            $params['proyecto_id'] = $proyectoId;
        }

        if ($estado !== null) {
            $sql .= " AND ppo.ppo_estado = :estado";
            $params['estado'] = $estado;
        }

        $sql .= " ORDER BY ppo.ppo_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function actualizarEstadoPorProyectoYUsuario(int $proyectoId, int $usuarioId, int $estado): bool
    {
        $sql = "UPDATE proyecto_postulacion
                SET ppo_estado = :estado,
                    actualizado_por = :usuario,
                    actualizado_fecha = NOW()
                WHERE pro_id = :pro_id AND usu_id = :usu_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'estado'  => $estado,
            'usuario' => $usuarioId,
            'pro_id'  => $proyectoId,
            'usu_id'  => $usuarioId,
        ]);
    }

    public function actualizarEstado(int $postulacionId, int $estado, int $usuarioId): bool
    {
        $sql = "UPDATE proyecto_postulacion
                SET ppo_estado = :estado,
                    actualizado_por = :usuario,
                    actualizado_fecha = NOW()
                WHERE ppo_id = :ppo_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'estado' => $estado,
            'usuario' => $usuarioId,
            'ppo_id' => $postulacionId
        ]);
    }
}
