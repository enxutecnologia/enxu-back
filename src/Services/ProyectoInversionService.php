<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Exceptions\PostulacionInvalidaException;
use App\Models\ProyectoPostulacion;
use App\Repositories\{
    ModeracionRepository,
    PerfilInversionistaRepository,
    PerfilRepository,
    ProyectoMiembroRepository,
    ProyectoPostulacionRepository,
    ProyectoRepository
};

/**
 * "Ofrecer inversión": un usuario ofrece un monto a un proyecto que busca inversionista.
 * Se guarda como postulación tipo inversionista (sin habilidad); al aceptarse no consume
 * cupos ni cierra el proyecto.
 */
class ProyectoInversionService
{
    public const TIPO_INVERSIONISTA = 'inversionista';

    private const MONTO_MAXIMO = 99999999.99;
    private const MAX_MENSAJE  = 500;

    private ProyectoRepository $proyectoRepo;
    private ProyectoPostulacionRepository $postulacionRepo;
    private ProyectoMiembroRepository $miembroRepo;
    private PerfilRepository $perfilRepo;
    private PerfilInversionistaRepository $inversionistaRepo;
    private ModeracionRepository $moderacionRepo;
    private ProyectoValidacionService $validacionService;

    public function __construct()
    {
        $this->proyectoRepo = new ProyectoRepository();
        $this->postulacionRepo = new ProyectoPostulacionRepository();
        $this->miembroRepo = new ProyectoMiembroRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->inversionistaRepo = new PerfilInversionistaRepository();
        $this->moderacionRepo = new ModeracionRepository();
        $this->validacionService = new ProyectoValidacionService();
    }

    /**
     * Si el usuario puede ofrecer inversión y, si tiene perfil de inversionista activo, su rango.
     * razon: elegible | no_busca_inversion | propio | ya_miembro | ya_postulado
     */
    public function calcularElegibilidad(array $busca, bool $esPropio, bool $yaPostulado, bool $yaMiembro, int $usuarioId): array
    {
        $resultado = ['puede_ofrecer' => false, 'razon' => 'elegible', 'mi_rango' => $this->rangoDeUsuario($usuarioId)];

        if (!in_array('inversion', $busca, true)) {
            $resultado['razon'] = 'no_busca_inversion';
        } elseif ($esPropio) {
            $resultado['razon'] = 'propio';
        } elseif ($yaMiembro) {
            $resultado['razon'] = 'ya_miembro';
        } elseif ($yaPostulado) {
            $resultado['razon'] = 'ya_postulado';
        } else {
            $resultado['puede_ofrecer'] = true;
        }

        return $resultado;
    }

    /**
     * Payload: { proyecto_id, monto, mensaje? }
     */
    public function ofrecer(array $datos, int $usuarioId): array
    {
        $proyectoId = isset($datos['proyecto_id']) ? (int)$datos['proyecto_id'] : 0;
        $monto = $this->validarMonto($datos['monto'] ?? null);
        $mensaje = trim((string)($datos['mensaje'] ?? ''));

        if ($proyectoId <= 0) {
            throw new PostulacionInvalidaException('Debe indicar un proyecto válido', ['proyecto_id' => $proyectoId]);
        }
        if (mb_strlen($mensaje) > self::MAX_MENSAJE) {
            throw new PostulacionInvalidaException('El mensaje no puede superar ' . self::MAX_MENSAJE . ' caracteres');
        }

        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto || (int)$proyecto->pro_estado !== 1
            || $this->moderacionRepo->existeBloqueoEntre($usuarioId, (int)$proyecto->usu_id)) {
            throw new PostulacionInvalidaException('El proyecto no está disponible', ['proyecto_id' => $proyectoId]);
        }

        if ((int)$proyecto->usu_id === $usuarioId) {
            throw new PostulacionInvalidaException('No puedes invertir en tu propio proyecto');
        }

        if (!in_array('inversion', CatalogoMatch::csvALista($proyecto->pro_busca), true)) {
            throw new PostulacionInvalidaException('Este proyecto no está buscando inversionistas');
        }

        if ($this->miembroRepo->existeMiembro($proyectoId, $usuarioId)) {
            throw new PostulacionInvalidaException('Ya eres miembro de este proyecto');
        }

        if ($this->postulacionRepo->obtenerPorProyectoYUsuario($proyectoId, $usuarioId)) {
            throw new PostulacionInvalidaException('Ya tienes una postulación en este proyecto');
        }

        $postulacion = new ProyectoPostulacion();
        $postulacion->pro_id = $proyectoId;
        $postulacion->usu_id = $usuarioId;
        $postulacion->hab_id = null;
        $postulacion->ppo_tipo = self::TIPO_INVERSIONISTA;
        $postulacion->ppo_mensaje = $mensaje !== '' ? $mensaje : null;
        $postulacion->ppo_monto = $monto;
        $postulacion->ppo_estado = ProyectoPostulacion::ESTADO_PENDIENTE;
        $postulacion->creado_por = $usuarioId;

        $postulacionId = $this->postulacionRepo->crear($postulacion);

        try {
            $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
            $nombre = $perfil ? trim(($perfil->per_nombres ?? '') . ' ' . ($perfil->per_ape_paterno ?? '')) : '';
            (new FcmService())->notificarNuevaPostulacion(
                (int)$proyecto->usu_id,
                $nombre ?: 'Un usuario',
                $proyecto->pro_titulo,
                $postulacionId,
                self::TIPO_INVERSIONISTA,
                self::formatearMonto($monto)
            );
        } catch (\Throwable $e) {
            error_log('[FCM] Error notificando oferta de inversión: ' . $e->getMessage());
        }

        return [
            'postulacion_id' => $postulacionId,
            'proyecto_id'    => $proyectoId,
            'usuario_id'     => $usuarioId,
            'tipo'           => self::TIPO_INVERSIONISTA,
            'monto'          => (float)$monto,
        ];
    }

    /** Ej: "S/12,500" o "S/12,500.50" */
    public static function formatearMonto(string $monto): string
    {
        $valor = (float)$monto;
        $decimales = floor($valor) == $valor ? 0 : 2;
        return 'S/' . number_format($valor, $decimales, '.', ',');
    }

    /**
     * Monto en soles mayor que 0, hasta 2 decimales. Se devuelve como texto "1234.50".
     */
    private function validarMonto($monto): string
    {
        if (is_string($monto)) {
            $monto = str_replace(',', '', trim($monto));
        }

        if (!is_numeric($monto) || !preg_match('/^\d+(\.\d{1,2})?$/', (string)$monto)) {
            throw new PostulacionInvalidaException('Ingresa un monto válido en soles (hasta 2 decimales)');
        }

        $valor = (float)$monto;
        if ($valor <= 0 || $valor > self::MONTO_MAXIMO) {
            throw new PostulacionInvalidaException('El monto debe ser mayor que 0 y como máximo S/99,999,999.99');
        }

        return number_format($valor, 2, '.', '');
    }

    private function rangoDeUsuario(int $usuarioId): ?string
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->per_id) {
            return null;
        }

        $inversionista = $this->inversionistaRepo->obtenerPorPerfil((int)$perfil->per_id);
        if (!$inversionista || !$inversionista->pin_activo || !$inversionista->pin_rango) {
            return null;
        }

        return CatalogoMatch::RANGOS_INVERSION[$inversionista->pin_rango] ?? null;
    }
}
