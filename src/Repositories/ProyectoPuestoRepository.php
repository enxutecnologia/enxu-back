<?php

namespace App\Repositories;

use App\Models\ProyectoPuesto;
use App\Utils\Database;
use PDO;

class ProyectoPuestoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoPuesto $puesto): int
    {
        $sql = "INSERT INTO proyecto_puesto (pro_id, ppu_nombre, ppu_descripcion, ppu_compromiso, ppu_cupos, ppu_cupos_ocupados, ppu_estado, creado_por, creado_fecha)
                VALUES (:pro_id, :nombre, :descripcion, :compromiso, :cupos, 0, 1, :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id'      => $puesto->pro_id,
            'nombre'      => $puesto->ppu_nombre,
            'descripcion' => $puesto->ppu_descripcion,
            'compromiso'  => $puesto->ppu_compromiso,
            'cupos'       => $puesto->ppu_cupos,
            'creado_por'  => $puesto->creado_por,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizar(ProyectoPuesto $puesto, int $usuarioId): bool
    {
        $sql = "UPDATE proyecto_puesto
                SET ppu_nombre = :nombre,
                    ppu_descripcion = :descripcion,
                    ppu_compromiso = :compromiso,
                    ppu_cupos = :cupos,
                    ppu_estado = 1,
                    actualizado_por = :usuario,
                    actualizado_fecha = NOW()
                WHERE ppu_id = :ppu_id AND pro_id = :pro_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'nombre'      => $puesto->ppu_nombre,
            'descripcion' => $puesto->ppu_descripcion,
            'compromiso'  => $puesto->ppu_compromiso,
            'cupos'       => $puesto->ppu_cupos,
            'usuario'     => $usuarioId,
            'ppu_id'      => $puesto->ppu_id,
            'pro_id'      => $puesto->pro_id,
        ]);
    }

    /** Retira (no borra) los puestos que el creador quitó, para conservar el historial de postulaciones */
    public function desactivarExcepto(int $proyectoId, array $ppuIdsConservar, int $usuarioId): void
    {
        $sql = "UPDATE proyecto_puesto
                SET ppu_estado = 0, actualizado_por = :usuario, actualizado_fecha = NOW()
                WHERE pro_id = :pro_id AND ppu_estado = 1";
        $params = ['usuario' => $usuarioId, 'pro_id' => $proyectoId];

        if (!empty($ppuIdsConservar)) {
            $marcadores = [];
            foreach (array_values($ppuIdsConservar) as $i => $id) {
                $marcadores[] = ":id{$i}";
                $params["id{$i}"] = (int)$id;
            }
            $sql .= ' AND ppu_id NOT IN (' . implode(',', $marcadores) . ')';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    /** @return ProyectoPuesto[] */
    public function listarActivosPorProyecto(int $proyectoId): array
    {
        $sql = "SELECT * FROM proyecto_puesto WHERE pro_id = :pro_id AND ppu_estado = 1 ORDER BY ppu_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $proyectoId]);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = new ProyectoPuesto($fila);
        }

        return $resultado;
    }

    public function buscarPorId(int $ppuId): ?ProyectoPuesto
    {
        $sql = "SELECT * FROM proyecto_puesto WHERE ppu_id = :ppu_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ppu_id' => $ppuId]);
        $datos = $stmt->fetch();

        return $datos ? new ProyectoPuesto($datos) : null;
    }

    public function incrementarCuposOcupados(int $ppuId, int $cantidad = 1): bool
    {
        $sql = "UPDATE proyecto_puesto
                SET ppu_cupos_ocupados = ppu_cupos_ocupados + :cantidad,
                    actualizado_fecha = NOW()
                WHERE ppu_id = :ppu_id
                  AND ppu_estado = 1
                  AND (ppu_cupos - ppu_cupos_ocupados) >= :cantidad_check";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cantidad'       => $cantidad,
            'ppu_id'         => $ppuId,
            'cantidad_check' => $cantidad,
        ]);

        return $stmt->rowCount() > 0;
    }
}
