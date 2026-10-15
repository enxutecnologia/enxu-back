<?php

namespace App\Repositories;

use App\Models\PerfilInversionista;
use App\Utils\Database;
use PDO;

class PerfilInversionistaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function obtenerPorPerfil(int $perfilId): ?PerfilInversionista
    {
        $sql = "SELECT * FROM perfil_inversionista WHERE per_id = :per_id AND pin_estado = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId]);
        $datos = $stmt->fetch();

        return $datos ? new PerfilInversionista($datos) : null;
    }

    /**
     * Crea o actualiza el único perfil de inversionista del perfil.
     */
    public function guardar(PerfilInversionista $inversionista, int $usuarioId): void
    {
        $sql = "INSERT INTO perfil_inversionista
                    (per_id, pin_activo, pin_rango, pin_tipo, pin_etapas, pin_nota, pin_estado, creado_por)
                VALUES
                    (:per_id, :activo, :rango, :tipo, :etapas, :nota, 1, :creado_por)
                ON DUPLICATE KEY UPDATE
                    pin_activo = VALUES(pin_activo),
                    pin_rango = VALUES(pin_rango),
                    pin_tipo = VALUES(pin_tipo),
                    pin_etapas = VALUES(pin_etapas),
                    pin_nota = VALUES(pin_nota),
                    pin_estado = 1,
                    actualizado_por = :actualizado_por";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'per_id' => $inversionista->per_id,
            'activo' => $inversionista->pin_activo ? 1 : 0,
            'rango' => $inversionista->pin_rango,
            'tipo' => $inversionista->pin_tipo,
            'etapas' => $inversionista->pin_etapas,
            'nota' => $inversionista->pin_nota,
            'creado_por' => $usuarioId,
            'actualizado_por' => $usuarioId,
        ]);
    }
}
