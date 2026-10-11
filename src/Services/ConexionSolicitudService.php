<?php

namespace App\Services;

use App\Models\ConexionSolicitud;
use App\Models\ProyectoConversacion;
use App\Repositories\ConexionSolicitudRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\ModeracionRepository;
use App\Repositories\PerfilRepository;
use App\Repositories\ProyectoConversacionRepository;
use App\Repositories\UsuarioRepository;
use App\Services\FcmService;

class ConexionSolicitudService
{
    private ConexionSolicitudRepository $solicitudRepo;
    private UsuarioRepository $usuarioRepo;
    private PerfilRepository $perfilRepo;
    private ProyectoConversacionRepository $conversacionRepo;
    private FcmService $fcmService;
    private ModeracionRepository $moderacionRepo;

    public function __construct()
    {
        $this->solicitudRepo   = new ConexionSolicitudRepository();
        $this->usuarioRepo     = new UsuarioRepository();
        $this->perfilRepo      = new PerfilRepository();
        $this->conversacionRepo = new ProyectoConversacionRepository();
        $this->fcmService      = new FcmService();
        $this->moderacionRepo  = new ModeracionRepository();
    }

    public function enviarSolicitud(int $remitenteId, array $datos): array
    {
        $receptorId = (int)($datos['receptor_id'] ?? 0);
        $mensaje    = trim($datos['mensaje'] ?? '');

        if (!$receptorId) {
            throw new \InvalidArgumentException('El campo receptor_id es requerido');
        }

        if ($receptorId === $remitenteId) {
            throw new \InvalidArgumentException('No puedes enviarte una solicitud a ti mismo');
        }

        $receptor = $this->usuarioRepo->buscarPorId($receptorId);
        if (!$receptor) {
            throw new \RuntimeException('Usuario no encontrado', 404);
        }

        if ($this->moderacionRepo->existeBloqueoEntre($remitenteId, $receptorId)) {
            throw new \RuntimeException('No puedes enviar una solicitud a este usuario', 403);
        }

        if ($this->solicitudRepo->existeEntreDosUsuarios($remitenteId, $receptorId)) {
            throw new \RuntimeException('Ya existe una solicitud pendiente con este usuario', 409);
        }

        if (mb_strlen($mensaje) > 255) {
            throw new \InvalidArgumentException('El mensaje no puede superar los 255 caracteres');
        }

        $solicitud               = new ConexionSolicitud();
        $solicitud->remitente_id = $remitenteId;
        $solicitud->receptor_id  = $receptorId;
        $solicitud->sol_estado   = ConexionSolicitud::ESTADO_PENDIENTE;
        $solicitud->sol_mensaje  = $mensaje ?: null;

        // UNIQUE(remitente, receptor): si hubo una solicitud previa (p. ej. rechazada)
        // se reactiva en lugar de fallar con un error de clave duplicada.
        $id = $this->solicitudRepo->crearOReactivar($solicitud);
        $solicitud->sol_id = $id;

        // Notificar al receptor via FCM
        $perfilRemitente = $this->perfilRepo->obtenerPorUsuario($remitenteId);
        $nombreRemitente = $perfilRemitente
            ? trim(($perfilRemitente->per_nombres ?? '') . ' ' . ($perfilRemitente->per_ape_paterno ?? ''))
            : 'Un usuario';

        $this->fcmService->notificarSolicitudConexion($receptorId, $nombreRemitente, $id);

        return $solicitud->toArray();
    }

    public function listarPendientes(int $usuarioId): array
    {
        $registros = array_values(array_filter(
            $this->solicitudRepo->listarPendientesPorReceptor($usuarioId),
            fn(array $r) => !$this->moderacionRepo->existeBloqueoEntre($usuarioId, (int)$r['remitente_id'])
        ));

        return array_map(fn($r) => [
            'sol_id'       => (int)$r['sol_id'],
            'sol_mensaje'  => $r['sol_mensaje'],
            'creado_fecha' => $r['creado_fecha'],
            'remitente'    => [
                'usu_id'              => (int)$r['remitente_id'],
                'nombre'              => $r['remitente_nombre'],
                'imagen'              => $r['remitente_imagen'],
                'perfil_profesional'  => $r['remitente_perfil_profesional'],
            ],
        ], $registros);
    }

    public function responderSolicitud(int $solicitudId, string $accion, int $usuarioId): array
    {
        $solicitud = $this->solicitudRepo->buscarPorId($solicitudId);

        if (!$solicitud) {
            throw new \RuntimeException('Solicitud no encontrada', 404);
        }

        if ($solicitud->receptor_id !== $usuarioId) {
            throw new \RuntimeException('No autorizado', 403);
        }

        if ($solicitud->sol_estado !== ConexionSolicitud::ESTADO_PENDIENTE) {
            throw new \RuntimeException('La solicitud ya fue respondida', 400);
        }

        $estado = match($accion) {
            'aceptar'  => ConexionSolicitud::ESTADO_ACEPTADA,
            'rechazar' => ConexionSolicitud::ESTADO_RECHAZADA,
            default    => throw new \InvalidArgumentException('Acción inválida, usa: aceptar o rechazar'),
        };

        if ($accion === 'aceptar' && $this->moderacionRepo->existeBloqueoEntre($solicitud->remitente_id, $solicitud->receptor_id)) {
            throw new \RuntimeException('No puedes aceptar la solicitud de este usuario', 403);
        }

        $this->solicitudRepo->actualizarEstado($solicitudId, $estado);

        $conversacionId = null;

        if ($accion === 'aceptar') {
            $existente = $this->conversacionRepo->existeEntreUsuariosDirecta(
                $solicitud->remitente_id,
                $solicitud->receptor_id
            );

            if ($existente) {
                $conversacionId = $existente;
            } else {
                $conv               = new ProyectoConversacion();
                $conv->pro_id       = null;
                $conv->creador_id   = $solicitud->remitente_id;
                $conv->socio_id     = $solicitud->receptor_id;
                $conv->pc_estado    = ProyectoConversacion::ESTADO_ACTIVO;
                $conv->creado_por   = $usuarioId;

                $conversacionId = $this->conversacionRepo->crear($conv);
            }
        }

        return [
            'sol_id'          => $solicitudId,
            'estado'          => $accion === 'aceptar' ? 'aceptada' : 'rechazada',
            'conversacion_id' => $conversacionId,
        ];
    }
}

//Subir