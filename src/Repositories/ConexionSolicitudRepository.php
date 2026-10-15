<?php

namespace App\Repositories;

use App\Models\ConexionSolicitud;
use App\Utils\Database;
use PDO;

class ConexionSolicitudRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ConexionSolicitud $solicitud): int
    {
        $sql = "INSERT INTO conexion_solicitud (remitente_id, receptor_id, sol_estado, sol_mensaje, creado_fecha)
                VALUES (:remitente_id, :receptor_id, :sol_estado, :sol_mensaje, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'remitente_id' => $solicitud->remitente_id,
            'receptor_id'  => $solicitud->receptor_id,
            'sol_estado'   => $solicitud->sol_estado,
            'sol_mensaje'  => $solicitud->sol_mensaje,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function crearOReactivar(ConexionSolicitud $solicitud): int
    {
        $sql = "SELECT sol_id FROM conexion_solicitud
                WHERE remitente_id = :remitente_id AND receptor_id = :receptor_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'remitente_id' => $solicitud->remitente_id,
            'receptor_id'  => $solicitud->receptor_id,
        ]);
        $existenteId = $stmt->fetchColumn();

        if (!$existenteId) {
            return $this->crear($solicitud);
        }

        $sql = "UPDATE conexion_solicitud
                SET sol_estado = :sol_estado, sol_mensaje = :sol_mensaje,
                    creado_fecha = NOW(), actualizado_fecha = NOW()
                WHERE sol_id = :sol_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'sol_estado'  => $solicitud->sol_estado,
            'sol_mensaje' => $solicitud->sol_mensaje,
            'sol_id'      => (int)$existenteId,
        ]);

        return (int)$existenteId;
    }

    public function buscarPorId(int $solicitudId): ?ConexionSolicitud
    {
        $sql = "SELECT * FROM conexion_solicitud WHERE sol_id = :sol_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['sol_id' => $solicitudId]);
        $datos = $stmt->fetch();

        return $datos ? new ConexionSolicitud($datos) : null;
    }

    public function existeEntreDosUsuarios(int $remitenteId, int $receptorId): bool
    {
        $sql = "SELECT 1 FROM conexion_solicitud
                WHERE remitente_id = :remitente AND receptor_id = :receptor
                  AND sol_estado = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['remitente' => $remitenteId, 'receptor' => $receptorId]);

        return (bool)$stmt->fetchColumn();
    }

    /**
     * true si hay una solicitud de conexión aceptada entre los dos usuarios,
     * en cualquier dirección.
     */
    public function existeAceptadaEntre(int $usuarioA, int $usuarioB): bool
    {
        $sql = "SELECT 1 FROM conexion_solicitud
                WHERE ((remitente_id = :a1 AND receptor_id = :b1)
                    OR (remitente_id = :b2 AND receptor_id = :a2))
                  AND sol_estado = :estado
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'a1' => $usuarioA, 'b1' => $usuarioB,
            'a2' => $usuarioA, 'b2' => $usuarioB,
            'estado' => ConexionSolicitud::ESTADO_ACEPTADA,
        ]);

        return (bool)$stmt->fetchColumn();
    }

    public function listarPendientesPorReceptor(int $receptorId): array
    {
        $sql = "SELECT
                    cs.sol_id,
                    cs.sol_estado,
                    cs.sol_mensaje,
                    cs.creado_fecha,
                    cs.remitente_id,
                    TRIM(CONCAT(COALESCE(per.per_nombres,''), ' ', COALESCE(per.per_ape_paterno,''))) AS remitente_nombre,
                    per.per_imagen AS remitente_imagen,
                    ppf.ppf_nombre AS remitente_perfil_profesional
                FROM conexion_solicitud cs
                LEFT JOIN perfil per ON per.usu_id = cs.remitente_id
                LEFT JOIN perfil_profesional ppf ON ppf.ppf_id = per.ppf_id
                WHERE cs.receptor_id = :receptor_id AND cs.sol_estado = 1
                ORDER BY cs.creado_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['receptor_id' => $receptorId]);

        return $stmt->fetchAll();
    }

    public function actualizarEstado(int $solicitudId, int $estado): bool
    {
        $sql = "UPDATE conexion_solicitud
                SET sol_estado = :estado, actualizado_fecha = NOW()
                WHERE sol_id = :sol_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['estado' => $estado, 'sol_id' => $solicitudId]);
    }
}


//Subir