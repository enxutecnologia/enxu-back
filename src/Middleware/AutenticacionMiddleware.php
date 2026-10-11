<?php

namespace App\Middleware;

use App\Core\Response;
use App\Utils\JWT;
use App\Repositories\TokenSesionRepository;

class AutenticacionMiddleware
{
    public static function validar(): ?object
    {
        $token = self::obtenerToken();

        // Validar el token JWT
        $datosUsuario = JWT::validar($token);

        if (!$datosUsuario) {
            Response::error('Token inválido o expirado', 401);
        }

        // Validar que el token exista en BD y esté activo
        $tokenRepo = new TokenSesionRepository();
        $tokenSesion = $tokenRepo->buscarPorToken($token);

        if (!$tokenSesion) {
            Response::error('Sesión inválida o cerrada', 401);
        }

        return $datosUsuario;
    }

    private static function obtenerToken(): string
    {
        $authHeader = self::obtenerHeaderAuthorization();

        if (!$authHeader) {
            Response::error('Token no proporcionado', 401);
        }

        $token = trim(preg_replace('/^Bearer\s+/i', '', $authHeader));

        if ($token === '') {
            Response::error('Token no proporcionado', 401);
        }

        return $token;
    }

    private static function obtenerHeaderAuthorization(): ?string
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];

        foreach ($headers as $nombre => $valor) {
            if (strtolower($nombre) === 'authorization') {
                return $valor;
            }
        }

        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        return null;
    }
}
