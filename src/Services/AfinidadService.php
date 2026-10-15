<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Models\Perfil;
use App\Repositories\PerfilHabilidadRepository;
use App\Repositories\PerfilRepository;

/**
 * Calcula la afinidad (0-100) entre un usuario y un proyecto y explica los motivos.
 *
 *  Perfil profesional requerido ...... 35
 *  Habilidades en común .............. 20
 *  Objetivo del usuario ↔ lo que busca el proyecto ... 20
 *  Sector de interés ................. 15
 *  Ubicación / modalidad remota ...... 10
 */
class AfinidadService
{
    private const PESO_PERFIL = 35;
    private const PESO_HABILIDADES = 20;
    private const PESO_OBJETIVO = 20;
    private const PESO_SECTOR = 15;
    private const PESO_UBICACION = 10;

    private PerfilRepository $perfilRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;

    public function __construct()
    {
        $this->perfilRepo = new PerfilRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
    }

    /**
     * Datos del usuario necesarios para calcular afinidad (se calcula una vez por petición).
     */
    public function contextoUsuario(int $usuarioId): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);

        $habilidades = [];
        if ($perfil && $perfil->ppf_id && $perfil->per_id) {
            $registros = $this->perfilHabilidadRepo->listarPorPerfilProfesional((int)$perfil->ppf_id, (int)$perfil->per_id);
            foreach ($registros as $item) {
                if (isset($item['habilidad']['hab_id'])) {
                    $habilidades[] = (int)$item['habilidad']['hab_id'];
                }
            }
        }

        return [
            'perfil'      => $perfil,
            'ppf_id'      => $perfil && $perfil->ppf_id ? (int)$perfil->ppf_id : null,
            'ciu_id'      => $perfil && $perfil->ciu_id ? (int)$perfil->ciu_id : null,
            'remoto'      => $perfil && $perfil->per_remoto !== null ? (int)$perfil->per_remoto : null,
            'objetivo'    => $perfil ? CatalogoMatch::objetivoVigente($perfil->per_objetivo) : null,
            'sectores'    => $perfil instanceof Perfil ? $perfil->sectoresComoLista() : [],
            'habilidades' => array_values(array_unique($habilidades)),
        ];
    }

    /**
     * @param array $usuario  Resultado de contextoUsuario()
     * @param array $proyecto Claves: ppf_ids, hab_ids, remoto, ciu_id, sector, busca (lista)
     */
    public function calcular(array $usuario, array $proyecto): array
    {
        $motivos = [];
        $ppfIds = array_map('intval', $proyecto['ppf_ids'] ?? []);
        $habIds = array_map('intval', $proyecto['hab_ids'] ?? []);
        $busca = $proyecto['busca'] ?? [];
        $sector = $proyecto['sector'] ?? null;

        // 1. Perfil profesional
        $puntajePerfil = 0;
        if ($usuario['ppf_id'] && in_array($usuario['ppf_id'], $ppfIds, true)) {
            $puntajePerfil = self::PESO_PERFIL;
            $motivos[] = 'Buscan tu perfil profesional';
        }

        // 2. Habilidades
        $puntajeHabilidades = 0;
        if (!empty($habIds)) {
            $comunes = count(array_intersect($usuario['habilidades'], $habIds));
            $puntajeHabilidades = (int)round(($comunes / count($habIds)) * self::PESO_HABILIDADES);
            if ($comunes > 0) {
                $motivos[] = $comunes === 1 ? 'Tienes 1 habilidad que necesitan' : "Tienes {$comunes} habilidades que necesitan";
            }
        }

        // 3. Objetivo ↔ lo que busca el proyecto
        $puntajeObjetivo = 0;
        if ($usuario['objetivo'] && !empty($busca)) {
            $interes = CatalogoMatch::OBJETIVO_A_BUSCA[$usuario['objetivo']] ?? [];
            if (array_intersect($interes, $busca)) {
                $puntajeObjetivo = self::PESO_OBJETIVO;
                $motivos[] = CatalogoMatch::MOTIVO_OBJETIVO[$usuario['objetivo']] ?? 'Buscan lo que tú ofreces';
            }
        }

        // 4. Sector
        $puntajeSector = 0;
        if ($sector && in_array($sector, $usuario['sectores'], true)) {
            $puntajeSector = self::PESO_SECTOR;
            $motivos[] = 'Es de un sector que te interesa: ' . (CatalogoMatch::SECTORES[$sector] ?? $sector);
        }

        // 5. Ubicación / modalidad
        $puntajeUbicacion = 0;
        $proyectoRemoto = !empty($proyecto['remoto']);
        if ($proyectoRemoto && $usuario['remoto'] !== 0) {
            $puntajeUbicacion = self::PESO_UBICACION;
            $motivos[] = 'Se puede trabajar de forma remota';
        } elseif ($usuario['ciu_id'] && !empty($proyecto['ciu_id']) && (int)$proyecto['ciu_id'] === $usuario['ciu_id']) {
            $puntajeUbicacion = self::PESO_UBICACION;
            $motivos[] = 'Está en tu ciudad';
        }

        return [
            'porcentaje' => $puntajePerfil + $puntajeHabilidades + $puntajeObjetivo + $puntajeSector + $puntajeUbicacion,
            'detalle'    => [
                'perfil'      => $puntajePerfil,
                'habilidades' => $puntajeHabilidades,
                'objetivo'    => $puntajeObjetivo,
                'sector'      => $puntajeSector,
                // Se mantiene la clave "modalidad" por compatibilidad con versiones anteriores de la app
                'modalidad'   => $puntajeUbicacion,
            ],
            'motivos'    => $motivos,
        ];
    }
}
