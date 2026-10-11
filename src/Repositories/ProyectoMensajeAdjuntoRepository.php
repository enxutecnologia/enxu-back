<?php

namespace App\Repositories;

use App\Models\ProyectoMensajeAdjunto;
use App\Utils\Database;
use PDO;

class ProyectoMensajeAdjuntoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoMensajeAdjunto $adjunto): int
    {
        $sql = "INSERT INTO proyecto_mensaje_adjunto (pmj_id, pma_ruta, pma_nombre_original, pma_mime, pma_peso, pma_ancho, pma_alto, creado_por, creado_fecha)
                VALUES (:pmj_id, :ruta, :nombre_original, :mime, :peso, :ancho, :alto, :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pmj_id' => $adjunto->pmj_id,
            'ruta' => $adjunto->pma_ruta,
            'nombre_original' => $adjunto->pma_nombre_original,
            'mime' => $adjunto->pma_mime,
            'peso' => $adjunto->pma_peso,
            'ancho' => $adjunto->pma_ancho,
            'alto' => $adjunto->pma_alto,
            'creado_por' => $adjunto->creado_por,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function listarPorMensaje(int $mensajeId): array
    {
        $sql = "SELECT * FROM proyecto_mensaje_adjunto WHERE pmj_id = :pmj_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pmj_id' => $mensajeId]);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = new ProyectoMensajeAdjunto($fila);
        }

        return $resultado;
    }
}
