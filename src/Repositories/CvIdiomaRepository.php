<?php

namespace App\Repositories;

use App\Models\CvIdioma;
use App\Utils\Database;
use PDO;

class CvIdiomaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function listarPorPerfil(int $perfilId): array
    {
        $sql = "SELECT * FROM perfil_cv_idioma
                WHERE per_id = :per_id AND pci_estado = 1
                ORDER BY FIELD(pci_nivel, 'nativo', 'avanzado', 'intermedio', 'basico'), pci_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId]);

        return array_map(fn(array $fila) => new CvIdioma($fila), $stmt->fetchAll());
    }

    public function contarPorPerfil(int $perfilId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM perfil_cv_idioma WHERE per_id = :per_id AND pci_estado = 1");
        $stmt->execute(['per_id' => $perfilId]);

        return (int)$stmt->fetchColumn();
    }

    public function buscarDelPerfil(int $id, int $perfilId): ?CvIdioma
    {
        $sql = "SELECT * FROM perfil_cv_idioma
                WHERE pci_id = :id AND per_id = :per_id AND pci_estado = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id, 'per_id' => $perfilId]);
        $datos = $stmt->fetch();

        return $datos ? new CvIdioma($datos) : null;
    }

    /** true si el perfil ya tiene ese idioma (sin contar el registro $excluirId). */
    public function existeIdioma(int $perfilId, string $idioma, ?int $excluirId = null): bool
    {
        $sql = "SELECT 1 FROM perfil_cv_idioma
                WHERE per_id = :per_id AND pci_idioma = :idioma AND pci_id <> :excluir LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['per_id' => $perfilId, 'idioma' => $idioma, 'excluir' => $excluirId ?? 0]);

        return (bool)$stmt->fetchColumn();
    }

    public function crear(CvIdioma $idioma, int $usuarioId): int
    {
        $sql = "INSERT INTO perfil_cv_idioma (per_id, pci_idioma, pci_nivel, creado_por)
                VALUES (:per_id, :idioma, :nivel, :usuario)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'per_id' => $idioma->per_id,
            'idioma' => $idioma->pci_idioma,
            'nivel' => $idioma->pci_nivel,
            'usuario' => $usuarioId,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizar(CvIdioma $idioma, int $usuarioId): bool
    {
        $sql = "UPDATE perfil_cv_idioma
                SET pci_idioma = :idioma, pci_nivel = :nivel, actualizado_por = :usuario
                WHERE pci_id = :id AND per_id = :per_id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'idioma' => $idioma->pci_idioma,
            'nivel' => $idioma->pci_nivel,
            'usuario' => $usuarioId,
            'id' => $idioma->pci_id,
            'per_id' => $idioma->per_id,
        ]);
    }

    public function eliminar(int $id, int $perfilId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM perfil_cv_idioma WHERE pci_id = :id AND per_id = :per_id");
        $stmt->execute(['id' => $id, 'per_id' => $perfilId]);

        return $stmt->rowCount() > 0;
    }
}
