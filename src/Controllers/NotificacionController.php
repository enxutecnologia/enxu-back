<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Repositories\ProyectoPostulacionRepository;
use App\Services\FcmService;

class NotificacionController
{
    public function push(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];

            $postulacionId = isset($payload['postulacion_id']) ? (int)$payload['postulacion_id'] : 0;
            $titulo        = trim($payload['titulo'] ?? '');
            $mensaje       = trim($payload['mensaje'] ?? '');

            if ($postulacionId <= 0 || $titulo === '' || $mensaje === '') {
                Response::error('Debe enviar postulacion_id, titulo y mensaje', 400);
                return;
            }

            $repo      = new ProyectoPostulacionRepository();
            $detalle   = $repo->obtenerDetalle($postulacionId);

            if (!$detalle) {
                Response::error('Postulación no encontrada', 404);
                return;
            }

            if ((int)$detalle['propietario_id'] !== $usuario->usu_id) {
                Response::error('No autorizado', 403);
                return;
            }

            $postulanteId = (int)$detalle['usu_id'];

            (new FcmService())->notificarPostulacionAceptada($postulanteId, $titulo, $mensaje, $postulacionId);

            Response::exito('Notificación enviada correctamente', [
                'postulacion_id' => $postulacionId,
                'receptor_id'    => $postulanteId,
            ]);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }
}
