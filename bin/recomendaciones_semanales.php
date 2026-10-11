<?php

/**
 * Notificación semanal de proyectos nuevos compatibles.
 *
 * Programar en el cron del hosting (cPanel > Cron Jobs), por ejemplo los lunes a las 9:00:
 *   0 9 * * 1  /usr/local/bin/php /home/USUARIO/ruta/enxu_back/bin/recomendaciones_semanales.php
 *
 * Solo se puede ejecutar por línea de comandos (no es accesible desde la web,
 * porque la carpeta bin/ está fuera de public/).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo CLI');
}

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\RecomendacionService;
use Dotenv\Dotenv;

Dotenv::createImmutable(__DIR__ . '/..')->load();

$inicio = microtime(true);
$resultado = (new RecomendacionService())->enviarSemanal();

printf(
    "[%s] Recomendaciones: %d usuarios notificados, %d proyectos nuevos (%.1fs)\n",
    date('Y-m-d H:i:s'),
    $resultado['usuarios_notificados'],
    $resultado['proyectos_nuevos'],
    microtime(true) - $inicio
);
