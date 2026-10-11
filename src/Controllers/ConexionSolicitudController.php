<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Services\ConexionSolicitudService;

class ConexionSolicitudController
{
    private ConexionSolicitudService $service;

    public function __construct()
    {
        $this->service = new ConexionSolicitudService();
    }

    public function solicitar(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $datos   = json_decode(file_get_contents('php://input'), true) ?? [];

            $resultado = $this->service->enviarSolicitud($usuario->usu_id, $datos);

            Response::exito('Solicitud enviada correctamente', $resultado);
        } catch (\InvalidArgumentException $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        } catch (\RuntimeException $e) {
            $code = $e->getCode() >= 100 ? $e->getCode() : 400;
            Response::error(Response::mensajeSeguro($e), $code);
        } catch (\Throwable $e) {
            Response::error('Error al enviar la solicitud', 500);
        }
    }

    public function listarPendientes(): void
    {
        try {
            $usuario    = AutenticacionMiddleware::validar();
            $solicitudes = $this->service->listarPendientes($usuario->usu_id);

            Response::exito('Solicitudes obtenidas correctamente', [
                'total'       => count($solicitudes),
                'solicitudes' => $solicitudes,
            ]);
        } catch (\Throwable $e) {
            Response::error('Error al obtener las solicitudes', 500);
        }
    }

    public function responder(int $solicitudId): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $datos   = json_decode(file_get_contents('php://input'), true) ?? [];
            $accion  = strtolower(trim($datos['accion'] ?? ''));

            if (empty($accion)) {
                Response::error('El campo accion es requerido (aceptar o rechazar)', 400);
                return;
            }

            $resultado = $this->service->responderSolicitud($solicitudId, $accion, $usuario->usu_id);

            Response::exito('Solicitud respondida correctamente', $resultado);
        } catch (\InvalidArgumentException $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        } catch (\RuntimeException $e) {
            $code = $e->getCode() >= 100 ? $e->getCode() : 400;
            Response::error(Response::mensajeSeguro($e), $code);
        } catch (\Throwable $e) {
            error_log('[ConexionSolicitud] Error: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            Response::error('Error al responder la solicitud', 500);
        }
    }
}


//Subir de nuevo el archivo ConexionSolicitudController.php con los cambios realizados en la rama de desarrollo. Gerson