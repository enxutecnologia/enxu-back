<?php

namespace App\Repositories;

use App\Models\CvExperiencia;
use App\Utils\Database;
use PDO;

class CvExperienciaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    /** Más reciente primero; los trabajos actuales arriba. */
    public function listarPorPerfil(int $perfilId): array
    {
        $sql = "SELECT * FROM perfil_cv_experiencia
                WHERE per_id = :per_id AND pce_estado = 1
                ORDER BY pce_actual DESC, COALESCE(pce_fecha_fin, pce_fecha_inicio) DESC, pce_fecha_inicio DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId]);

        return array_map(fn(array $fila) => new CvExperiencia($fila), $stmt->fetchAll());
    }

    public function contarPorPerfil(int $perfilId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM perfil_cv_experiencia WHERE per_id = :per_id AND pce_estado = 1");
        $stmt->execute(['per_id' => $perfilId]);

        return (int)$stmt->fetchColumn();
    }

    public function buscarDelPerfil(int $id, int $perfilId): ?CvExperiencia
    {
        $sql = "SELECT * FROM perfil_cv_experiencia
                WHERE pce_id = :id AND per_id = :per_id AND pce_estado = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id, 'per_id' => $perfilId]);
        $datos = $stmt->fetch();

        return $datos ? new CvExperiencia($datos) : null;
    }

    public function crear(CvExperiencia $exp, int $usuarioId): int
    {
        $sql = "INSERT INTO perfil_cv_experiencia
                    (per_id, pce_cargo, pce_empresa, pce_fecha_inicio, pce_fecha_fin, pce_actual,
                     pce_funciones, pce_logros, creado_por)
                VALUES (:per_id, :cargo, :empresa, :inicio, :fin, :actual, :funciones, :logros, :usuario)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->parametros($exp) + ['per_id' => $exp->per_id, 'usuario' => $usuarioId]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizar(CvExperiencia $exp, int $usuarioId): bool
    {
        $sql = "UPDATE perfil_cv_experiencia
                SET pce_cargo = :cargo, pce_empresa = :empresa, pce_fecha_inicio = :inicio,
                    pce_fecha_fin = :fin, pce_actual = :actual, pce_funciones = :funciones,
                    pce_logros = :logros, actualizado_por = :usuario
                WHERE pce_id = :id AND per_id = :per_id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($this->parametros($exp) + [
            'usuario' => $usuarioId,
            'id' => $exp->pce_id,
            'per_id' => $exp->per_id,
        ]);
    }

    public function eliminar(int $id, int $perfilId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM perfil_cv_experiencia WHERE pce_id = :id AND per_id = :per_id");
        $stmt->execute(['id' => $id, 'per_id' => $perfilId]);

        return $stmt->rowCount() > 0;
    }

    private function parametros(CvExperiencia $exp): array
    {
        return [
            'cargo' => $exp->pce_cargo,
            'empresa' => $exp->pce_empresa,
            'inicio' => $exp->pce_fecha_inicio,
            'fin' => $exp->pce_fecha_fin,
            'actual' => $exp->pce_actual ? 1 : 0,
            'funciones' => $exp->pce_funciones,
            'logros' => $exp->pce_logros,
        ];
    }
}
