<?php

namespace App\Repositories;

use App\Models\Habilidad;
use App\Utils\Database;
use PDO;

class HabilidadRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function listarTodas(): array
    {
        $sql = "SELECT hab_id, hab_nombre, hab_categoria
                FROM habilidades
                ORDER BY hab_categoria, hab_nombre";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function buscarPorIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT * FROM habilidades WHERE hab_id IN ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($ids);

        $habilidades = [];
        while ($fila = $stmt->fetch()) {
            $habilidades[] = new Habilidad($fila);
        }

        return $habilidades;
    }

    public function buscarPorNombre(string $nombre): ?Habilidad
    {
        $sql = "SELECT * FROM habilidades WHERE LOWER(hab_nombre) = LOWER(:nombre) LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['nombre' => $nombre]);
        $datos = $stmt->fetch();

        return $datos ? new Habilidad($datos) : null;
    }

    public function mapearPorNombres(array $nombres): array
    {
        if (empty($nombres)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($nombres), '?'));
        $sql = "SELECT * FROM habilidades WHERE LOWER(hab_nombre) IN ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_map('strtolower', $nombres));

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $habilidad = new Habilidad($fila);
            $resultado[strtolower($habilidad->hab_nombre)] = $habilidad;
        }

        return $resultado;
    }

    public function crear(Habilidad $habilidad): int
    {
        $sql = "INSERT INTO habilidades (hab_nombre, hab_categoria, creado_por, creado_fecha)
                VALUES (:nombre, :categoria, :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre' => $habilidad->hab_nombre,
            'categoria' => $habilidad->hab_categoria,
            'creado_por' => $habilidad->creado_por
        ]);

        return (int)$this->db->lastInsertId();
    }
}
