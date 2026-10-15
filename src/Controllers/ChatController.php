<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\ProyectoException;
use App\Middleware\AutenticacionMiddleware;
use App\Services\ChatService;

class ChatController
{
    private ChatService $chatService;

    public function __construct()
    {
        $this->chatService = new ChatService();
    }

    public function listarConversaciones(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $conversaciones = $this->chatService->obtenerConversaciones($usuario->usu_id);

            $total = count($conversaciones);
            $payload = [
                'total' => $total,
                'total_no_leidos' => $this->chatService->totalNoLeidos($conversaciones),
                'conversaciones' => $conversaciones
            ];

            $mensaje = $total > 0
                ? 'Conversaciones obtenidas correctamente'
                : 'Aún no tienes conversaciones disponibles';

            Response::exito($mensaje, $payload);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }

    public function obtenerMensajes(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();

            $conversacionId = isset($_GET['conversacion_id']) ? (int) $_GET['conversacion_id'] : 0;
            $limite = isset($_GET['limite']) ? max(1, (int) $_GET['limite']) : 50;
            $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;

            if ($conversacionId <= 0) {
                Response::error('Debe indicar un conversacion_id válido', 400);
                return;
            }

            $mensajes = $this->chatService->obtenerMensajes($conversacionId, $usuario->usu_id, $limite, $offset);

            Response::exito('Mensajes obtenidos correctamente', [
                'conversacion_id' => $conversacionId,
                'mensajes' => $mensajes
            ]);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }

    public function enviarMensajeTexto(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];

            $conversacionId = isset($payload['conversacion_id']) ? (int) $payload['conversacion_id'] : 0;
            $contenido = isset($payload['contenido']) ? trim((string) $payload['contenido']) : '';

            if ($conversacionId <= 0 || $contenido === '') {
                Response::error('Debe enviar conversacion_id y contenido', 400);
                return;
            }

            $resultado = $this->chatService->enviarMensajeTexto($conversacionId, $usuario->usu_id, $contenido);

            Response::exito('Mensaje enviado correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }

    public function guardarFcmToken(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];

            $token = trim($payload['fcm_token'] ?? '');
            if (empty($token)) {
                Response::error('El campo fcm_token es requerido', 400);
                return;
            }

            $this->chatService->guardarFcmToken($usuario->usu_id, $token);
            Response::exito('Token FCM guardado correctamente');
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }

    /**
     * Autenticación de canales privados de Pusher.
     * El SDK envía socket_id y channel_name (form-urlencoded o JSON).
     */
    public function autorizarPusher(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;

            $socketId = trim((string)($payload['socket_id'] ?? ''));
            $canal    = trim((string)($payload['channel_name'] ?? ''));

            if ($socketId === '' || $canal === '') {
                Response::error('socket_id y channel_name son requeridos', 400);
                return;
            }

            $firma = $this->chatService->autorizarCanalPusher((int)$usuario->usu_id, $canal, $socketId);

            // Pusher espera exactamente {"auth": "..."} sin envoltorio
            Response::json(json_decode($firma, true) ?? ['auth' => $firma]);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 403);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }

    public function marcarLeida(int $conversacionId): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $resultado = $this->chatService->marcarLeida($conversacionId, (int)$usuario->usu_id);

            Response::exito('Conversación marcada como leída', $resultado);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    public function eliminarConexion(int $conversacionId): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $this->chatService->eliminarConexion($conversacionId, $usuario->usu_id);

            Response::exito('Conexión eliminada correctamente', ['pc_id' => $conversacionId]);
        } catch (\Throwable $e) {
            $code = $e->getCode() >= 100 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error(Response::mensajeSeguro($e), $code);
        }
    }

    public function enviarMensajeImagen(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();

            $conversacionId = isset($_POST['conversacion_id']) ? (int) $_POST['conversacion_id'] : 0;
            $archivo = $_FILES['archivo'] ?? null;

            if ($conversacionId <= 0 || !$archivo) {
                Response::error('Debe enviar conversacion_id y el archivo de imagen', 400);
                return;
            }

            $resultado = $this->chatService->enviarMensajeImagen($conversacionId, $usuario->usu_id, $archivo);

            Response::exito('Imagen enviada correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), 500);
        }
    }
}
