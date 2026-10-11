<?php

namespace App\Repositories;

use App\Models\PerfilProfesional;
use App\Utils\Database;
use PDO;

class PerfilProfesionalRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function listarActivos(): array
    {
        $sql = "SELECT * FROM perfil_profesional WHERE ppf_estado = 1 ORDER BY ppf_nombre";
        $stmt = $this->db->query($sql);
        $resultado = [];

        while ($fila = $stmt->fetch()) {
            $resultado[] = new PerfilProfesional($fila);
        }

        return $resultado;
    }

    public function listar(array $filtros = []): array
    {
        $condiciones = [];
        $parametros = [];

        if (isset($filtros['estado'])) {
            $condiciones[] = 'ppf_estado = :estado';
            $parametros['estado'] = (int)$filtros['estado'];
        }

        if (!empty($filtros['buscar'])) {
            $condiciones[] = 'ppf_nombre LIKE :buscar';
            $parametros['buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql = 'SELECT * FROM perfil_profesional';
        if ($condiciones) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY ppf_estado DESC, ppf_nombre ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = new PerfilProfesional($fila);
        }

        return $resultado;
    }

    public function existePorId(int $ppfId): bool
    {
        $sql = "SELECT COUNT(*) as total FROM perfil_profesional WHERE ppf_id = :ppf_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ppf_id' => $ppfId]);
        $fila = $stmt->fetch();

        return (int)$fila['total'] > 0;
    }

    public function obtenerPorId(int $ppfId): ?PerfilProfesional
    {
        $sql = "SELECT * FROM perfil_profesional WHERE ppf_id = :ppf_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ppf_id' => $ppfId]);
        $datos = $stmt->fetch();

        return $datos ? new PerfilProfesional($datos) : null;
    }

    public function buscarPorNombre(string $nombre): ?PerfilProfesional
    {
        $sql = "SELECT * FROM perfil_profesional WHERE LOWER(ppf_nombre) = LOWER(:nombre) LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['nombre' => $nombre]);
        $datos = $stmt->fetch();

        return $datos ? new PerfilProfesional($datos) : null;
    }

    public function crear(PerfilProfesional $perfilProfesional, int $usuarioId): int
    {
        $sql = "INSERT INTO perfil_profesional (ppf_nombre, ppf_descripcion, ppf_categoria, ppf_estado, creado_por, creado_fecha)
                VALUES (:nombre, :descripcion, :categoria, :estado, :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre'      => $perfilProfesional->ppf_nombre,
            'descripcion' => $perfilProfesional->ppf_descripcion,
            'categoria'   => $perfilProfesional->ppf_categoria,
            'estado'      => $perfilProfesional->ppf_estado,
            'creado_por'  => $usuarioId
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizar(PerfilProfesional $perfilProfesional, int $usuarioId): bool
    {
        $sql = "UPDATE perfil_profesional
                SET ppf_nombre = :nombre,
                    ppf_descripcion = :descripcion,
                    ppf_categoria = :categoria,
                    ppf_estado = :estado,
                    actualizado_por = :actualizado_por,
                    actualizado_fecha = NOW()
                WHERE ppf_id = :ppf_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'nombre'          => $perfilProfesional->ppf_nombre,
            'descripcion'     => $perfilProfesional->ppf_descripcion,
            'categoria'       => $perfilProfesional->ppf_categoria,
            'estado'          => $perfilProfesional->ppf_estado,
            'actualizado_por' => $usuarioId,
            'ppf_id'          => $perfilProfesional->ppf_id
        ]);
    }

    public function cambiarEstado(int $ppfId, int $estado, int $usuarioId): bool
    {
        $sql = "UPDATE perfil_profesional
                SET ppf_estado = :estado,
                    actualizado_por = :actualizado_por,
                    actualizado_fecha = NOW()
                WHERE ppf_id = :ppf_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'estado' => $estado,
            'actualizado_por' => $usuarioId,
            'ppf_id' => $ppfId
        ]);
    }
}
