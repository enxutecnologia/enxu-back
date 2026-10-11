<?php

namespace App\Repositories;

use App\Models\Departamento;
use App\Utils\Database;
use PDO;

class DepartamentoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    /** @return Departamento[] */
    public function listarPorPais(int $paisId): array
    {
        $sql = "SELECT dep_id, pai_id, dep_nombre FROM departamentos WHERE pai_id = :pais ORDER BY dep_nombre ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pais' => $paisId]);

        $departamentos = [];
        while ($fila = $stmt->fetch()) {
            $departamentos[] = new Departamento($fila);
        }

        return $departamentos;
    }

    public function existe(int $departamentoId): bool
    {
        $sql = "SELECT COUNT(*) as total FROM departamentos WHERE dep_id = :departamento";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['departamento' => $departamentoId]);

        $fila = $stmt->fetch();

        return (int)($fila['total'] ?? 0) > 0;
    }
}
