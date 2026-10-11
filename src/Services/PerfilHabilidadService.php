<?php

namespace App\Services;

use App\Exceptions\HabilidadInvalidaException;
use App\Exceptions\PerfilHabilidadException;
use App\Exceptions\PerfilNoConfiguradoException;
use App\Models\Habilidad;
use App\Repositories\HabilidadRepository;
use App\Repositories\PerfilHabilidadRepository;
use App\Repositories\PerfilRepository;

class PerfilHabilidadService
{
    private PerfilRepository $perfilRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;
    private HabilidadRepository $habilidadRepo;

    public function __construct()
    {
        $this->perfilRepo = new PerfilRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
        $this->habilidadRepo = new HabilidadRepository();
    }

    public function obtenerHabilidades(int $usuarioId): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);

        if (!$perfil || !$perfil->ppf_id) {
            throw new PerfilNoConfiguradoException();
        }

        $habilidades = $this->perfilHabilidadRepo->listarPorPerfilProfesional($perfil->ppf_id, $perfil->per_id);

        return array_map(function ($item) {
            return $item['habilidad'];
        }, $habilidades);
    }

    public function actualizarHabilidades(int $usuarioId, array $payload): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);

        if (!$perfil || !$perfil->ppf_id) {
            throw new PerfilNoConfiguradoException();
        }

        $habilidadesIds = $payload['habilidades_ids'] ?? [];
        $habilidadesNuevas = $payload['habilidades_nuevas'] ?? [];

        if (!is_array($habilidadesIds) || !is_array($habilidadesNuevas)) {
            throw new HabilidadInvalidaException('Formato inválido');
        }

        $habilidadesIds = array_unique(array_map('intval', $habilidadesIds));
        $habilidadesNuevas = array_filter(array_map('trim', $habilidadesNuevas));

        $habilidades = $this->habilidadRepo->buscarPorIds($habilidadesIds);
        $idsEncontrados = array_map(fn($hab) => $hab->hab_id, $habilidades);

        if (count($idsEncontrados) !== count($habilidadesIds)) {
            throw new HabilidadInvalidaException('Algunas habilidades no existen');
        }

        // Mapear habilidades existentes por nombre para evitar duplicados
        $nombresNuevos = array_map('strtolower', $habilidadesNuevas);
        $existentesPorNombre = $this->habilidadRepo->mapearPorNombres($nombresNuevos);

        foreach ($habilidadesNuevas as $nombreOriginal) {
            $nombreNormalizado = strtolower($nombreOriginal);
            if (isset($existentesPorNombre[$nombreNormalizado])) {
                $habilidades[] = $existentesPorNombre[$nombreNormalizado];
                continue;
            }

            $habilidad = new Habilidad([
                'hab_nombre' => $nombreOriginal,
                'hab_categoria' => null,
                'creado_por' => $usuarioId
            ]);

            $nuevoId = $this->habilidadRepo->crear($habilidad);
            $habilidad->hab_id = $nuevoId;
            $habilidades[] = $habilidad;
        }

        $idsFinales = array_unique(array_map(fn($hab) => $hab->hab_id, $habilidades));

        $this->perfilHabilidadRepo->sincronizar($perfil->ppf_id, $perfil->per_id, $idsFinales, $usuarioId);

        $habilidadesActualizadas = $this->perfilHabilidadRepo->listarPorPerfilProfesional($perfil->ppf_id, $perfil->per_id);

        return array_map(function ($item) {
            return $item['habilidad'];
        }, $habilidadesActualizadas);
    }
}
