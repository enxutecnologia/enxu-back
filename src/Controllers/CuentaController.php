<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Services\CuentaService;

class CuentaController
{
    private CuentaService $service;

    public function __construct()
    {
        $this->service = new CuentaService();
    }

    public function eliminar(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            $resultado = $this->service->eliminarCuenta((int)$usuario->usu_id, $datos);

            Response::exito('Tu cuenta y todos tus datos fueron eliminados', $resultado);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }
}
