<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\CuentaNoVerificadaException;
use App\Services\AutenticacionService;
use App\Services\VerificacionOtpService;

class AutenticacionController
{
    private AutenticacionService $autenticacionService;
    private VerificacionOtpService $verificacionOtpService;

    public function __construct()
    {
        $this->autenticacionService = new AutenticacionService();
        $this->verificacionOtpService = new VerificacionOtpService();
    }

    public function login(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['email']) || empty($datos['password']) || empty($datos['device_uuid'])) {
                Response::error('Email, contraseña y device_uuid son requeridos', 400);
                return;
            }

            $dispositivoInfo = [
                'device_uuid' => $datos['device_uuid'],
                'device_sistema' => $datos['device_sistema'] ?? null,
                'device_modelo' => $datos['device_modelo'] ?? null
            ];

            $resultado = $this->autenticacionService->login(
                $datos['email'],
                $datos['password'],
                $dispositivoInfo
            );

            Response::exito('Login exitoso', $resultado);

        } catch (CuentaNoVerificadaException $e) {
            Response::error($e->getMessage(), 403, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 401);
        }
    }

    public function registrar(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['email']) || empty($datos['password']) || empty($datos['device_uuid'])) {
                Response::error('Email, contraseña y device_uuid son requeridos', 400);
                return;
            }

            $dispositivoInfo = [
                'device_uuid' => $datos['device_uuid'],
                'device_sistema' => $datos['device_sistema'] ?? null,
                'device_modelo' => $datos['device_modelo'] ?? null
            ];

            $resultado = $this->autenticacionService->registrar(
                $datos['email'],
                $datos['password'],
                $dispositivoInfo
            );

            Response::exito('Usuario registrado exitosamente', $resultado, 201);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function verificarSesion(): void
    {
        try {            
            $usuarioAutenticado = \App\Middleware\AutenticacionMiddleware::validar();
            $token = $this->obtenerTokenDesdeHeader();

            $resultado = $this->autenticacionService->verificarSesion($usuarioAutenticado->usu_id, $token);

            Response::exito('Sesión válida', $resultado);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 401);
        }
    }

    public function logout(): void
    {
        try {
            $token = $this->obtenerTokenDesdeHeader();

            // Invalidar token
            $this->autenticacionService->logout($token);

            Response::exito('Logout exitoso', null);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function renovarSesion(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['refresh_token'])) {
                Response::error('Refresh token es requerido', 400);
                return;
            }

            $resultado = $this->autenticacionService->renovarSesion($datos['refresh_token']);

            Response::exito('Sesión renovada', $resultado);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 401);
        }
    }

    public function loginConGoogle(): void
    {
        $this->loginSocial(
            ['id_token', 'email', 'device_uuid'],
            'Token de Google, email y device_uuid son requeridos',
            'loginConGoogle',
            'Login con Google exitoso'
        );
    }

    public function loginConFacebook(): void
    {
        $this->loginSocial(
            ['access_token', 'email', 'device_uuid'],
            'Token de Facebook, email y device_uuid son requeridos',
            'loginConFacebook',
            'Login con Facebook exitoso'
        );
    }

    private function loginSocial(array $camposRequeridos, string $mensajeError, string $metodoService, string $mensajeExito): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    Response::error($mensajeError, 400);
                    return;
                }
            }
            
            $dispositivoInfo = [
                'device_uuid' => $datos['device_uuid'],
                'device_sistema' => $datos['device_sistema'] ?? null,
                'device_modelo' => $datos['device_modelo'] ?? null
            ];

            if ($metodoService === 'loginConGoogle') {
                $parametros = [$datos['id_token'], $datos['email'], $dispositivoInfo];
            } else {
                $parametros = [$datos['access_token'], $datos['email'], $dispositivoInfo];
            }

            $resultado = $this->autenticacionService->$metodoService(...$parametros);

            Response::exito($mensajeExito, $resultado);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    private function obtenerTokenDesdeHeader(): string
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];

        $headerAuthorization = null;
        foreach ($headers as $nombre => $valor) {
            if (strtolower($nombre) === 'authorization') {
                $headerAuthorization = $valor;
                break;
            }
        }

        if (!$headerAuthorization && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $headerAuthorization = $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (!$headerAuthorization && !empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headerAuthorization = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if (!$headerAuthorization) {
            Response::error('Token no proporcionado', 400);
        }

        $token = trim(preg_replace('/^Bearer\s+/i', '', $headerAuthorization));

        if ($token === '') {
            Response::error('Token no proporcionado', 400);
        }

        return $token;
    }

    public function verificarOtp(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['email']) || empty($datos['codigo'])) {
                Response::error('Email y código son requeridos', 400);
                return;
            }

            $resultado = $this->verificacionOtpService->verificarCodigo(
                $datos['email'],
                $datos['codigo'],
                'REGISTRO'
            );

            Response::exito('Código verificado exitosamente', $resultado);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function reenviarOtp(): void
    {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (empty($datos['email'])) {
                Response::error('Email es requerido', 400);
                return;
            }

            $resultado = $this->verificacionOtpService->reenviarCodigo(
                $datos['email'],
                'REGISTRO'
            );

            Response::exito('Código reenviado exitosamente', $resultado);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }
}
