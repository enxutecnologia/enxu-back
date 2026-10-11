<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Repositories\ModeracionRepository;
use App\Repositories\ProyectoRepository;
use App\Utils\Database;
use PDO;

/**
 * Envía una notificación semanal con la cantidad de proyectos nuevos compatibles.
 * Se ejecuta desde cron: php bin/recomendaciones_semanales.php
 */
class RecomendacionService
{
    private const AFINIDAD_MINIMA = 50;
    private const DIAS_VENTANA = 7;

    private PDO $db;
    private ProyectoRepository $proyectoRepo;
    private ModeracionRepository $moderacionRepo;
    private AfinidadService $afinidadService;
    private FcmService $fcmService;

    public function __construct()
    {
        $this->db = Database::obtenerConexion();
        $this->proyectoRepo = new ProyectoRepository();
        $this->moderacionRepo = new ModeracionRepository();
        $this->afinidadService = new AfinidadService();
        $this->fcmService = new FcmService();
    }

    public function enviarSemanal(): array
    {
        $proyectos = $this->proyectoRepo->listarRecientesActivos(self::DIAS_VENTANA);
        if (empty($proyectos)) {
            return ['usuarios_notificados' => 0, 'proyectos_nuevos' => 0];
        }

        $notificados = 0;
        foreach ($this->usuariosPendientes() as $usuarioId) {
            $cantidad = $this->contarCompatibles($usuarioId, $proyectos);
            if ($cantidad === 0) {
                continue;
            }

            $this->fcmService->notificarRecomendaciones($usuarioId, $cantidad);
            $this->registrarEnvio($usuarioId, $cantidad);
            $notificados++;
        }

        return ['usuarios_notificados' => $notificados, 'proyectos_nuevos' => count($proyectos)];
    }

    /**
     * Usuarios con un dispositivo activo y que no recibieron recomendaciones en los últimos 6 días.
     */
    private function usuariosPendientes(): array
    {
        $sql = "SELECT DISTINCT d.usu_id
                FROM dispositivo d
                INNER JOIN usuario u ON u.usu_id = d.usu_id AND u.usu_estado = 1
                WHERE d.fcm_token IS NOT NULL AND d.dis_estado = 1
                  AND NOT EXISTS (
                      SELECT 1 FROM notificacion_recomendacion n
                      WHERE n.usu_id = d.usu_id AND n.creado_fecha >= DATE_SUB(NOW(), INTERVAL 6 DAY)
                  )";

        return array_map('intval', $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
    }

    private function contarCompatibles(int $usuarioId, array $proyectos): int
    {
        $contexto = $this->afinidadService->contextoUsuario($usuarioId);
        if (!$contexto['perfil']) {
            return 0;
        }

        $cantidad = 0;
        foreach ($proyectos as $proyecto) {
            if ((int)$proyecto['usu_id'] === $usuarioId) {
                continue;
            }

            if ($this->moderacionRepo->existeBloqueoEntre($usuarioId, (int)$proyecto['usu_id'])) {
                continue;
            }

            $afinidad = $this->afinidadService->calcular($contexto, [
                'ppf_ids' => CatalogoMatch::csvALista($proyecto['perfiles_ids'] ?? null),
                'hab_ids' => [],
                'remoto'  => (int)$proyecto['pro_remoto'],
                'ciu_id'  => $proyecto['pro_ciudad_id'],
                'sector'  => $proyecto['pro_sector'],
                'busca'   => CatalogoMatch::csvALista($proyecto['pro_busca'] ?? null),
            ]);

            if ($afinidad['porcentaje'] >= self::AFINIDAD_MINIMA) {
                $cantidad++;
            }
        }

        return $cantidad;
    }

    private function registrarEnvio(int $usuarioId, int $cantidad): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notificacion_recomendacion (usu_id, nre_cantidad, creado_fecha) VALUES (:usu_id, :cantidad, NOW())'
        );
        $stmt->execute(['usu_id' => $usuarioId, 'cantidad' => $cantidad]);
    }
}
