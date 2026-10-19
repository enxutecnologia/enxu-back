<?php

namespace App\Services;

use App\Exceptions\{
    DatosInvalidosException,
    ProyectoException
};
use App\Core\CatalogoMatch;
use App\Models\Proyecto;
use App\Repositories\{
    PerfilHabilidadRepository,
    PerfilRepository,
    ProyectoPerfilRepository,
    ProyectoRepository
};

class ProyectoMatchService
{
    private ProyectoRepository $proyectoRepo;
    private ProyectoPerfilRepository $proyectoPerfilRepo;
    private PerfilRepository $perfilRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;
    private ProyectoValidacionService $validacionService;
    private AfinidadService $afinidadService;

    public function __construct()
    {
        $this->proyectoRepo = new ProyectoRepository();
        $this->proyectoPerfilRepo = new ProyectoPerfilRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
        $this->validacionService = new ProyectoValidacionService();
        $this->afinidadService = new AfinidadService();
    }

    public function listarProyectosCompatibles(array $filtros, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil) {
            throw new DatosInvalidosException('perfil', '', 'Debes completar tu perfil antes de buscar proyectos');
        }

        // Sin ciudad registrada solo se muestran proyectos remotos

        $limite = isset($filtros['limite']) ? (int)$filtros['limite'] : 20;
        $limite = max(1, min(100, $limite));
        $offset = isset($filtros['offset']) ? (int)$filtros['offset'] : 0;
        if ($offset === 0 && isset($filtros['pagina'])) {
            $pagina = max(1, (int)$filtros['pagina']);
            $offset = ($pagina - 1) * $limite;
        }
        $offset = max(0, $offset);

        $perfilProfesionalId = $perfil->ppf_id ? (int)$perfil->ppf_id : null;
        $habilidadesUsuario = $this->obtenerHabilidadesDesdePerfil($perfilProfesionalId, (int)$perfil->per_id);

        $registros = $this->proyectoRepo->buscarCompatiblesDisponibles(
            $usuarioId,
            $perfilProfesionalId,
            $habilidadesUsuario,
            $perfil->ciu_id ? (int)$perfil->ciu_id : null,
            $limite,
            $offset
        );

        $contexto = $this->afinidadService->contextoUsuario($usuarioId);
        $proyectos = array_map(function (array $registro) use ($contexto) {
            return $this->mapearProyectoCompatible($registro, $contexto);
        }, $registros);

        usort($proyectos, fn(array $a, array $b) => $b['afinidad']['porcentaje'] <=> $a['afinidad']['porcentaje']);

        return [
            'proyectos' => $proyectos,
            'limite' => $limite,
            'offset' => $offset,
            'cantidad' => count($proyectos)
        ];
    }

    private function obtenerHabilidadesDesdePerfil(?int $perfilProfesionalId, int $perId = 0): array
    {
        if (!$perfilProfesionalId || !$perId) {
            return [];
        }

        $habilidades = $this->perfilHabilidadRepo->listarPorPerfilProfesional($perfilProfesionalId, $perId);

        $ids = [];
        foreach ($habilidades as $item) {
            if (isset($item['habilidad']['hab_id'])) {
                $ids[] = (int)$item['habilidad']['hab_id'];
            }
        }

        return array_values(array_unique($ids));
    }

    private function mapearProyectoCompatible(array $registro, array $contexto): array
    {
        $proyecto = new Proyecto($registro);
        $perfiles = $this->descomponerListaIds($registro['perfiles_requeridos'] ?? '');
        $habilidades = $this->descomponerListaIds($registro['habilidades_requeridas'] ?? '');
        $coincidePerfil = ((int)($registro['coincide_perfil'] ?? 0)) === 1;
        $coincidenciasHabilidad = (int)($registro['coincidencias_habilidad'] ?? 0);
        $perfilProfesionalId = $contexto['ppf_id'];
        $afinidad = $this->afinidadService->calcular($contexto, [
            'ppf_ids' => $perfiles,
            'hab_ids' => $habilidades,
            'remoto'  => (int)($registro['pro_remoto'] ?? 0),
            'ciu_id'  => $registro['pro_ciudad_id'] ?? null,
            'sector'  => $registro['pro_sector'] ?? null,
            'busca'   => CatalogoMatch::csvALista($registro['pro_busca'] ?? null),
        ]);

        return [
            'proyecto' => $proyecto->toArray(),
            'cupos_disponibles' => (int)($registro['cupos_disponibles'] ?? 0),
            'perfiles_requeridos' => $perfiles,
            'habilidades_requeridas' => $habilidades,
            'afinidad' => array_merge($afinidad, [
                'coincide_perfil' => $coincidePerfil,
                'coincidencias_habilidad' => $coincidenciasHabilidad,
                'perfil_usuario' => $perfilProfesionalId,
            ])
        ];
    }

    private function descomponerListaIds(?string $cadena): array
    {
        if (!$cadena) {
            return [];
        }

        $items = array_filter(array_map('trim', explode(',', $cadena)), fn($valor) => $valor !== '');

        return array_map('intval', $items);
    }

    public function obtenerHabilidadesCompatibles(int $proyectoId, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->proyectoRepo->buscarPublicoPorId($proyectoId);
        if (!$proyecto) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->ppf_id) {
            return [
                'proyecto_id'          => $proyectoId,
                'puede_postular'       => false,
                'razon'                => 'sin_perfil',
                'perfil'               => null,
                'habilidades_compatibles' => [],
            ];
        }

        $habilidades = $this->proyectoPerfilRepo->obtenerHabilidadesCompatibles($proyectoId, (int)$perfil->ppf_id, (int)$perfil->per_id);

        if (empty($habilidades)) {
            return [
                'proyecto_id'          => $proyectoId,
                'puede_postular'       => false,
                'razon'                => 'perfil_no_coincide',
                'perfil'               => ['ppf_id' => $perfil->ppf_id],
                'habilidades_compatibles' => [],
            ];
        }

        return [
            'proyecto_id'          => $proyectoId,
            'puede_postular'       => true,
            'razon'                => 'elegible',
            'perfil'               => ['ppf_id' => (int)$perfil->ppf_id],
            'habilidades_compatibles' => array_map(fn($h) => [
                'hab_id'     => (int)$h['hab_id'],
                'hab_nombre' => $h['hab_nombre'],
            ], $habilidades),
        ];
    }
}
