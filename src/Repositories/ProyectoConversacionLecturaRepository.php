<?php

namespace App\Repositories;

use App\Models\ProyectoMensaje;
use App\Utils\Database;
use PDO;

/**
 * Marca de lectura por participante y conversación (tabla proyecto_conversacion_lectura).
 * No leídos = mensajes visibles del otro participante con pmj_id mayor que la marca.
 * Sin fila, la marca vale 0 (todo lo recibido está sin leer).
 */
class ProyectoConversacionLecturaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    /**
     * Avanza la marca del usuario hasta $mensajeId. Nunca retrocede.
     */
    public function marcarLeida(int $conversacionId, int $usuarioId, int $mensajeId): void
    {
        $sql = "INSERT INTO proyecto_conversacion_lectura (pc_id, usu_id, pcl_ultimo_pmj_id, creado_por)
                VALUES (:pc_id, :usu_id, :pmj_id, :creado_por)
                ON DUPLICATE KEY UPDATE
                    pcl_ultimo_pmj_id = GREATEST(pcl_ultimo_pmj_id, VALUES(pcl_ultimo_pmj_id)),
                    actualizado_por = :actualizado_por";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pc_id' => $conversacionId,
            'usu_id' => $usuarioId,
            'pmj_id' => $mensajeId,
            'creado_por' => $usuarioId,
            'actualizado_por' => $usuarioId,
        ]);
    }

    public function ultimoMensajeId(int $conversacionId): int
    {
        $stmt = $this->db->prepare("SELECT COALESCE(MAX(pmj_id), 0) FROM proyecto_mensaje WHERE pc_id = :pc_id");
        $stmt->execute(['pc_id' => $conversacionId]);

        return (int)$stmt->fetchColumn();
    }

    /**
     * No leídos del usuario en cada una de sus conversaciones activas, en una sola consulta.
     * Devuelve [pc_id => cantidad]; las conversaciones sin pendientes no aparecen.
     */
    public function contarNoLeidosPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT pc.pc_id, COUNT(pmj.pmj_id) AS no_leidos
                FROM proyecto_conversacion pc
                INNER JOIN proyecto_mensaje pmj
                    ON pmj.pc_id = pc.pc_id
                   AND pmj.remitente_id <> :remitente
                   AND pmj.pmj_estado = :visible
                LEFT JOIN proyecto_conversacion_lectura pcl
                    ON pcl.pc_id = pc.pc_id AND pcl.usu_id = :lector
                WHERE (pc.creador_id = :creador OR pc.socio_id = :socio)
                  AND pc.pc_estado = 1
                  AND pmj.pmj_id > COALESCE(pcl.pcl_ultimo_pmj_id, 0)
                GROUP BY pc.pc_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'remitente' => $usuarioId,
            'visible' => ProyectoMensaje::ESTADO_VISIBLE,
            'lector' => $usuarioId,
            'creador' => $usuarioId,
            'socio' => $usuarioId,
        ]);

        $resultado = [];
        foreach ($stmt->fetchAll() as $fila) {
            $resultado[(int)$fila['pc_id']] = (int)$fila['no_leidos'];
        }

        return $resultado;
    }
}
