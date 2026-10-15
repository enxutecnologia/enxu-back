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
        $sql = "INSERT INTO proyecto_postulacion (pro_id, usu_id, hab_id, ppo_tipo, ppu_id, ppo_mensaje, ppo_monto, ppo_estado, ppo_fecha, creado_por, creado_fecha)
                VALUES (:pro_id, :usu_id, :hab_id, :tipo, :ppu_id, :mensaje, :monto, :estado, NOW(), :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $postulacion->pro_id,
            'usu_id' => $postulacion->usu_id,
            'hab_id' => $postulacion->hab_id,
            'tipo' => $postulacion->ppo_tipo,
            'ppu_id' => $postulacion->ppu_id,
            'mensaje' => $postulacion->ppo_mensaje,
            'monto' => $postulacion->ppo_monto,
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
        $sql = "SELECT ppo.*, pro.pro_titulo, pro.pro_estado, pro.usu_id AS propietario_id, ppu.ppu_nombre
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                LEFT JOIN proyecto_puesto ppu ON ppu.ppu_id = ppo.ppu_id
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
                    ppo.ppo_tipo,
                    ppo.ppo_monto,
                    ppu.ppu_nombre,
                    pro.pro_id,
                    pro.pro_titulo,
                    pro.pro_imagen
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                LEFT JOIN proyecto_puesto ppu ON ppu.ppu_id = ppo.ppu_id
                WHERE ppo.usu_id = :usu_id
                ORDER BY ppo.ppo_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);

        return $stmt->fetchAll();
    }

    /**
     * Postulaciones del usuario que fueron aceptadas, con el proyecto y su creador
     * (constelación). Ordenadas por creador y fecha.
     */
    public function listarAceptadasConCreador(int $usuarioId): array
    {
        $sql = "SELECT
                    ppo.ppo_id,
                    ppo.ppo_tipo,
                    ppo.ppo_monto,
                    ppu.ppu_nombre,
                    pro.pro_id,
                    pro.pro_titulo,
                    pro.usu_id AS creador_id,
                    TRIM(CONCAT(COALESCE(per.per_nombres, ''), ' ', COALESCE(per.per_ape_paterno, ''))) AS creador_nombre,
                    per.per_imagen AS creador_imagen,
                    ppf.ppf_nombre AS creador_titulo
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                LEFT JOIN proyecto_puesto ppu ON ppu.ppu_id = ppo.ppu_id
                LEFT JOIN perfil per ON per.usu_id = pro.usu_id
                LEFT JOIN perfil_profesional ppf ON ppf.ppf_id = per.ppf_id
                WHERE ppo.usu_id = :usu_id
                  AND ppo.ppo_estado = :aceptado
                  AND pro.usu_id <> :usu_distinto
                ORDER BY pro.usu_id, ppo.ppo_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $usuarioId,
            'aceptado' => ProyectoPostulacion::ESTADO_ACEPTADO,
            'usu_distinto' => $usuarioId,
        ]);

        return $stmt->fetchAll();
    }

    public function listarPorPropietario(int $propietarioId, ?int $proyectoId = null, ?int $estado = null): array
    {
        $sql = "SELECT ppo.*, pro.pro_titulo, pro.pro_estado, ppu.ppu_nombre
                FROM proyecto_postulacion ppo
                INNER JOIN proyecto pro ON pro.pro_id = ppo.pro_id
                LEFT JOIN proyecto_puesto ppu ON ppu.ppu_id = ppo.ppu_id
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
