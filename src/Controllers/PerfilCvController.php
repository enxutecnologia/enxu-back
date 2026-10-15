<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Services\PerfilCvService;

class PerfilCvController
{
    private PerfilCvService $service;

    public function __construct()
    {
        $this->service = new PerfilCvService();
    }

    public function obtenerMio(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            Response::exito('CV obtenido correctamente', $this->service->obtenerMio((int)$usuario->usu_id));
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    public function obtenerDe(int $usuarioId): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            Response::exito('CV obtenido correctamente', $this->service->obtenerDe((int)$usuario->usu_id, $usuarioId));
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    public function crear(string $seccion): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $this->validarSeccion($seccion);
            $registro = $this->service->crear((int)$usuario->usu_id, $seccion, $this->payload());

            Response::exito('Guardado correctamente', $registro, 201);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    public function actualizar(string $seccion, int $id): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $this->validarSeccion($seccion);
            $registro = $this->service->actualizar((int)$usuario->usu_id, $seccion, $id, $this->payload());

            Response::exito('Actualizado correctamente', $registro);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    public function eliminar(string $seccion, int $id): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $this->validarSeccion($seccion);
            $this->service->eliminar((int)$usuario->usu_id, $seccion, $id);

            Response::exito('Eliminado correctamente');
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }

    private function validarSeccion(string $seccion): void
    {
        if (!in_array($seccion, PerfilCvService::SECCIONES, true)) {
            throw new \RuntimeException('Sección del CV no encontrada', 404);
        }
    }

    private function payload(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        return is_array($datos) ? $datos : [];
    }
}
