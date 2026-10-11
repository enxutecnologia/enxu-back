<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\PerfilHabilidadException;
use App\Services\PerfilHabilidadService;
use App\Middleware\AutenticacionMiddleware;

class PerfilHabilidadController
{
    private PerfilHabilidadService $service;

    public function __construct()
    {
        $this->service = new PerfilHabilidadService();
    }

    public function listar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $habilidades = $this->service->obtenerHabilidades($usuarioAutenticado->usu_id);

            Response::exito('Habilidades obtenidas correctamente', $habilidades);
        } catch (PerfilHabilidadException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Exception $e) {
            Response::error('Error al obtener las habilidades del perfil', 500);
        }
    }

    public function actualizar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            $habilidades = $this->service->actualizarHabilidades($usuarioAutenticado->usu_id, $datos);

            Response::exito('Habilidades actualizadas correctamente', $habilidades);
        } catch (PerfilHabilidadException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Exception $e) {
            Response::error('Error al actualizar las habilidades del perfil', 500);
        }
    }
}
