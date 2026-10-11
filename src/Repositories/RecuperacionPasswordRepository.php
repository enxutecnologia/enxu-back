<?php

namespace App\Repositories;

use App\Models\RecuperacionPassword;
use App\Utils\Database;
use PDO;

class RecuperacionPasswordRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(RecuperacionPassword $recuperacion): int
    {
        $sql = "INSERT INTO recuperacion_password (usu_id, rec_token, rec_expira, rec_estado, creado_fecha)
                VALUES (:usu_id, :rec_token, :rec_expira, :rec_estado, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $recuperacion->usu_id,
            'rec_token' => $recuperacion->rec_token,
            'rec_expira' => $recuperacion->rec_expira,
            'rec_estado' => $recuperacion->rec_estado,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function buscarPorToken(string $token): ?RecuperacionPassword
    {
        $sql = "SELECT * FROM recuperacion_password WHERE rec_token = :rec_token LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['rec_token' => $token]);

        $datos = $stmt->fetch();

        return $datos ? new RecuperacionPassword($datos) : null;
    }

    public function invalidarTokensActivos(int $usuarioId): void
    {
        $sql = "UPDATE recuperacion_password SET rec_estado = 2 WHERE usu_id = :usu_id AND rec_estado = 0";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);
    }

    public function marcarUsado(int $recId): bool
    {
        $sql = "UPDATE recuperacion_password SET rec_estado = 1 WHERE rec_id = :rec_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['rec_id' => $recId]);
    }
}
