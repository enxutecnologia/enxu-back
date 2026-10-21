<?php

namespace App\Services;

use App\Core\TareasPosteriores;
use App\Repositories\ModeracionRepository;
use App\Repositories\PerfilRepository;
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

    /** Mismos textos que muestra la app al reportar. */
    private const ETIQUETAS_MOTIVO = [
        'acoso'                 => 'Acoso o lenguaje ofensivo',
        'fraude'                => 'Estafa o fraude',
        'spam'                  => 'Spam o publicidad',
        'perfil_falso'          => 'Perfil falso',
        'suplantacion'          => 'Suplanta a otra persona o empresa',
        'contenido_inapropiado' => 'Contenido inapropiado',
        'otro'                  => 'Otro motivo',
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

        // El correo a quien modera sale después de responder: el usuario no lo espera.
        // Si falla, el reporte ya quedó guardado.
        $aviso = [
            'rep_id'  => $reporteId,
            'motivo'  => $motivo,
            'detalle' => $detalle !== '' ? $detalle : null,
            'origen'  => $conversacionId
                ? "Chat (conversación #{$conversacionId})"
                : ($proyectoId ? "Proyecto #{$proyectoId}" : 'Perfil'),
            'bloqueo' => $bloquear,
        ];
        TareasPosteriores::agregar(fn() => $this->enviarAvisoReporte($usuarioId, $reportadoId, $aviso));

        return [
            'rep_id'    => $reporteId,
            'bloqueado' => $bloquear,
        ];
    }

    /** Arma y envía el correo de aviso del reporte a quien modera. */
    private function enviarAvisoReporte(int $reportanteId, int $reportadoId, array $aviso): void
    {
        // Primer correo configurado (no vacío) en este orden
        $destino = '';
        foreach (['MODERACION_EMAIL', 'SOPORTE_EMAIL', 'SMTP_FROM_EMAIL', 'SMTP_USERNAME'] as $variable) {
            $valor = trim((string)($_ENV[$variable] ?? ''));
            if ($valor !== '') {
                $destino = $valor;
                break;
            }
        }
        if ($destino === '') {
            error_log("[Moderacion] Reporte #{$aviso['rep_id']} sin aviso: no hay correo de moderación configurado");
            return;
        }

        $fecha = (new \DateTime('now', new \DateTimeZone('America/Lima')))->format('d/m/Y H:i');

        $enviado = (new EmailService())->enviarAvisoReporte($destino, [
            'rep_id'             => $aviso['rep_id'],
            'fecha'              => $fecha,
            'motivo'             => self::ETIQUETAS_MOTIVO[$aviso['motivo']] ?? $aviso['motivo'],
            'detalle'            => $aviso['detalle'],
            'origen'             => $aviso['origen'],
            'bloqueo'            => $aviso['bloqueo'],
            'reportante'         => $this->datosPersona($reportanteId),
            'reportado'          => $this->datosPersona($reportadoId),
            'reportes_recibidos' => $this->moderacionRepo->contarReportesRecibidos($reportadoId),
        ]);

        if (!$enviado) {
            error_log("[Moderacion] No se pudo enviar el aviso del reporte #{$aviso['rep_id']}");
        }
    }

    /** Nombre, correo e id de un usuario para el aviso. */
    private function datosPersona(int $usuarioId): array
    {
        $usuario = $this->usuarioRepo->buscarPorId($usuarioId);
        $perfil = (new PerfilRepository())->obtenerPorUsuario($usuarioId);

        $nombre = $perfil
            ? trim(implode(' ', array_filter([
                $perfil->per_nombres,
                $perfil->per_ape_paterno,
                $perfil->per_ape_materno,
            ])))
            : '';

        return [
            'id'     => $usuarioId,
            'nombre' => $nombre,
            'email'  => $usuario ? (string)$usuario->usu_email : '',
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
