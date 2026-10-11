<?php

namespace App\Repositories;

use App\Utils\Database;
use PDO;

class ProyectoPerfilHabilidadRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(int $prpId, int $habId): int
    {
        $sql = "INSERT INTO proyecto_perfil_habilidad (prp_id, hab_id, pph_estado)
                VALUES (:prp_id, :hab_id, 1)
                ON DUPLICATE KEY UPDATE pph_estado = VALUES(pph_estado)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'prp_id' => $prpId,
            'hab_id' => $habId
        ]);

        return (int)$this->db->lastInsertId() ?: $this->obtenerIdExistente($prpId, $habId);
    }

    private function obtenerIdExistente(int $prpId, int $habId): int
    {
        $sql = "SELECT pph_id FROM proyecto_perfil_habilidad WHERE prp_id = :prp_id AND hab_id = :hab_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['prp_id' => $prpId, 'hab_id' => $habId]);
        $dato = $stmt->fetch();

        return $dato ? (int)$dato['pph_id'] : 0;
    }

    public function eliminarPorProyecto(int $proyectoId): void
    {
        $sql = "DELETE pph FROM proyecto_perfil_habilidad pph
                INNER JOIN proyecto_perfil prp ON prp.prp_id = pph.prp_id
                WHERE prp.pro_id = :pro_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);
    }

    public function listarPorProyecto(int $proyectoId): array
    {
        $sql = "SELECT pph.*, prp.ppf_id
                FROM proyecto_perfil_habilidad pph
                INNER JOIN proyecto_perfil prp ON prp.prp_id = pph.prp_id
                WHERE prp.pro_id = :pro_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);

        return $stmt->fetchAll();
    }
}
