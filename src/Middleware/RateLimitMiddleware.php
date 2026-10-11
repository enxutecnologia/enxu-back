<?php

namespace App\Middleware;

use App\Core\Response;
use App\Repositories\RateLimitRepository;

class RateLimitMiddleware
{
    private static ?RateLimitRepository $repositorio = null;

    public static function verificar(
        string $endpoint,
        int $limite,
        int $ventanaSegundos,
        ?string $identificador = null
    ): void {
        if ($limite <= 0 || $ventanaSegundos <= 0) {
            return;
        }

        $claveCliente = $identificador ?? self::obtenerIdentificadorCliente();
        if (!$claveCliente) {
            $claveCliente = 'desconocido';
        }

        $ventanaInicioTimestamp = intdiv(time(), $ventanaSegundos) * $ventanaSegundos;
        $ventanaInicio = date('Y-m-d H:i:s', $ventanaInicioTimestamp);

        $conteo = self::repositorio()->incrementarConteo(
            $claveCliente,
            $endpoint,
            $ventanaInicio,
            $ventanaSegundos
        );

        if ($conteo > $limite) {
            Response::error('Demasiadas solicitudes. Intenta nuevamente más tarde.', 429);
        }
    }

    private static function obtenerIdentificadorCliente(): ?string
    {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? null);
        if ($ip) {
            $ip = trim(explode(',', $ip)[0]);
        }

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

        if (!$ip && !$userAgent) {
            return null;
        }

        return hash('sha256', ($ip ?? 'unknown') . '|' . $userAgent);
    }

    private static function repositorio(): RateLimitRepository
    {
        if (self::$repositorio === null) {
            self::$repositorio = new RateLimitRepository();
        }

        return self::$repositorio;
    }
}
