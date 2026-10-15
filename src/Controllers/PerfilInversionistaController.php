<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Services\PerfilInversionistaService;

class PerfilInversionistaController
{
    private PerfilInversionistaService $service;

    public function __construct()
    {
        $this->service = new PerfilInversionistaService();
    }

    public function obtener(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $inversionista = $this->service->obtener((int)$usuarioAutenticado->usu_id);

            Response::exito('Perfil de inversionista obtenido correctamente', $inversionista);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    public function guardar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            $inversionista = $this->service->guardar((int)$usuarioAutenticado->usu_id, $datos);

            Response::exito('Perfil de inversionista guardado correctamente', $inversionista);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }
}
