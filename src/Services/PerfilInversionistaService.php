<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Models\PerfilInversionista;
use App\Repositories\PerfilInversionistaRepository;
use App\Repositories\PerfilRepository;

class PerfilInversionistaService
{
    private PerfilRepository $perfilRepo;
    private PerfilInversionistaRepository $inversionistaRepo;

    public function __construct()
    {
        $this->perfilRepo = new PerfilRepository();
        $this->inversionistaRepo = new PerfilInversionistaRepository();
    }

    /**
     * Perfil de inversionista propio (vacío si aún no lo registró).
     * quiere_invertir: el objetivo del perfil es "Quiero invertir en proyectos"
     * (la app sugiere completar el segmento).
     */
    public function obtener(int $usuarioId): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->per_id) {
            return PerfilInversionista::vacio() + ['quiere_invertir' => false];
        }

        $inversionista = $this->inversionistaRepo->obtenerPorPerfil((int)$perfil->per_id);
        $datos = $inversionista ? $inversionista->toArray() : PerfilInversionista::vacio();
        $datos['quiere_invertir'] = $perfil->per_objetivo === 'invertir';

        return $datos;
    }

    /**
     * Crea o actualiza el perfil de inversionista del usuario.
     * Si está activo, el rango y el tipo son obligatorios.
     */
    public function guardar(int $usuarioId, array $datos): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->per_id) {
            throw new \RuntimeException('Debes crear tu perfil antes de registrarte como inversionista', 400);
        }

        $activo = filter_var($datos['activo'] ?? false, FILTER_VALIDATE_BOOLEAN);

        try {
            $rango = CatalogoMatch::valor($datos['rango'] ?? null, CatalogoMatch::RANGOS_INVERSION, 'rango');
            $tipo = CatalogoMatch::valor($datos['tipo'] ?? null, CatalogoMatch::TIPOS_INVERSION, 'tipo');
            $etapas = CatalogoMatch::lista($datos['etapas'] ?? null, CatalogoMatch::ETAPAS, 'etapas', count(CatalogoMatch::ETAPAS));
            $nota = CatalogoMatch::textoOpcional($datos['nota'] ?? null, 'La nota', 300);
        } catch (\InvalidArgumentException $e) {
            throw new \RuntimeException($e->getMessage(), 400);
        }

        if ($activo && (!$rango || !$tipo)) {
            throw new \RuntimeException('Elige tu rango y el tipo de inversión que prefieres', 400);
        }

        $inversionista = new PerfilInversionista();
        $inversionista->per_id = (int)$perfil->per_id;
        $inversionista->pin_activo = $activo;
        $inversionista->pin_rango = $rango;
        $inversionista->pin_tipo = $tipo;
        $inversionista->pin_etapas = $etapas;
        $inversionista->pin_nota = $nota;

        $this->inversionistaRepo->guardar($inversionista, $usuarioId);

        return $inversionista->toArray();
    }
}
