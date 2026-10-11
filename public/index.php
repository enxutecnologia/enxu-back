<?php

// 🚀 PUNTO DE ENTRADA - API ENXU

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Response;
use App\Core\Router;
use Dotenv\Dotenv;

// Cargar variables de entorno
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Nunca mostrar errores de PHP al cliente; se registran en el log del servidor
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Cualquier excepción no capturada responde con un error genérico (sin detalles internos)
set_exception_handler(function (\Throwable $e) {
    error_log('[API] No capturada: ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    Response::error($e->getMessage(), 500);
});

// Manejar CORS y preflight (OPTIONS)
header('Access-Control-Allow-Origin: ' . ($_ENV['CORS_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Si es una petición OPTIONS (preflight), responder inmediatamente
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Crear router
$router = new Router();

// Registrar rutas
require_once __DIR__ . '/../src/Core/routes.php';
registrarRutas($router);

// Ejecutar router
$router->despachar();
