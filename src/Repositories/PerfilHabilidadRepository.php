<?php

namespace App\Repositories;

use App\Models\PerfilHabilidad;
use App\Utils\Database;
use PDO;

class PerfilHabilidadRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function listarPorPerfilProfesional(int $ppfId, int $perId): array
    {
        $sql = "SELECT ph.*, h.hab_nombre, h.hab_categoria
                FROM perfil_habilidad ph
                INNER JOIN habilidades h ON h.hab_id = ph.hab_id
                WHERE ph.ppf_id = :ppf_id AND ph.per_id = :per_id AND ph.phb_estado = 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ppf_id' => $ppfId, 'per_id' => $perId]);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $perfilHabilidad = new PerfilHabilidad($fila);
            $resultado[] = [
                'perfil_habilidad' => $perfilHabilidad,
                'habilidad' => [
                    'hab_id' => (int)$fila['hab_id'],
                    'hab_nombre' => $fila['hab_nombre'],
                    'hab_categoria' => $fila['hab_categoria']
                ]
            ];
        }

        return $resultado;
    }

    public function sincronizar(int $ppfId, int $perId, array $habilidadIds, int $usuarioId): void
    {
        $this->db->beginTransaction();

        try {
            // Marcar como inactivas las habilidades que ya no están
            if (!empty($habilidadIds)) {
                $placeholders = implode(',', array_fill(0, count($habilidadIds), '?'));
                $sqlInactivar = "UPDATE perfil_habilidad
                                 SET phb_estado = 0, actualizado_por = ?, actualizado_fecha = NOW()
                                 WHERE ppf_id = ? AND per_id = ? AND hab_id NOT IN ($placeholders)";
                $params = array_merge([$usuarioId, $ppfId, $perId], $habilidadIds);
            } else {
                $sqlInactivar = "UPDATE perfil_habilidad
                                 SET phb_estado = 0, actualizado_por = ?, actualizado_fecha = NOW()
                                 WHERE ppf_id = ? AND per_id = ?";
                $params = [$usuarioId, $ppfId, $perId];
            }

            $stmtInactivar = $this->db->prepare($sqlInactivar);
            $stmtInactivar->execute($params);

            // Insertar o reactivar habilidades
            foreach ($habilidadIds as $habId) {
                $sqlExiste = "SELECT phb_id, phb_estado FROM perfil_habilidad WHERE ppf_id = :ppf_id AND per_id = :per_id AND hab_id = :hab_id LIMIT 1";
                $stmtExiste = $this->db->prepare($sqlExiste);
                $stmtExiste->execute(['ppf_id' => $ppfId, 'per_id' => $perId, 'hab_id' => $habId]);
                $registro = $stmtExiste->fetch();

                if ($registro) {
                    if ((int)$registro['phb_estado'] === 0) {
                        $sqlReactivar = "UPDATE perfil_habilidad SET phb_estado = 1, actualizado_por = :usuario, actualizado_fecha = NOW()
                                         WHERE phb_id = :phb_id";
                        $stmtReactivar = $this->db->prepare($sqlReactivar);
                        $stmtReactivar->execute([
                            'usuario' => $usuarioId,
                            'phb_id' => $registro['phb_id']
                        ]);
                    }
                } else {
                    $sqlInsert = "INSERT INTO perfil_habilidad (per_id, ppf_id, hab_id, phb_estado, creado_por, creado_fecha)
                                  VALUES (:per_id, :ppf_id, :hab_id, 1, :creado_por, NOW())";
                    $stmtInsert = $this->db->prepare($sqlInsert);
                    $stmtInsert->execute([
                        'per_id' => $perId,
                        'ppf_id' => $ppfId,
                        'hab_id' => $habId,
                        'creado_por' => $usuarioId
                    ]);
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function perfilProfesionalTieneHabilidad(int $ppfId, int $perId, int $habilidadId): bool
    {
        $sql = "SELECT 1 FROM perfil_habilidad WHERE ppf_id = :ppf_id AND per_id = :per_id AND hab_id = :hab_id AND phb_estado = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'ppf_id' => $ppfId,
            'per_id' => $perId,
            'hab_id' => $habilidadId
        ]);

        return (bool)$stmt->fetchColumn();
    }
}
