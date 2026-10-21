<?php

namespace App\Repositories;

use App\Utils\Database;
use PDO;

class ModeracionRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function bloquear(int $bloqueadorId, int $bloqueadoId): void
    {
        $sql = "INSERT IGNORE INTO usuario_bloqueo (bloqueador_id, bloqueado_id, creado_fecha)
                VALUES (:bloqueador, :bloqueado, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['bloqueador' => $bloqueadorId, 'bloqueado' => $bloqueadoId]);
    }

    public function desbloquear(int $bloqueadorId, int $bloqueadoId): bool
    {
        $sql = "DELETE FROM usuario_bloqueo WHERE bloqueador_id = :bloqueador AND bloqueado_id = :bloqueado";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['bloqueador' => $bloqueadorId, 'bloqueado' => $bloqueadoId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * true si cualquiera de los dos usuarios bloqueó al otro.
     */
    public function existeBloqueoEntre(int $usuarioA, int $usuarioB): bool
    {
        $sql = "SELECT 1 FROM usuario_bloqueo
                WHERE (bloqueador_id = :a1 AND bloqueado_id = :b1)
                   OR (bloqueador_id = :b2 AND bloqueado_id = :a2)
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['a1' => $usuarioA, 'b1' => $usuarioB, 'b2' => $usuarioB, 'a2' => $usuarioA]);

        return (bool)$stmt->fetchColumn();
    }

    public function listarBloqueados(int $bloqueadorId): array
    {
        $sql = "SELECT b.bloqueado_id AS usu_id,
                       TRIM(CONCAT(COALESCE(per.per_nombres, ''), ' ', COALESCE(per.per_ape_paterno, ''))) AS nombre,
                       per.per_imagen AS imagen,
                       b.creado_fecha
                FROM usuario_bloqueo b
                LEFT JOIN perfil per ON per.usu_id = b.bloqueado_id
                WHERE b.bloqueador_id = :bloqueador
                ORDER BY b.creado_fecha DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['bloqueador' => $bloqueadorId]);

        return array_map(fn($fila) => [
            'usu_id'       => (int)$fila['usu_id'],
            'nombre'       => $fila['nombre'],
            'imagen'       => $fila['imagen'],
            'creado_fecha' => $fila['creado_fecha'],
        ], $stmt->fetchAll());
    }

    /**
     * Desactiva todas las conversaciones (directas o de proyecto) entre dos usuarios.
     */
    public function cerrarConversacionesEntre(int $usuarioA, int $usuarioB): void
    {
        $sql = "UPDATE proyecto_conversacion
                SET pc_estado = 0, actualizado_por = :actor, actualizado_fecha = NOW()
                WHERE (creador_id = :a1 AND socio_id = :b1) OR (creador_id = :b2 AND socio_id = :a2)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['actor' => $usuarioA, 'a1' => $usuarioA, 'b1' => $usuarioB, 'b2' => $usuarioB, 'a2' => $usuarioA]);
    }

    /**
     * Rechaza las solicitudes de conexión pendientes entre dos usuarios.
     */
    public function rechazarSolicitudesPendientesEntre(int $usuarioA, int $usuarioB): void
    {
        $sql = "UPDATE conexion_solicitud
                SET sol_estado = 3, actualizado_fecha = NOW()
                WHERE sol_estado = 1
                  AND ((remitente_id = :a1 AND receptor_id = :b1) OR (remitente_id = :b2 AND receptor_id = :a2))";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['a1' => $usuarioA, 'b1' => $usuarioB, 'b2' => $usuarioB, 'a2' => $usuarioA]);
    }

    public function crearReporte(
        int $reportanteId,
        int $reportadoId,
        string $motivo,
        ?string $detalle,
        ?int $proyectoId,
        ?int $conversacionId
    ): int {
        $sql = "INSERT INTO usuario_reporte (reportante_id, reportado_id, rep_motivo, rep_detalle, pro_id, pc_id, rep_estado, creado_fecha)
                VALUES (:reportante, :reportado, :motivo, :detalle, :pro_id, :pc_id, 1, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'reportante' => $reportanteId,
            'reportado'  => $reportadoId,
            'motivo'     => $motivo,
            'detalle'    => $detalle,
            'pro_id'     => $proyectoId,
            'pc_id'      => $conversacionId,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /** Total de reportes que ha recibido un usuario (para priorizar la revisión). */
    public function contarReportesRecibidos(int $reportadoId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuario_reporte WHERE reportado_id = :reportado");
        $stmt->execute(['reportado' => $reportadoId]);

        return (int)$stmt->fetchColumn();
    }

    public function contarReportesRecientes(int $reportanteId, int $minutos): int
    {
        $sql = "SELECT COUNT(*) FROM usuario_reporte
                WHERE reportante_id = :reportante
                  AND creado_fecha >= DATE_SUB(NOW(), INTERVAL :minutos MINUTE)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':reportante', $reportanteId, PDO::PARAM_INT);
        $stmt->bindValue(':minutos', $minutos, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }
}
