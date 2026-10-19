<?php

namespace App\Repositories;

use App\Models\ProyectoPerfil;
use App\Utils\Database;
use PDO;

class ProyectoPerfilRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoPerfil $proyectoPerfil): int
    {
        $sql = "INSERT INTO proyecto_perfil (pro_id, ppf_id, prp_cupos, prp_cupos_ocupados, prp_estado, creado_por, creado_fecha)
                VALUES (:pro_id, :ppf_id, :cupos, :ocupados, :estado, :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $proyectoPerfil->pro_id,
            'ppf_id' => $proyectoPerfil->ppf_id,
            'cupos' => $proyectoPerfil->prp_cupos,
            'ocupados' => $proyectoPerfil->prp_cupos_ocupados,
            'estado' => $proyectoPerfil->prp_estado,
            'creado_por' => $proyectoPerfil->creado_por
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function listarPorProyecto(int $proyectoId): array
    {
        $sql = "SELECT * FROM proyecto_perfil WHERE pro_id = :pro_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);

        $resultados = [];
        while ($fila = $stmt->fetch()) {
            $resultados[] = new ProyectoPerfil($fila);
        }

        return $resultados;
    }

    public function listarConHabilidadesPorProyecto(int $proyectoId): array
    {
        $sql = "SELECT
                    prp.prp_id,
                    prp.ppf_id,
                    prp.prp_cupos,
                    prp.prp_cupos_ocupados,
                    ppf.ppf_nombre,
                    h.hab_id,
                    h.hab_nombre
                FROM proyecto_perfil prp
                INNER JOIN perfil_profesional ppf ON ppf.ppf_id = prp.ppf_id
                LEFT JOIN proyecto_perfil_habilidad pph ON pph.prp_id = prp.prp_id AND pph.pph_estado = 1
                LEFT JOIN habilidades h ON h.hab_id = pph.hab_id
                WHERE prp.pro_id = :pro_id AND prp.prp_estado = 1
                ORDER BY prp.ppf_id, h.hab_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);
        $filas = $stmt->fetchAll();

        $perfiles = [];
        foreach ($filas as $fila) {
            $prpId = (int)$fila['prp_id'];
            if (!isset($perfiles[$prpId])) {
                $perfiles[$prpId] = [
                    'ppf_id'           => (int)$fila['ppf_id'],
                    'nombre'           => $fila['ppf_nombre'],
                    'cupos'            => (int)$fila['prp_cupos'],
                    'cupos_disponibles'=> max(0, (int)$fila['prp_cupos'] - (int)$fila['prp_cupos_ocupados']),
                    'habilidades'      => [],
                ];
            }
            if (!empty($fila['hab_id'])) {
                $perfiles[$prpId]['habilidades'][] = [
                    'hab_id' => (int)$fila['hab_id'],
                    'nombre' => $fila['hab_nombre'],
                ];
            }
        }

        return array_values($perfiles);
    }

    public function buscarPorProyectoYPerfil(int $proyectoId, int $ppfId): ?ProyectoPerfil
    {
        $sql = "SELECT * FROM proyecto_perfil WHERE pro_id = :pro_id AND ppf_id = :ppf_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId, 'ppf_id' => $ppfId]);
        $datos = $stmt->fetch();

        return $datos ? new ProyectoPerfil($datos) : null;
    }

    public function obtenerHabilidadesCompatibles(int $proyectoId, int $ppfId, int $perId): array
    {
        // Solo las habilidades de quien postula (per_id), no las de otros usuarios de su profesión.
        $sql = "SELECT h.hab_id, h.hab_nombre
                FROM proyecto_perfil prp
                INNER JOIN proyecto_perfil_habilidad pph ON pph.prp_id = prp.prp_id AND pph.pph_estado = 1
                INNER JOIN habilidades h ON h.hab_id = pph.hab_id
                INNER JOIN perfil_habilidad ph ON ph.hab_id = pph.hab_id
                    AND ph.ppf_id = :ppf_id_ph AND ph.per_id = :per_id AND ph.phb_estado = 1
                WHERE prp.pro_id = :pro_id
                  AND prp.ppf_id = :ppf_id
                  AND prp.prp_estado = 1
                ORDER BY h.hab_nombre";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id'    => $proyectoId,
            'ppf_id'    => $ppfId,
            'ppf_id_ph' => $ppfId,
            'per_id'    => $perId,
        ]);

        return $stmt->fetchAll();
    }

    public function incrementarCuposOcupados(int $prpId, int $cantidad = 1): bool
    {
        $sql = "UPDATE proyecto_perfil
                SET prp_cupos_ocupados = prp_cupos_ocupados + :cantidad,
                    actualizado_fecha = NOW()
                WHERE prp_id = :prp_id
                  AND (prp_cupos - prp_cupos_ocupados) >= :cantidad_check";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cantidad'       => $cantidad,
            'prp_id'         => $prpId,
            'cantidad_check' => $cantidad,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function eliminarPorProyecto(int $proyectoId): void
    {
        $sql = "DELETE FROM proyecto_perfil WHERE pro_id = :pro_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);
    }

    public function obtenerCuposDisponibles(int $proyectoId): int
    {
        $sql = "SELECT COALESCE(SUM(prp_cupos - prp_cupos_ocupados), 0) AS cupos_disponibles
                FROM proyecto_perfil
                WHERE pro_id = :pro_id AND prp_estado = 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);
        $resultado = $stmt->fetch();

        return $resultado ? (int)$resultado['cupos_disponibles'] : 0;
    }
}
