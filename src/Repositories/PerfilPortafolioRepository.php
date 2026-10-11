<?php

namespace App\Repositories;

use App\Models\PerfilPortafolio;
use App\Utils\Database;
use PDO;

class PerfilPortafolioRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function contarActivosPorPerfil(int $perfilId): int
    {
        $sql = "SELECT COUNT(*) FROM perfil_portafolio WHERE per_id = :per_id AND por_estado = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId]);

        return (int)$stmt->fetchColumn();
    }

    public function crear(PerfilPortafolio $portafolio): int
    {
        $sql = "INSERT INTO perfil_portafolio (per_id, por_imagen, por_empresa, por_puesto, por_descripcion, por_estado, creado_por)
                VALUES (:per_id, :imagen, :empresa, :puesto, :descripcion, :estado, :creado_por)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'per_id' => $portafolio->per_id,
            'imagen' => $portafolio->por_imagen,
            'empresa' => $portafolio->por_empresa,
            'puesto' => $portafolio->por_puesto,
            'descripcion' => $portafolio->por_descripcion,
            'estado' => $portafolio->por_estado,
            'creado_por' => $portafolio->creado_por,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizar(PerfilPortafolio $portafolio): bool
    {
        $sql = "UPDATE perfil_portafolio
                SET por_imagen = :imagen,
                    por_empresa = :empresa,
                    por_puesto = :puesto,
                    por_descripcion = :descripcion,
                    por_estado = :estado,
                    actualizado_por = :actualizado_por,
                    actualizado_fecha = NOW()
                WHERE por_id = :por_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'por_id' => $portafolio->por_id,
            'imagen' => $portafolio->por_imagen,
            'empresa' => $portafolio->por_empresa,
            'puesto' => $portafolio->por_puesto,
            'descripcion' => $portafolio->por_descripcion,
            'estado' => $portafolio->por_estado,
            'actualizado_por' => $portafolio->actualizado_por,
        ]);
    }

    public function desactivar(int $portafolioId, int $usuarioId): bool
    {
        $sql = "UPDATE perfil_portafolio
                SET por_estado = 0,
                    actualizado_por = :usuario_id,
                    actualizado_fecha = NOW()
                WHERE por_id = :por_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'por_id' => $portafolioId,
            'usuario_id' => $usuarioId,
        ]);
    }

    public function obtenerPorId(int $portafolioId): ?PerfilPortafolio
    {
        $sql = "SELECT * FROM perfil_portafolio WHERE por_id = :por_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['por_id' => $portafolioId]);

        $datos = $stmt->fetch();
        return $datos ? new PerfilPortafolio($datos) : null;
    }

    /**
     * @return array<int, array>
     */
    public function listarPorPerfil(int $perfilId, bool $soloActivos = true): array
    {
        $sql = "SELECT * FROM perfil_portafolio WHERE per_id = :per_id";
        if ($soloActivos) {
            $sql .= " AND por_estado = 1";
        }
        $sql .= " ORDER BY creado_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId]);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = (new PerfilPortafolio($fila))->toArray();
        }

        return $resultado;
    }
}
