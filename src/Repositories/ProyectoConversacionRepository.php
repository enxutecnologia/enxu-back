<?php

namespace App\Repositories;

use App\Models\ProyectoConversacion;
use App\Utils\Database;
use PDO;

class ProyectoConversacionRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
    }

    public function crear(ProyectoConversacion $conversacion): int
    {
        $sql = "INSERT INTO proyecto_conversacion (pro_id, creador_id, socio_id, pc_estado, pc_ultimo_mensaje, pc_ultimo_mensaje_tipo, pc_ultimo_mensaje_fecha, creado_por, creado_fecha)
                VALUES (:pro_id, :creador_id, :socio_id, :estado, :ultimo_mensaje, :ultimo_tipo, :ultimo_fecha, :creado_por, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $conversacion->pro_id,
            'creador_id' => $conversacion->creador_id,
            'socio_id' => $conversacion->socio_id,
            'estado' => $conversacion->pc_estado,
            'ultimo_mensaje' => $conversacion->pc_ultimo_mensaje,
            'ultimo_tipo' => $conversacion->pc_ultimo_mensaje_tipo,
            'ultimo_fecha' => $conversacion->pc_ultimo_mensaje_fecha,
            'creado_por' => $conversacion->creado_por,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function obtenerPorProyectoYSocio(int $proyectoId, int $socioId): ?ProyectoConversacion
    {
        $sql = "SELECT * FROM proyecto_conversacion WHERE pro_id = :pro_id AND socio_id = :socio_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $proyectoId,
            'socio_id' => $socioId,
        ]);

        $datos = $stmt->fetch();

        return $datos ? new ProyectoConversacion($datos) : null;
    }

    public function obtenerPorParticipantes(int $proyectoId, int $usuarioA, int $usuarioB): ?ProyectoConversacion
    {
        $sql = "SELECT * FROM proyecto_conversacion
                WHERE pro_id = :pro_id AND ((creador_id = :usuario_a AND socio_id = :usuario_b)
                    OR (creador_id = :usuario_b AND socio_id = :usuario_a))
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'pro_id' => $proyectoId,
            'usuario_a' => $usuarioA,
            'usuario_b' => $usuarioB,
        ]);

        $datos = $stmt->fetch();

        return $datos ? new ProyectoConversacion($datos) : null;
    }

    public function obtenerPorId(int $conversacionId): ?ProyectoConversacion
    {
        $sql = "SELECT * FROM proyecto_conversacion WHERE pc_id = :pc_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pc_id' => $conversacionId]);
        $datos = $stmt->fetch();

        return $datos ? new ProyectoConversacion($datos) : null;
    }

    public function listarPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT * FROM proyecto_conversacion
                WHERE creador_id = :usuario_creador OR socio_id = :usuario_socio
                ORDER BY actualizado_fecha DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_creador' => $usuarioId,
            'usuario_socio'   => $usuarioId,
        ]);

        $resultado = [];
        while ($fila = $stmt->fetch()) {
            $resultado[] = new ProyectoConversacion($fila);
        }

        return $resultado;
    }

    public function listarEnriquecidoPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT
                    pc.pc_id,
                    pc.pro_id,
                    pc.creador_id,
                    pc.socio_id,
                    pc.pc_estado,
                    pc.pc_ultimo_mensaje,
                    pc.pc_ultimo_mensaje_tipo,
                    pc.pc_ultimo_mensaje_fecha,
                    pro.pro_titulo,
                    CASE WHEN pc.creador_id = :usu_case THEN pc.socio_id ELSE pc.creador_id END AS contacto_id,
                    TRIM(CONCAT(COALESCE(per.per_nombres, ''), ' ', COALESCE(per.per_ape_paterno, ''))) AS contacto_nombre,
                    per.per_imagen AS contacto_imagen
                FROM proyecto_conversacion pc
                LEFT JOIN proyecto pro ON pro.pro_id = pc.pro_id
                LEFT JOIN perfil per ON per.usu_id = CASE WHEN pc.creador_id = :usu_join THEN pc.socio_id ELSE pc.creador_id END
                WHERE (pc.creador_id = :usu_creador OR pc.socio_id = :usu_socio)
                  AND pc.pc_estado = 1
                ORDER BY pc.actualizado_fecha DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usu_case'    => $usuarioId,
            'usu_join'    => $usuarioId,
            'usu_creador' => $usuarioId,
            'usu_socio'   => $usuarioId,
        ]);

        return $stmt->fetchAll();
    }

    public function listarContactosPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT DISTINCT
                    CASE WHEN pc.creador_id = :usuario_base_case THEN pc.socio_id ELSE pc.creador_id END AS contacto_id,
                    u.usu_email,
                    per.per_nombres,
                    per.per_ape_paterno,
                    per.per_ape_materno,
                    per.per_titulo
                FROM proyecto_conversacion pc
                INNER JOIN usuario u
                    ON u.usu_id = CASE WHEN pc.creador_id = :usuario_join_case THEN pc.socio_id ELSE pc.creador_id END
                LEFT JOIN perfil per ON per.usu_id = u.usu_id
                WHERE (pc.creador_id = :usuario_filtro_creador OR pc.socio_id = :usuario_filtro_socio)
                  AND pc.pc_estado = 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_base_case' => $usuarioId,
            'usuario_join_case' => $usuarioId,
            'usuario_filtro_creador' => $usuarioId,
            'usuario_filtro_socio' => $usuarioId,
        ]);

        $contactos = [];
        while ($fila = $stmt->fetch()) {
            $contactos[] = [
                'contacto_id' => (int)$fila['contacto_id'],
                'usu_email' => $fila['usu_email'],
                'per_nombres' => $fila['per_nombres'],
                'per_ape_paterno' => $fila['per_ape_paterno'],
                'per_ape_materno' => $fila['per_ape_materno'],
                'per_titulo' => $fila['per_titulo'],
            ];
        }

        return $contactos;
    }

    /**
     * Cuántos contactos distintos tiene el usuario (mismo criterio que
     * listarContactosPorUsuario), sin traer sus datos.
     */
    public function contarContactosPorUsuario(int $usuarioId): int
    {
        $sql = "SELECT COUNT(DISTINCT u.usu_id)
                FROM proyecto_conversacion pc
                INNER JOIN usuario u
                    ON u.usu_id = CASE WHEN pc.creador_id = :usuario_join_case THEN pc.socio_id ELSE pc.creador_id END
                WHERE (pc.creador_id = :usuario_filtro_creador OR pc.socio_id = :usuario_filtro_socio)
                  AND pc.pc_estado = 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_join_case' => $usuarioId,
            'usuario_filtro_creador' => $usuarioId,
            'usuario_filtro_socio' => $usuarioId,
        ]);

        return (int)$stmt->fetchColumn();
    }

    public function existeEntreUsuariosDirecta(int $usuarioA, int $usuarioB): ?int
    {
        $sql = "SELECT pc_id FROM proyecto_conversacion
                WHERE pro_id IS NULL
                  AND ((creador_id = :a1 AND socio_id = :b1) OR (creador_id = :b2 AND socio_id = :a2))
                  AND pc_estado = 1
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['a1' => $usuarioA, 'b1' => $usuarioB, 'b2' => $usuarioB, 'a2' => $usuarioA]);
        $fila = $stmt->fetch();

        return $fila ? (int)$fila['pc_id'] : null;
    }

    public function desactivar(int $conversacionId, int $usuarioId): bool
    {
        $sql = "UPDATE proyecto_conversacion
                SET pc_estado = 0, actualizado_por = :usuario, actualizado_fecha = NOW()
                WHERE pc_id = :pc_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'usuario' => $usuarioId,
            'pc_id'   => $conversacionId,
        ]);
    }

    public function actualizarUltimoMensaje(int $conversacionId, string $contenido, int $tipo, string $fecha, int $usuarioId): bool
    {
        $sql = "UPDATE proyecto_conversacion
                SET pc_ultimo_mensaje = :contenido,
                    pc_ultimo_mensaje_tipo = :tipo,
                    pc_ultimo_mensaje_fecha = :fecha,
                    actualizado_por = :usuario,
                    actualizado_fecha = NOW()
                WHERE pc_id = :pc_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'contenido' => $contenido,
            'tipo' => $tipo,
            'fecha' => $fecha,
            'usuario' => $usuarioId,
            'pc_id' => $conversacionId,
        ]);
    }
}


//Subir de nuevo el archivo ProyectoConversacionRepository.php con los cambios realizados en la rama de desarrollo. Gerson