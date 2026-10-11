<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Services\ModeracionService;

class ModeracionController
{
    private ModeracionService $service;

    public function __construct()
    {
        $this->service = new ModeracionService();
    }

    public function bloquear(int $usuarioObjetivoId): void
    {
        $this->ejecutar(function ($usuario) use ($usuarioObjetivoId) {
            $resultado = $this->service->bloquearUsuario((int)$usuario->usu_id, $usuarioObjetivoId);
            Response::exito('Usuario bloqueado', $resultado);
        });
    }

    public function desbloquear(int $usuarioObjetivoId): void
    {
        $this->ejecutar(function ($usuario) use ($usuarioObjetivoId) {
            $resultado = $this->service->desbloquearUsuario((int)$usuario->usu_id, $usuarioObjetivoId);
            Response::exito('Usuario desbloqueado', $resultado);
        });
    }

    public function listarBloqueados(): void
    {
        $this->ejecutar(function ($usuario) {
            $bloqueados = $this->service->listarBloqueados((int)$usuario->usu_id);
            Response::exito('Usuarios bloqueados', [
                'total'      => count($bloqueados),
                'bloqueados' => $bloqueados,
            ]);
        });
    }

    public function reportar(): void
    {
        $this->ejecutar(function ($usuario) {
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];
            $resultado = $this->service->reportarUsuario((int)$usuario->usu_id, $datos);
            Response::exito('Reporte enviado. Nuestro equipo lo revisará en un máximo de 24 horas.', $resultado, 201);
        });
    }

    private function ejecutar(callable $accion): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $accion($usuario);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            Response::error(Response::mensajeSeguro($e), Response::codigoSeguro($e));
        }
    }
}
