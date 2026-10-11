<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\PasswordResetException;
use App\Services\RecuperacionPasswordService;

class RecuperacionPasswordController
{
    private RecuperacionPasswordService $service;

    public function __construct()
    {
        $this->service = new RecuperacionPasswordService();
    }

    public function solicitar(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['email'])) {
                Response::error('El email es requerido', 400);
                return;
            }

            $this->service->solicitarRecuperacion($datos['email']);

            Response::exito('Se ha enviado un enlace de recuperación si el email existe', null, 202);

        } catch (PasswordResetException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Exception $e) {
            Response::error('Error al procesar la solicitud', 500);
        }
    }

    public function validar(): void
    {
        try {
            $token = $_GET['token'] ?? null;

            if (!$token) {
                Response::error('Token requerido', 400);
                return;
            }

            $tokenInfo = $this->service->validarToken($token);

            Response::exito('Token válido', $tokenInfo->toArray());

        } catch (PasswordResetException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Exception $e) {
            Response::error('Error al validar el token', 500);
        }
    }

    public function restablecer(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['token']) || empty($datos['password']) || empty($datos['confirmacion'])) {
                Response::error('Token, password y confirmación son requeridos', 400);
                return;
            }

            $this->service->restablecerPassword(
                $datos['token'],
                $datos['password'],
                $datos['confirmacion']
            );

            Response::exito('Contraseña restablecida correctamente');

        } catch (PasswordResetException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Exception $e) {
            Response::error('Error al restablecer la contraseña', 500);
        }
    }
}
