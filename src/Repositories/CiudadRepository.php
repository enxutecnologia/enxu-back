<?php

namespace App\Repositories;

use App\Models\Ciudad;
use App\Utils\Database;
use PDO;

class CiudadRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    /** @return Ciudad[] */
    public function listarPorDepartamento(int $departamentoId): array
    {
        $sql = "SELECT ciu_id, dep_id, ciu_nombre FROM ciudades WHERE dep_id = :departamento ORDER BY ciu_nombre ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['departamento' => $departamentoId]);

        $ciudades = [];
        while ($fila = $stmt->fetch()) {
            $ciudades[] = new Ciudad($fila);
        }

        return $ciudades;
    }
}
