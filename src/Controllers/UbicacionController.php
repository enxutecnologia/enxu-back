<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\UbicacionException;
use App\Services\UbicacionService;

class UbicacionController
{
    private UbicacionService $service;

    public function __construct()
    {
        $this->service = new UbicacionService();
    }

    public function paises(): void
    {
        try {
            $resultados = $this->service->listarPaises();
            Response::exito('Listado de países', $resultados);
        } catch (\Throwable $e) {
            Response::error('Error al listar países', 500);
        }
    }

    public function departamentos(string $paisId): void
    {
        $id = (int)$paisId;
        if ($id <= 0) {
            Response::error('Identificador de país inválido', 400);
        }

        try {
            $resultados = $this->service->listarDepartamentosPorPais($id);
            Response::exito('Listado de departamentos', $resultados);
        } catch (UbicacionException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Throwable $e) {
            Response::error('Error al listar departamentos', 500);
        }
    }

    public function ciudades(string $departamentoId): void
    {
        $id = (int)$departamentoId;
        if ($id <= 0) {
            Response::error('Identificador de departamento inválido', 400);
        }

        try {
            $resultados = $this->service->listarCiudadesPorDepartamento($id);
            Response::exito('Listado de ciudades', $resultados);
        } catch (UbicacionException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode(), $e->toArray());
        } catch (\Throwable $e) {
            Response::error('Error al listar ciudades', 500);
        }
    }
}
