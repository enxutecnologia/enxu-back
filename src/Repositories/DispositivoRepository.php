<?php

namespace App\Repositories;

use App\Models\Dispositivo;
use App\Utils\Database;
use PDO;

class DispositivoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function guardarFcmToken(int $usuarioId, string $fcmToken): bool
    {
        // Limpiar el token anterior en otros dispositivos del mismo usuario
        $sqlLimpiar = "UPDATE dispositivo SET fcm_token = NULL WHERE usu_id = :usu_id AND fcm_token = :token";
        $stmtLimpiar = $this->db->prepare($sqlLimpiar);
        $stmtLimpiar->execute(['usu_id' => $usuarioId, 'token' => $fcmToken]);

        // Guardar en el dispositivo más reciente del usuario
        $sql = "UPDATE dispositivo SET fcm_token = :token, actualizado_fecha = NOW()
                WHERE usu_id = :usu_id
                ORDER BY dis_ultima_actividad DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['token' => $fcmToken, 'usu_id' => $usuarioId]);
    }

    public function obtenerTokensPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT DISTINCT fcm_token FROM dispositivo
                WHERE usu_id = :usu_id AND fcm_token IS NOT NULL AND dis_estado = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);

        return array_column($stmt->fetchAll(), 'fcm_token');
    }

    public function invalidarFcmToken(string $fcmToken): void
    {
        $sql = "UPDATE dispositivo SET fcm_token = NULL WHERE fcm_token = :token";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token' => $fcmToken]);
    }

    public function buscarOCrear(int $usuarioId, string $uuid, ?string $sistema = null, ?string $modelo = null): Dispositivo
    {
        $sql = "SELECT * FROM dispositivo WHERE usu_id = :usu_id AND dis_uuid = :uuid LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId, 'uuid' => $uuid]);
        $datos = $stmt->fetch();

        if ($datos) {
            $sqlUpdate = "UPDATE dispositivo SET dis_ultima_actividad = NOW() WHERE dis_id = :dis_id";
            $stmtUpdate = $this->db->prepare($sqlUpdate);
            $stmtUpdate->execute(['dis_id' => $datos['dis_id']]);
            
            return new Dispositivo($datos);
        }

        $sqlInsert = "INSERT INTO dispositivo (usu_id, dis_uuid, dis_sistema, dis_modelo, dis_ultima_actividad, creado_fecha) 
                      VALUES (:usu_id, :uuid, :sistema, :modelo, NOW(), NOW())";
        $stmtInsert = $this->db->prepare($sqlInsert);
        $stmtInsert->execute([
            'usu_id' => $usuarioId,
            'uuid' => $uuid,
            'sistema' => $sistema,
            'modelo' => $modelo
        ]);

        $dispositivo = new Dispositivo();
        $dispositivo->dis_id = (int)$this->db->lastInsertId();
        $dispositivo->usu_id = $usuarioId;
        $dispositivo->dis_uuid = $uuid;
        $dispositivo->dis_sistema = $sistema;
        $dispositivo->dis_modelo = $modelo;

        return $dispositivo;
    }
}
