<?php

namespace App\Repositories;

use App\Models\Proyecto;
use App\Utils\Database;
use PDO;

class ProyectoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(Proyecto $proyecto): int
    {
        $sql = "INSERT INTO proyecto (usu_id, pro_titulo, pro_descripcion, pro_imagen, pro_inversion,
                pro_inversion_retorno, pro_inversion_uso, pro_ciudad_id,
                pro_remoto, pro_etapa, pro_sector, pro_busca, pro_compromiso, pro_pitch_url,
                pro_estado, pro_fecha_inicio, creado_por, creado_fecha)
                VALUES (:usu_id, :pro_titulo, :pro_descripcion, :pro_imagen, :pro_inversion,
                :pro_inversion_retorno, :pro_inversion_uso, :pro_ciudad_id,
                :pro_remoto, :pro_etapa, :pro_sector, :pro_busca, :pro_compromiso, :pro_pitch_url,
                :pro_estado, :pro_fecha_inicio, :creado_por, :creado_fecha)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id' => $proyecto->usu_id,
            'pro_titulo' => $proyecto->pro_titulo,
            'pro_descripcion' => $proyecto->pro_descripcion,
            'pro_imagen' => $proyecto->pro_imagen,
            'pro_inversion' => $proyecto->pro_inversion,
            'pro_inversion_retorno' => $proyecto->pro_inversion_retorno,
            'pro_inversion_uso' => $proyecto->pro_inversion_uso,
            'pro_ciudad_id' => $proyecto->pro_ciudad_id,
            'pro_remoto' => $proyecto->pro_remoto ? 1 : 0,
            'pro_etapa' => $proyecto->pro_etapa,
            'pro_sector' => $proyecto->pro_sector,
            'pro_busca' => $proyecto->pro_busca,
            'pro_compromiso' => $proyecto->pro_compromiso,
            'pro_pitch_url' => $proyecto->pro_pitch_url,
            'pro_estado' => $proyecto->pro_estado,
            'pro_fecha_inicio' => $proyecto->pro_fecha_inicio,
            'creado_por' => $proyecto->creado_por,
            'creado_fecha' => $proyecto->creado_fecha
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function buscarPublicoPorId(int $id): ?array
    {
        $sql = "SELECT
                    pro.*,
                    pro.usu_id AS creador_id,
                    TRIM(CONCAT(COALESCE(per.per_nombres, ''), ' ', COALESCE(per.per_ape_paterno, ''))) AS creador_nombre,
                    per.per_imagen AS creador_imagen
                FROM proyecto pro
                LEFT JOIN perfil per ON per.usu_id = pro.usu_id
                WHERE pro.pro_id = :pro_id AND pro.pro_estado = 1
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $id]);
        $datos = $stmt->fetch();

        return $datos ?: null;
    }

    public function buscarPorId(int $id): ?Proyecto
    {
        $sql = "SELECT * FROM proyecto WHERE pro_id = :pro_id LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pro_id' => $id]);
        
        $datos = $stmt->fetch();
        
        if (!$datos) {
            return null;
        }
        
        return new Proyecto($datos);
    }

    public function buscarPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT * FROM proyecto WHERE usu_id = :usu_id ORDER BY creado_fecha DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);
        
        $proyectos = [];
        
        while ($datos = $stmt->fetch()) {
            $proyectos[] = new Proyecto($datos);
        }
        
        return $proyectos;
    }

    public function actualizar(Proyecto $proyecto): bool
    {
        $sql = "UPDATE proyecto SET pro_titulo = :pro_titulo, pro_descripcion = :pro_descripcion, 
                pro_imagen = :pro_imagen, pro_inversion = :pro_inversion,
                pro_inversion_retorno = :pro_inversion_retorno, pro_inversion_uso = :pro_inversion_uso, pro_ciudad_id = :pro_ciudad_id, pro_remoto = :pro_remoto, 
                pro_etapa = :pro_etapa, pro_sector = :pro_sector, pro_busca = :pro_busca,
                pro_compromiso = :pro_compromiso, pro_pitch_url = :pro_pitch_url,
                pro_estado = :pro_estado, pro_fecha_inicio = :pro_fecha_inicio, 
                pro_fecha_cierre = :pro_fecha_cierre, actualizado_por = :actualizado_por, 
                actualizado_fecha = :actualizado_fecha WHERE pro_id = :pro_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'pro_titulo' => $proyecto->pro_titulo,
            'pro_descripcion' => $proyecto->pro_descripcion,
            'pro_imagen' => $proyecto->pro_imagen,
            'pro_inversion' => $proyecto->pro_inversion,
            'pro_inversion_retorno' => $proyecto->pro_inversion_retorno,
            'pro_inversion_uso' => $proyecto->pro_inversion_uso,
            'pro_ciudad_id' => $proyecto->pro_ciudad_id,
            'pro_remoto' => $proyecto->pro_remoto ? 1 : 0,
            'pro_etapa' => $proyecto->pro_etapa,
            'pro_sector' => $proyecto->pro_sector,
            'pro_busca' => $proyecto->pro_busca,
            'pro_compromiso' => $proyecto->pro_compromiso,
            'pro_pitch_url' => $proyecto->pro_pitch_url,
            'pro_estado' => $proyecto->pro_estado,
            'pro_fecha_inicio' => $proyecto->pro_fecha_inicio,
            'pro_fecha_cierre' => $proyecto->pro_fecha_cierre,
            'actualizado_por' => $proyecto->actualizado_por,
            'actualizado_fecha' => $proyecto->actualizado_fecha,
            'pro_id' => $proyecto->pro_id
        ]);
    }

    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM proyecto WHERE pro_id = :pro_id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['pro_id' => $id]);
    }

    public function actualizarEstado(int $proyectoId, int $estado, int $usuarioId): bool
    {
        $sql = "UPDATE proyecto
                SET pro_estado = :estado,
                    actualizado_por = :usuario,
                    actualizado_fecha = NOW()
                WHERE pro_id = :pro_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'estado' => $estado,
            'usuario' => $usuarioId,
            'pro_id' => $proyectoId
        ]);
    }

    public function tituloExisteParaUsuario(string $titulo, int $usuarioId): bool
    {
        $sql = "SELECT COUNT(*) as total FROM proyecto 
                WHERE usu_id = :usu_id AND pro_titulo = :pro_titulo AND pro_estado = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId, 'pro_titulo' => $titulo]);
        
        $resultado = $stmt->fetch();
        
        return (int) $resultado['total'] > 0;
    }

    public function ciudadExiste(int $ciudadId): bool
    {
        $sql = "SELECT COUNT(*) as total FROM ciudades WHERE ciu_id = :ciu_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ciu_id' => $ciudadId]);
        
        $resultado = $stmt->fetch();
        
        return (int) $resultado['total'] > 0;
    }

    public function listarTodos(int $usuarioId): array
    {
        $sql = "SELECT
                    pro.pro_id,
                    pro.pro_titulo,
                    pro.pro_descripcion,
                    pro.pro_imagen,
                    pro.pro_remoto,
                    pro.pro_ciudad_id,
                    pro.pro_etapa,
                    pro.pro_sector,
                    pro.pro_busca,
                    pro.pro_compromiso,
                    pro.pro_fecha_cierre,
                    pro.usu_id AS creador_id,
                    TRIM(CONCAT(COALESCE(per.per_nombres, ''), ' ', COALESCE(per.per_ape_paterno, ''))) AS creador_nombre,
                    per.per_imagen AS creador_imagen,
                    GROUP_CONCAT(DISTINCT ppf.ppf_nombre ORDER BY ppf.ppf_id SEPARATOR ',') AS perfiles_requeridos,
                    GROUP_CONCAT(DISTINCT prp.ppf_id ORDER BY prp.ppf_id SEPARATOR ',') AS perfiles_ids,
                    GROUP_CONCAT(DISTINCT pph.hab_id ORDER BY pph.hab_id SEPARATOR ',') AS habilidades_requeridas_ids,
                    COALESCE(SUM(GREATEST(prp.prp_cupos - prp.prp_cupos_ocupados, 0)), 0) AS cupos_disponibles,
                    MAX(CASE WHEN ppo.ppo_id IS NOT NULL THEN 1 ELSE 0 END) AS ya_postulado,
                    MAX(CASE WHEN pm.pm_id IS NOT NULL THEN 1 ELSE 0 END) AS ya_miembro
                FROM proyecto pro
                LEFT JOIN perfil per ON per.usu_id = pro.usu_id
                LEFT JOIN proyecto_perfil prp ON prp.pro_id = pro.pro_id AND prp.prp_estado = 1
                LEFT JOIN perfil_profesional ppf ON ppf.ppf_id = prp.ppf_id
                LEFT JOIN proyecto_perfil_habilidad pph ON pph.prp_id = prp.prp_id AND pph.pph_estado = 1
                LEFT JOIN proyecto_postulacion ppo ON ppo.pro_id = pro.pro_id AND ppo.usu_id = :usu_id_post
                LEFT JOIN proyecto_miembro pm ON pm.pro_id = pro.pro_id AND pm.usu_id = :usu_id_miem
                WHERE pro.pro_estado = 1
                  AND pro.usu_id <> :usu_id
                  AND NOT EXISTS (
                      SELECT 1 FROM usuario_bloqueo b
                      WHERE (b.bloqueador_id = :usu_id_blo1 AND b.bloqueado_id = pro.usu_id)
                         OR (b.bloqueador_id = pro.usu_id AND b.bloqueado_id = :usu_id_blo2)
                  )
                GROUP BY pro.pro_id, pro.pro_titulo, pro.pro_descripcion, pro.pro_imagen,
                         pro.pro_remoto, pro.pro_ciudad_id, pro.pro_etapa, pro.pro_sector, pro.pro_busca,
                         pro.pro_compromiso, pro.pro_fecha_cierre, pro.usu_id, per.per_nombres,
                         per.per_ape_paterno, per.per_imagen, pro.creado_fecha
                ORDER BY pro.creado_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_id'      => $usuarioId,
            'usu_id_post' => $usuarioId,
            'usu_id_miem' => $usuarioId,
            'usu_id_blo1' => $usuarioId,
            'usu_id_blo2' => $usuarioId,
        ]);

        return $stmt->fetchAll();
    }

    public function contarPorCreador(int $usuarioId): int
    {
        $sql = "SELECT COUNT(*) as total FROM proyecto WHERE usu_id = :usu_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usu_id' => $usuarioId]);

        $fila = $stmt->fetch();

        return (int)($fila['total'] ?? 0);
    }


    /**
     * Proyectos donde el usuario aún puede postular: misma ciudad o remotos,
     * con cupos libres, sin postulación previa y sin bloqueos entre ambos.
     * Nota: con PDO::ATTR_EMULATE_PREPARES=false cada placeholder con nombre debe ser único.
     */
    public function buscarCompatiblesDisponibles(
        int $usuarioId,
        ?int $perfilProfesionalId,
        array $habilidadIds,
        ?int $ciudadId,
        int $limite = 20,
        int $offset = 0
    ): array {
        $params = [
            ':usuario_post' => $usuarioId,
            ':usuario_miem' => $usuarioId,
            ':usuario_prop' => $usuarioId,
            ':usuario_blo1' => $usuarioId,
            ':usuario_blo2' => $usuarioId,
            ':ciudad_id'    => $ciudadId,
            ':ppf_id_a'     => $perfilProfesionalId,
            ':ppf_id_b'     => $perfilProfesionalId,
        ];

        if (!empty($habilidadIds)) {
            $placeholders = [];
            foreach (array_values($habilidadIds) as $indice => $habId) {
                $placeholder = ':hab_' . $indice;
                $placeholders[] = $placeholder;
                $params[$placeholder] = (int)$habId;
            }
            $habilidadCase = 'SUM(CASE WHEN pph.hab_id IN (' . implode(',', $placeholders) . ') THEN 1 ELSE 0 END)';
        } else {
            $habilidadCase = '0';
        }

        $sql = "SELECT pro.*,
                       prp_stats.perfiles_requeridos,
                       COALESCE(hab_stats.habilidades_requeridas, '') AS habilidades_requeridas,
                       prp_stats.cupos_disponibles,
                       prp_stats.coincide_perfil,
                       COALESCE(hab_stats.coincidencias_habilidad, 0) AS coincidencias_habilidad
                FROM proyecto pro
                INNER JOIN (
                    SELECT prp.pro_id,
                           GROUP_CONCAT(DISTINCT prp.ppf_id) AS perfiles_requeridos,
                           SUM(GREATEST(prp.prp_cupos - prp.prp_cupos_ocupados, 0)) AS cupos_disponibles,
                           MAX(CASE WHEN :ppf_id_a IS NOT NULL AND prp.ppf_id = :ppf_id_b THEN 1 ELSE 0 END) AS coincide_perfil
                    FROM proyecto_perfil prp
                    WHERE prp.prp_estado = 1
                    GROUP BY prp.pro_id
                ) prp_stats ON prp_stats.pro_id = pro.pro_id
                LEFT JOIN (
                    SELECT prp.pro_id,
                           GROUP_CONCAT(DISTINCT pph.hab_id) AS habilidades_requeridas,
                           {$habilidadCase} AS coincidencias_habilidad
                    FROM proyecto_perfil prp
                    LEFT JOIN proyecto_perfil_habilidad pph ON pph.prp_id = prp.prp_id AND pph.pph_estado = 1
                    WHERE prp.prp_estado = 1
                    GROUP BY prp.pro_id
                ) hab_stats ON hab_stats.pro_id = pro.pro_id
                LEFT JOIN (
                    SELECT DISTINCT pro_id FROM proyecto_postulacion WHERE usu_id = :usuario_post
                ) postulaciones ON postulaciones.pro_id = pro.pro_id
                LEFT JOIN (
                    SELECT DISTINCT pro_id FROM proyecto_miembro WHERE usu_id = :usuario_miem
                ) miembros ON miembros.pro_id = pro.pro_id
                WHERE pro.pro_estado = 1
                  AND (pro.pro_fecha_cierre IS NULL OR pro.pro_fecha_cierre > NOW())
                  AND pro.usu_id <> :usuario_prop
                  AND (pro.pro_remoto = 1 OR pro.pro_ciudad_id = :ciudad_id)
                  AND postulaciones.pro_id IS NULL
                  AND miembros.pro_id IS NULL
                  AND prp_stats.cupos_disponibles > 0
                  AND NOT EXISTS (
                      SELECT 1 FROM usuario_bloqueo b
                      WHERE (b.bloqueador_id = :usuario_blo1 AND b.bloqueado_id = pro.usu_id)
                         OR (b.bloqueador_id = pro.usu_id AND b.bloqueado_id = :usuario_blo2)
                  )
                ORDER BY prp_stats.coincide_perfil DESC,
                         COALESCE(hab_stats.coincidencias_habilidad, 0) DESC,
                         prp_stats.cupos_disponibles DESC,
                         pro.creado_fecha DESC
                LIMIT :limite OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $placeholder => $valor) {
            $stmt->bindValue($placeholder, $valor, $valor === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        }

        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Proyectos publicados en los últimos N días (para recomendaciones semanales).
     */
    public function listarRecientesActivos(int $dias): array
    {
        $sql = "SELECT pro.pro_id, pro.usu_id, pro.pro_titulo, pro.pro_remoto, pro.pro_ciudad_id,
                       pro.pro_sector, pro.pro_busca,
                       GROUP_CONCAT(DISTINCT prp.ppf_id) AS perfiles_ids
                FROM proyecto pro
                INNER JOIN proyecto_perfil prp ON prp.pro_id = pro.pro_id AND prp.prp_estado = 1
                WHERE pro.pro_estado = 1
                  AND pro.creado_fecha >= DATE_SUB(NOW(), INTERVAL :dias DAY)
                  AND (pro.pro_fecha_cierre IS NULL OR pro.pro_fecha_cierre > NOW())
                GROUP BY pro.pro_id, pro.usu_id, pro.pro_titulo, pro.pro_remoto, pro.pro_ciudad_id,
                         pro.pro_sector, pro.pro_busca";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':dias', $dias, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
