<?php

namespace App\Services;

use App\Exceptions\DepartamentoNoEncontradoException;
use App\Exceptions\PaisNoEncontradoException;
use App\Repositories\CiudadRepository;
use App\Repositories\DepartamentoRepository;
use App\Repositories\PaisRepository;

class UbicacionService
{
    private PaisRepository $paisRepository;
    private DepartamentoRepository $departamentoRepository;
    private CiudadRepository $ciudadRepository;

    public function __construct()
    {
        $this->paisRepository = new PaisRepository();
        $this->departamentoRepository = new DepartamentoRepository();
        $this->ciudadRepository = new CiudadRepository();
    }

    public function listarPaises(): array
    {
        return array_map(
            static fn($pais) => $pais->toArray(),
            $this->paisRepository->listarTodos()
        );
    }

    public function listarDepartamentosPorPais(int $paisId): array
    {
        if (!$this->paisRepository->existe($paisId)) {
            throw new PaisNoEncontradoException($paisId);
        }

        return array_map(
            static fn($departamento) => $departamento->toArray(),
            $this->departamentoRepository->listarPorPais($paisId)
        );
    }

    public function listarCiudadesPorDepartamento(int $departamentoId): array
    {
        if (!$this->departamentoRepository->existe($departamentoId)) {
            throw new DepartamentoNoEncontradoException($departamentoId);
        }

        return array_map(
            static fn($ciudad) => $ciudad->toArray(),
            $this->ciudadRepository->listarPorDepartamento($departamentoId)
        );
    }
}
