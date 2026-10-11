<?php

namespace App\Services;

use App\Exceptions\{
    PerfilProfesionalDatosInvalidosException,
    PerfilProfesionalDuplicadoException,
    PerfilProfesionalException,
    PerfilProfesionalNoEncontradoException
};
use App\Models\PerfilProfesional;
use App\Repositories\PerfilProfesionalRepository;

class PerfilProfesionalService
{
    private PerfilProfesionalRepository $perfilProfesionalRepo;

    public function __construct()
    {
        $this->perfilProfesionalRepo = new PerfilProfesionalRepository();
    }

    public function listar(array $filtros = []): array
    {
        return array_map(fn(PerfilProfesional $perfil) => $perfil->toArray(), $this->perfilProfesionalRepo->listar($filtros));
    }

    public function crear(array $datos, int $usuarioId): array
    {
        $this->validarDatos($datos);
        $this->asegurarNombreDisponible($datos['ppf_nombre']);

        $perfilProfesional = new PerfilProfesional();
        $perfilProfesional->ppf_nombre = trim($datos['ppf_nombre']);
        $perfilProfesional->ppf_descripcion = $datos['ppf_descripcion'] ?? null;
        $perfilProfesional->ppf_estado = isset($datos['ppf_estado']) ? (int) $datos['ppf_estado'] : 1;

        $nuevoId = $this->perfilProfesionalRepo->crear($perfilProfesional, $usuarioId);
        $perfilProfesional->ppf_id = $nuevoId;

        return $perfilProfesional->toArray();
    }

    public function actualizar(int $ppfId, array $datos, int $usuarioId): array
    {
        $perfilActual = $this->perfilProfesionalRepo->obtenerPorId($ppfId);

        if (!$perfilActual) {
            throw new PerfilProfesionalNoEncontradoException($ppfId);
        }

        $this->validarDatos($datos, false);
        if (isset($datos['ppf_nombre']) && strcasecmp($datos['ppf_nombre'], $perfilActual->ppf_nombre) !== 0) {
            $this->asegurarNombreDisponible($datos['ppf_nombre']);
            $perfilActual->ppf_nombre = trim($datos['ppf_nombre']);
        }

        if (array_key_exists('ppf_descripcion', $datos)) {
            $perfilActual->ppf_descripcion = $datos['ppf_descripcion'];
        }

        if (isset($datos['ppf_estado'])) {
            $perfilActual->ppf_estado = (int)$datos['ppf_estado'];
        }

        $this->perfilProfesionalRepo->actualizar($perfilActual, $usuarioId);

        return $perfilActual->toArray();
    }

    public function cambiarEstado(int $ppfId, int $estado, int $usuarioId): array
    {
        $perfil = $this->perfilProfesionalRepo->obtenerPorId($ppfId);

        if (!$perfil) {
            throw new PerfilProfesionalNoEncontradoException($ppfId);
        }

        if (!in_array($estado, [0, 1], true)) {
            throw new PerfilProfesionalDatosInvalidosException('ppf_estado', 'booleano (0 o 1)');
        }

        $perfil->ppf_estado = $estado;
        $this->perfilProfesionalRepo->cambiarEstado($ppfId, $estado, $usuarioId);

        return $perfil->toArray();
    }

    private function validarDatos(array $datos, bool $esCreacion = true): void
    {
        $nombre = $datos['ppf_nombre'] ?? null;
        if ($esCreacion && empty($nombre)) {
            throw new PerfilProfesionalDatosInvalidosException('ppf_nombre', 'obligatorio');
        }

        if ($nombre !== null) {
            $nombre = trim($nombre);
            if ($nombre === '') {
                throw new PerfilProfesionalDatosInvalidosException('ppf_nombre', 'no vacio');
            }
            if (strlen($nombre) > 100) {
                throw new PerfilProfesionalDatosInvalidosException('ppf_nombre', 'max:100');
            }
        }

        if (isset($datos['ppf_descripcion']) && strlen((string)$datos['ppf_descripcion']) > 150) {
            throw new PerfilProfesionalDatosInvalidosException('ppf_descripcion', 'max:150');
        }

        if (isset($datos['ppf_estado']) && !in_array((int)$datos['ppf_estado'], [0, 1], true)) {
            throw new PerfilProfesionalDatosInvalidosException('ppf_estado', 'booleano (0 o 1)');
        }
    }

    private function asegurarNombreDisponible(string $nombre): void
    {
        $existente = $this->perfilProfesionalRepo->buscarPorNombre($nombre);
        if ($existente) {
            throw new PerfilProfesionalDuplicadoException($nombre);
        }
    }
}
