<?php

namespace App\Services;

use App\Repositories\ModeracionRepository;
use App\Repositories\UsuarioRepository;

class ModeracionService
{
    public const MOTIVOS_REPORTE = [
        'spam',
        'fraude',
        'acoso',
        'contenido_inapropiado',
        'suplantacion',
        'perfil_falso',
        'otro',
    ];

    private ModeracionRepository $moderacionRepo;
    private UsuarioRepository $usuarioRepo;

    public function __construct()
    {
        $this->moderacionRepo = new ModeracionRepository();
        $this->usuarioRepo = new UsuarioRepository();
    }

    public function bloquearUsuario(int $usuarioId, int $bloqueadoId): array
    {
        $this->validarObjetivo($usuarioId, $bloqueadoId, 'bloquearte');

        $this->moderacionRepo->bloquear($usuarioId, $bloqueadoId);
        $this->moderacionRepo->cerrarConversacionesEntre($usuarioId, $bloqueadoId);
        $this->moderacionRepo->rechazarSolicitudesPendientesEntre($usuarioId, $bloqueadoId);

        return ['usu_id' => $bloqueadoId, 'bloqueado' => true];
    }

    public function desbloquearUsuario(int $usuarioId, int $bloqueadoId): array
    {
        $this->moderacionRepo->desbloquear($usuarioId, $bloqueadoId);

        return ['usu_id' => $bloqueadoId, 'bloqueado' => false];
    }

    public function listarBloqueados(int $usuarioId): array
    {
        return $this->moderacionRepo->listarBloqueados($usuarioId);
    }

    public function existeBloqueoEntre(int $usuarioA, int $usuarioB): bool
    {
        return $this->moderacionRepo->existeBloqueoEntre($usuarioA, $usuarioB);
    }

    public function reportarUsuario(int $usuarioId, array $datos): array
    {
        $reportadoId = (int)($datos['reportado_id'] ?? 0);
        $motivo = strtolower(trim((string)($datos['motivo'] ?? '')));
        $detalle = trim((string)($datos['detalle'] ?? ''));
        $proyectoId = !empty($datos['proyecto_id']) ? (int)$datos['proyecto_id'] : null;
        $conversacionId = !empty($datos['conversacion_id']) ? (int)$datos['conversacion_id'] : null;
        $bloquear = filter_var($datos['bloquear'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $this->validarObjetivo($usuarioId, $reportadoId, 'reportarte');

        if (!in_array($motivo, self::MOTIVOS_REPORTE, true)) {
            throw new \InvalidArgumentException('Motivo de reporte inválido');
        }

        if (mb_strlen($detalle) > 1000) {
            throw new \InvalidArgumentException('El detalle no puede superar los 1000 caracteres');
        }

        // Evita abuso del sistema de reportes
        if ($this->moderacionRepo->contarReportesRecientes($usuarioId, 60) >= 10) {
            throw new \RuntimeException('Has enviado demasiados reportes. Intenta más tarde.', 429);
        }

        $reporteId = $this->moderacionRepo->crearReporte(
            $usuarioId,
            $reportadoId,
            $motivo,
            $detalle !== '' ? $detalle : null,
            $proyectoId,
            $conversacionId
        );

        error_log("[Moderacion] Nuevo reporte #{$reporteId}: usuario {$usuarioId} reportó a {$reportadoId} por '{$motivo}'");

        if ($bloquear) {
            $this->bloquearUsuario($usuarioId, $reportadoId);
        }

        return [
            'rep_id'    => $reporteId,
            'bloqueado' => $bloquear,
        ];
    }

    private function validarObjetivo(int $usuarioId, int $objetivoId, string $accion): void
    {
        if ($objetivoId <= 0) {
            throw new \InvalidArgumentException('Usuario inválido');
        }

        if ($objetivoId === $usuarioId) {
            throw new \InvalidArgumentException("No puedes {$accion} a ti mismo");
        }

        if (!$this->usuarioRepo->buscarPorId($objetivoId)) {
            throw new \RuntimeException('Usuario no encontrado', 404);
        }
    }
}
