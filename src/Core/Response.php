<?php

namespace App\Core;

class Response
{
    private const MENSAJE_ERROR_INTERNO = 'Ocurrió un error inesperado. Intenta nuevamente más tarde.';

    public static function json(array $datos, int $codigoEstado = 200): void
    {
        self::establecerHeaders($codigoEstado);
        $cuerpo = json_encode($datos);

        if (!TareasPosteriores::hayPendientes()) {
            echo $cuerpo;
            exit;
        }

        // Hay trabajo pendiente: se envía la respuesta completa, se cierra la
        // conexión y luego se hace el trabajo sin que la app espere.
        ignore_user_abort(true);
        set_time_limit(120);
        header('Content-Length: ' . strlen($cuerpo));
        header('Connection: close');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        echo $cuerpo;
        flush();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        TareasPosteriores::ejecutar();
        exit;
    }

    public static function exito(string $mensaje, $datos = null, int $codigoEstado = 200): void
    {
        self::json([
            'exito' => true,
            'mensaje' => $mensaje,
            'datos' => $datos
        ], $codigoEstado);
    }

    public static function error(string $mensaje, $codigoEstado = 400, $errores = null): void
    {
        $codigoEstado = self::codigoHttpValido($codigoEstado);

        // En producción nunca se exponen detalles internos (SQL, rutas, trazas) en errores 5xx
        if ($codigoEstado >= 500 && !self::modoDebug()) {
            error_log('[API 5xx] ' . $mensaje);
            $mensaje = self::MENSAJE_ERROR_INTERNO;
            $errores = null;
        }

        self::json([
            'exito' => false,
            'mensaje' => $mensaje,
            'errores' => $errores
        ], $codigoEstado);
    }

    /**
     * Devuelve un mensaje apto para el cliente a partir de una excepción.
     * Los errores de base de datos se registran en el log y se reemplazan por un mensaje genérico.
     */
    public static function mensajeSeguro(\Throwable $e): string
    {
        if (self::esErrorInterno($e)) {
            error_log('[API] ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            return self::modoDebug() ? $e->getMessage() : self::MENSAJE_ERROR_INTERNO;
        }

        return $e->getMessage();
    }

    /**
     * Código HTTP adecuado para una excepción (los errores de BD siempre son 500).
     */
    public static function codigoSeguro(\Throwable $e, int $porDefecto = 400): int
    {
        if (self::esErrorInterno($e)) {
            return 500;
        }

        $codigo = $e->getCode();
        return (is_int($codigo) && $codigo >= 400 && $codigo < 600) ? $codigo : $porDefecto;
    }

    private static function esErrorInterno(\Throwable $e): bool
    {
        return $e instanceof \PDOException
            || $e instanceof \Error
            || str_contains($e->getMessage(), 'SQLSTATE');
    }

    private static function codigoHttpValido($codigo): int
    {
        $codigo = is_numeric($codigo) ? (int)$codigo : 500;
        return ($codigo >= 100 && $codigo < 600) ? $codigo : 500;
    }

    private static function modoDebug(): bool
    {
        return filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)
            && ($_ENV['APP_ENV'] ?? 'production') !== 'production';
    }

    private static function establecerHeaders(int $codigoEstado): void
    {
        http_response_code($codigoEstado);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: ' . ($_ENV['CORS_ORIGIN'] ?? '*'));
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('X-Content-Type-Options: nosniff');
    }
}
