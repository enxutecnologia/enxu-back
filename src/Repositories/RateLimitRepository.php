<?php

namespace App\Repositories;

use App\Utils\Database;
use PDO;

class RateLimitRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function incrementarConteo(
        string $identificador,
        string $endpoint,
        string $ventanaInicio,
        int $ventanaSegundos
    ): int {
        $sql = "INSERT INTO rate_limit (
                    rlm_identificador,
                    rlm_endpoint,
                    rlm_ventana_inicio,
                    rlm_conteo,
                    rlm_ventana_segundos,
                    rlm_actualizado_fecha
                ) VALUES (
                    :identificador,
                    :endpoint,
                    :ventana_inicio,
                    1,
                    :ventana_segundos,
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    rlm_conteo = rlm_conteo + 1,
                    rlm_ventana_segundos = VALUES(rlm_ventana_segundos),
                    rlm_actualizado_fecha = VALUES(rlm_actualizado_fecha)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'identificador' => $identificador,
            'endpoint' => $endpoint,
            'ventana_inicio' => $ventanaInicio,
            'ventana_segundos' => $ventanaSegundos
        ]);

        $consulta = $this->db->prepare(
            "SELECT rlm_conteo FROM rate_limit
             WHERE rlm_identificador = :identificador
               AND rlm_endpoint = :endpoint
               AND rlm_ventana_inicio = :ventana_inicio
             LIMIT 1"
        );

        $consulta->execute([
            'identificador' => $identificador,
            'endpoint' => $endpoint,
            'ventana_inicio' => $ventanaInicio
        ]);

        return (int)$consulta->fetchColumn();
    }

    public function limpiarVentanasExpiradas(): int
    {
        $sql = "DELETE FROM rate_limit
                WHERE DATE_ADD(rlm_ventana_inicio, INTERVAL rlm_ventana_segundos SECOND) < NOW()";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->rowCount();
    }
}
