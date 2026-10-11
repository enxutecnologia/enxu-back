<?php

namespace App\Services;

use App\Repositories\UsuarioRepository;
use App\Services\Soporte\ArchivoService;
use App\Utils\Database;
use PDO;

/**
 * Eliminación definitiva de la cuenta y todos sus datos personales
 * (requisito de Google Play: "Account deletion").
 */
class CuentaService
{
    public const TEXTO_CONFIRMACION = 'ELIMINAR';

    private PDO $db;
    private UsuarioRepository $usuarioRepo;
    private ArchivoService $archivoService;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
        $this->usuarioRepo = new UsuarioRepository();
        $this->archivoService = new ArchivoService();
    }

    public function eliminarCuenta(int $usuarioId, array $datos): array
    {
        $usuario = $this->usuarioRepo->buscarPorId($usuarioId);
        if (!$usuario) {
            throw new \RuntimeException('Usuario no encontrado', 404);
        }

        $confirmacion = strtoupper(trim((string)($datos['confirmacion'] ?? '')));
        if ($confirmacion !== self::TEXTO_CONFIRMACION) {
            throw new \InvalidArgumentException('Debes escribir ' . self::TEXTO_CONFIRMACION . ' para confirmar');
        }

        // Las cuentas creadas con correo deben confirmar su contraseña.
        // Las cuentas de Google tienen una contraseña aleatoria que el usuario no conoce.
        if (!$this->esCuentaSocial($usuarioId)) {
            $password = (string)($datos['password'] ?? '');
            if ($password === '' || !password_verify($password, $usuario->usu_password)) {
                throw new \RuntimeException('La contraseña es incorrecta', 401);
            }
        }

        $archivos = $this->recolectarArchivos($usuarioId);

        $this->db->beginTransaction();
        try {
            $this->liberarReferenciasDeAuditoria($usuarioId);
            $this->eliminarChatLegado($usuarioId);

            // El resto de tablas (perfil, proyectos, postulaciones, conversaciones,
            // mensajes, tokens, dispositivos, bloqueos, etc.) se eliminan en cascada.
            $stmt = $this->db->prepare('DELETE FROM usuario WHERE usu_id = :usu_id');
            $stmt->execute(['usu_id' => $usuarioId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        foreach ($archivos as $ruta) {
            $this->archivoService->eliminarArchivo($ruta);
        }

        error_log("[Cuenta] Usuario {$usuarioId} eliminó su cuenta (" . count($archivos) . ' archivos borrados)');

        return ['eliminada' => true];
    }

    private function esCuentaSocial(int $usuarioId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM login_social WHERE usu_id = :usu_id LIMIT 1');
        $stmt->execute(['usu_id' => $usuarioId]);

        return (bool)$stmt->fetchColumn();
    }

    /**
     * Rutas de imágenes subidas por el usuario o enviadas en sus conversaciones.
     */
    private function recolectarArchivos(int $usuarioId): array
    {
        $consultas = [
            'SELECT per_imagen AS ruta FROM perfil WHERE usu_id = :usu_id',
            'SELECT pp.por_imagen AS ruta FROM perfil_portafolio pp
                INNER JOIN perfil p ON p.per_id = pp.per_id WHERE p.usu_id = :usu_id',
            'SELECT pro_imagen AS ruta FROM proyecto WHERE usu_id = :usu_id',
            'SELECT pma.pma_ruta AS ruta FROM proyecto_mensaje_adjunto pma
                INNER JOIN proyecto_mensaje pm ON pm.pmj_id = pma.pmj_id
                INNER JOIN proyecto_conversacion pc ON pc.pc_id = pm.pc_id
                WHERE pc.creador_id = :usu_id OR pc.socio_id = :usu_id2',
        ];

        $rutas = [];
        foreach ($consultas as $sql) {
            $stmt = $this->db->prepare($sql);
            $params = ['usu_id' => $usuarioId];
            if (str_contains($sql, ':usu_id2')) {
                $params['usu_id2'] = $usuarioId;
            }
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $ruta) {
                if ($ruta && !preg_match('#^https?://#i', $ruta)) {
                    $rutas[] = $ruta;
                }
            }
        }

        return array_values(array_unique($rutas));
    }

    /**
     * Columnas creado_por / actualizado_por de catálogos compartidos que no tienen
     * ON DELETE CASCADE: se ponen en NULL para que el catálogo se conserve.
     */
    private function liberarReferenciasDeAuditoria(int $usuarioId): void
    {
        $tablas = ['habilidades', 'perfil_profesional', 'ciudades', 'departamentos', 'paises', 'conversaciones'];

        foreach ($tablas as $tabla) {
            foreach (['creado_por', 'actualizado_por'] as $columna) {
                $sql = "UPDATE `{$tabla}` SET `{$columna}` = NULL WHERE `{$columna}` = :usu_id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute(['usu_id' => $usuarioId]);
            }
        }
    }

    /**
     * Tablas del chat antiguo (conversaciones / mensajes / participantes_conversacion)
     * que referencian al usuario sin cascada.
     */
    private function eliminarChatLegado(int $usuarioId): void
    {
        $sentencias = [
            'DELETE FROM mensajes WHERE men_remitente_id = :usu_id',
            'DELETE FROM participantes_conversacion WHERE usu_id = :usu_id',
        ];

        foreach ($sentencias as $sql) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['usu_id' => $usuarioId]);
        }
    }
}
