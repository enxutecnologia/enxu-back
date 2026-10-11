<?php

namespace App\Repositories;

use App\Models\Pais;
use App\Utils\Database;
use PDO;

class PaisRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    /** @return Pais[] */
    public function listarTodos(): array
    {
        $sql = "SELECT pai_id, pai_nombre FROM paises ORDER BY pai_nombre ASC";
        $stmt = $this->db->query($sql);

        $resultados = [];
        while ($fila = $stmt->fetch()) {
            $resultados[] = new Pais($fila);
        }

        return $resultados;
    }

    public function existe(int $paisId): bool
    {
        $sql = "SELECT COUNT(*) as total FROM paises WHERE pai_id = :pais";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pais' => $paisId]);

        $fila = $stmt->fetch();

        return (int)($fila['total'] ?? 0) > 0;
    }
}
