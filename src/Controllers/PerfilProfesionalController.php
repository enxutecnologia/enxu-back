<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\PerfilProfesionalException;
use App\Middleware\AutenticacionMiddleware;
use App\Services\PerfilProfesionalService;

class PerfilProfesionalController
{
    private PerfilProfesionalService $service;

    public function __construct()
    {
        $this->service = new PerfilProfesionalService();
    }

    public function listar(): void
    {
        try {
            AutenticacionMiddleware::validar();

            $filtros = [];

            if (isset($_GET['estado']) && $_GET['estado'] !== '') {
                $filtros['estado'] = (int) $_GET['estado'];
            }

            if (!empty($_GET['buscar'])) {
                $filtros['buscar'] = trim($_GET['buscar']);
            }

            $resultado = $this->service->listar($filtros);

            Response::exito('Perfiles profesionales obtenidos correctamente', $resultado);
        } catch (PerfilProfesionalException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Throwable $e) {
            Response::error('Error al listar los perfiles profesionales', 500);
        }
    }

    public function crear(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            $resultado = $this->service->crear($datos, (int)$usuario->usu_id);

            Response::exito('Perfil profesional creado correctamente', $resultado, 201);
        } catch (PerfilProfesionalException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Throwable $e) {
            Response::error('Error al crear el perfil profesional', 500);
        }
    }

    public function actualizar(string $ppfId): void
    {
        $perfilId = (int)$ppfId;

        if ($perfilId <= 0) {
            Response::error('Identificador de perfil profesional inválido', 400);
        }

        try {
            $usuario = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            $resultado = $this->service->actualizar($perfilId, $datos, (int)$usuario->usu_id);

            Response::exito('Perfil profesional actualizado correctamente', $resultado);
        } catch (PerfilProfesionalException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Throwable $e) {
            Response::error('Error al actualizar el perfil profesional', 500);
        }
    }

}
