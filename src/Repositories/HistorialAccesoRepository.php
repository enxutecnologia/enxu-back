<?php

namespace App\Repositories;

use App\Models\HistorialAcceso;
use App\Utils\Database;
use PDO;

class HistorialAccesoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function registrar(int $usuarioId, ?int $dispositivoId, string $ip, string $resultado): int
    {
        $sql = "INSERT INTO historial_acceso (usu_id, dis_id, his_login, his_ip, his_resultado, creado_fecha) 
                VALUES (:usu_id, :dis_id, NOW(), :ip, :resultado, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $usuarioId,
            'dis_id' => $dispositivoId,
            'ip' => $ip,
            'resultado' => $resultado
        ]);

        return (int)$this->db->lastInsertId();
    }
}
