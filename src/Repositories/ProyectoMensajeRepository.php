<?php

namespace App\Repositories;

use App\Models\ProyectoMensaje;
use App\Utils\Database;
use PDO;

class ProyectoMensajeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoMensaje $mensaje): int
    {
        $sql = "INSERT INTO proyecto_mensaje (pc_id, remitente_id, pmj_tipo, pmj_contenido, pmj_metadata, pmj_estado, pmj_fecha, creado_por, creado_fecha)
                VALUES (:pc_id, :remitente_id, :tipo, :contenido, :metadata, :estado, NOW(), :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pc_id' => $mensaje->pc_id,
            'remitente_id' => $mensaje->remitente_id,
            'tipo' => $mensaje->pmj_tipo,
            'contenido' => $mensaje->pmj_contenido,
            'metadata' => $mensaje->pmj_metadata,
            'estado' => $mensaje->pmj_estado,
            'creado_por' => $mensaje->creado_por,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function listarPorConversacion(int $conversacionId, int $limite = 50, int $offset = 0): array
    {
        $sql = "SELECT * FROM proyecto_mensaje
                WHERE pc_id = :pc_id AND pmj_estado = 1
                ORDER BY pmj_fecha DESC
                LIMIT :limite OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':pc_id', $conversacionId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = new ProyectoMensaje($fila);
        }

        return $resultado;
    }

    public function obtenerPorId(int $mensajeId): ?ProyectoMensaje
    {
        $sql = "SELECT * FROM proyecto_mensaje WHERE pmj_id = :pmj_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pmj_id' => $mensajeId]);
        $datos = $stmt->fetch();

        return $datos ? new ProyectoMensaje($datos) : null;
    }
}
