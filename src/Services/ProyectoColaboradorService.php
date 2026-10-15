<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Exceptions\{
    PostulacionInvalidaException,
    ProyectoException
};
use App\Models\{
    Proyecto,
    ProyectoPostulacion,
    ProyectoPuesto
};
use App\Repositories\{
    ModeracionRepository,
    PerfilHabilidadRepository,
    PerfilRepository,
    ProyectoMiembroRepository,
    ProyectoPostulacionRepository,
    ProyectoPuestoRepository,
    ProyectoRepository
};

/**
 * Postulación como COLABORADOR (trabajador): el creador publica puestos con cupos
 * propios, independientes de los perfiles de socio (proyecto_perfil).
 */
class ProyectoColaboradorService
{
    public const TIPO_SOCIO       = 'socio';
    public const TIPO_COLABORADOR = 'colaborador';

    private const MAX_PUESTOS       = 10;
    private const MAX_CUPOS_PUESTO  = 20;
    private const MAX_NOMBRE        = 80;
    private const MAX_DESCRIPCION   = 500;
    private const MAX_MENSAJE       = 500;

    private ProyectoRepository $proyectoRepo;
    private ProyectoPuestoRepository $puestoRepo;
    private ProyectoPostulacionRepository $postulacionRepo;
    private ProyectoMiembroRepository $miembroRepo;
    private PerfilRepository $perfilRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;
    private ModeracionRepository $moderacionRepo;
    private ProyectoValidacionService $validacionService;

    public function __construct()
    {
        $this->proyectoRepo = new ProyectoRepository();
        $this->puestoRepo = new ProyectoPuestoRepository();
        $this->postulacionRepo = new ProyectoPostulacionRepository();
        $this->miembroRepo = new ProyectoMiembroRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
        $this->moderacionRepo = new ModeracionRepository();
        $this->validacionService = new ProyectoValidacionService();
    }

    /**
     * Valida el arreglo "puestos" que envía la app al crear o editar un proyecto.
     * Cada item: { ppu_id?, nombre, descripcion?, compromiso?, cupos }
     */
    public function validarPuestos($puestos): array
    {
        if ($puestos === null || $puestos === '') {
            return [];
        }

        if (!is_array($puestos)) {
            throw new ProyectoException('puestos debe ser un arreglo', 400, null, 'DATOS_INVALIDOS');
        }

        if (count($puestos) > self::MAX_PUESTOS) {
            throw new ProyectoException('Puedes publicar como máximo ' . self::MAX_PUESTOS . ' puestos', 400, null, 'DATOS_INVALIDOS');
        }

        $validados = [];
        foreach (array_values($puestos) as $indice => $puesto) {
            if (!is_array($puesto)) {
                throw new ProyectoException("Puesto #" . ($indice + 1) . " con formato inválido", 400, null, 'DATOS_INVALIDOS');
            }

            $nombre = trim((string)($puesto['nombre'] ?? ''));
            if ($nombre === '' || mb_strlen($nombre) > self::MAX_NOMBRE) {
                throw new ProyectoException('Cada puesto necesita un nombre de hasta ' . self::MAX_NOMBRE . ' caracteres', 400, null, 'DATOS_INVALIDOS');
            }

            $descripcion = trim((string)($puesto['descripcion'] ?? ''));
            if (mb_strlen($descripcion) > self::MAX_DESCRIPCION) {
                throw new ProyectoException("La descripción del puesto \"{$nombre}\" es demasiado larga", 400, null, 'DATOS_INVALIDOS');
            }

            $cupos = (int)($puesto['cupos'] ?? 1);
            if ($cupos < 1 || $cupos > self::MAX_CUPOS_PUESTO) {
                throw new ProyectoException("Los cupos del puesto \"{$nombre}\" deben estar entre 1 y " . self::MAX_CUPOS_PUESTO, 400, null, 'DATOS_INVALIDOS');
            }

            try {
                $compromiso = CatalogoMatch::valor($puesto['compromiso'] ?? null, CatalogoMatch::COMPROMISOS, 'compromiso');
            } catch (\InvalidArgumentException $e) {
                throw new ProyectoException($e->getMessage(), 400, null, 'DATOS_INVALIDOS');
            }

            $validados[] = [
                'ppu_id'      => !empty($puesto['ppu_id']) ? (int)$puesto['ppu_id'] : null,
                'nombre'      => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'compromiso'  => $compromiso,
                'cupos'       => $cupos,
            ];
        }

        return $validados;
    }

    /**
     * Crea, actualiza y retira puestos para que coincidan con lo enviado.
     * Los puestos existentes se identifican por ppu_id; los que no vienen se retiran (ppu_estado = 0).
     */
    public function sincronizarPuestos(int $proyectoId, array $puestosValidados, int $usuarioId): void
    {
        $existentes = [];
        foreach ($this->puestoRepo->listarActivosPorProyecto($proyectoId) as $puesto) {
            $existentes[$puesto->ppu_id] = $puesto;
        }

        $conservar = [];
        foreach ($puestosValidados as $datos) {
            $ppuId = $datos['ppu_id'];

            if ($ppuId !== null && isset($existentes[$ppuId])) {
                $puesto = $existentes[$ppuId];
                if ($datos['cupos'] < $puesto->ppu_cupos_ocupados) {
                    throw new ProyectoException(
                        "El puesto \"{$datos['nombre']}\" ya tiene {$puesto->ppu_cupos_ocupados} colaboradores; no puedes bajar sus cupos a {$datos['cupos']}",
                        400, null, 'CUPOS_INVALIDOS'
                    );
                }
                $puesto->ppu_nombre = $datos['nombre'];
                $puesto->ppu_descripcion = $datos['descripcion'];
                $puesto->ppu_compromiso = $datos['compromiso'];
                $puesto->ppu_cupos = $datos['cupos'];
                $this->puestoRepo->actualizar($puesto, $usuarioId);
                $conservar[] = $ppuId;
                continue;
            }

            $nuevo = new ProyectoPuesto();
            $nuevo->pro_id = $proyectoId;
            $nuevo->ppu_nombre = $datos['nombre'];
            $nuevo->ppu_descripcion = $datos['descripcion'];
            $nuevo->ppu_compromiso = $datos['compromiso'];
            $nuevo->ppu_cupos = $datos['cupos'];
            $nuevo->creado_por = $usuarioId;
            $conservar[] = $this->puestoRepo->crear($nuevo);
        }

        $this->puestoRepo->desactivarExcepto($proyectoId, $conservar, $usuarioId);
    }

    public function listarPuestosPublicos(int $proyectoId): array
    {
        return array_map(
            fn(ProyectoPuesto $p) => $p->toPublico(),
            $this->puestoRepo->listarActivosPorProyecto($proyectoId)
        );
    }

    /**
     * Si el usuario puede postular como colaborador.
     * razon: elegible | no_busca_colaboradores | ya_miembro | ya_postulado | sin_perfil | sin_cupos
     */
    public function calcularElegibilidad(array $busca, array $puestosPublicos, bool $yaPostulado, bool $yaMiembro, bool $tienePerfil): array
    {
        if (!in_array('colaborador', $busca, true) || empty($puestosPublicos)) {
            return ['puede_postular' => false, 'razon' => 'no_busca_colaboradores'];
        }

        if ($yaMiembro) {
            return ['puede_postular' => false, 'razon' => 'ya_miembro'];
        }

        if ($yaPostulado) {
            return ['puede_postular' => false, 'razon' => 'ya_postulado'];
        }

        if (!$tienePerfil) {
            return ['puede_postular' => false, 'razon' => 'sin_perfil'];
        }

        if (array_sum(array_column($puestosPublicos, 'cupos_disponibles')) <= 0) {
            return ['puede_postular' => false, 'razon' => 'sin_cupos'];
        }

        return ['puede_postular' => true, 'razon' => 'elegible'];
    }

    /**
     * Datos para el formulario de postulación: puestos con cupo, habilidades del usuario y elegibilidad.
     */
    public function obtenerOpciones(int $proyectoId, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->obtenerProyectoDisponible($proyectoId, $usuarioId);
        $puestos = $this->listarPuestosPublicos($proyectoId);
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        $tienePerfil = $perfil && $perfil->ppf_id;

        $habilidades = [];
        if ($tienePerfil) {
            $habilidades = array_map(
                fn($item) => [
                    'hab_id'     => (int)$item['habilidad']['hab_id'],
                    'hab_nombre' => $item['habilidad']['hab_nombre'],
                ],
                $this->perfilHabilidadRepo->listarPorPerfilProfesional((int)$perfil->ppf_id, (int)$perfil->per_id)
            );
        }

        return [
            'proyecto_id'  => $proyectoId,
            'puestos'      => $puestos,
            'habilidades'  => $habilidades,
            'elegibilidad' => $this->calcularElegibilidad(
                CatalogoMatch::csvALista($proyecto->pro_busca),
                $puestos,
                (bool)$this->postulacionRepo->obtenerPorProyectoYUsuario($proyectoId, $usuarioId),
                $this->miembroRepo->existeMiembro($proyectoId, $usuarioId),
                (bool)$tienePerfil
            ),
        ];
    }

    /**
     * Payload: { proyecto_id, ppu_id, hab_id, mensaje? }
     */
    public function postular(array $datos, int $usuarioId): array
    {
        $proyectoId = isset($datos['proyecto_id']) ? (int)$datos['proyecto_id'] : 0;
        $ppuId = isset($datos['ppu_id']) ? (int)$datos['ppu_id'] : 0;
        $habilidadId = isset($datos['hab_id']) ? (int)$datos['hab_id'] : 0;
        $mensaje = trim((string)($datos['mensaje'] ?? ''));

        if ($proyectoId <= 0) {
            throw new PostulacionInvalidaException('Debe indicar un proyecto válido', ['proyecto_id' => $proyectoId]);
        }
        if ($ppuId <= 0) {
            throw new PostulacionInvalidaException('Debes elegir el puesto al que postulas');
        }
        if ($habilidadId <= 0) {
            throw new PostulacionInvalidaException('Debes seleccionar una habilidad');
        }
        if (mb_strlen($mensaje) > self::MAX_MENSAJE) {
            throw new PostulacionInvalidaException('El mensaje no puede superar ' . self::MAX_MENSAJE . ' caracteres');
        }

        $this->validacionService->validarUsuario($usuarioId);
        $proyecto = $this->obtenerProyectoDisponible($proyectoId, $usuarioId);

        if ($proyecto->usu_id === $usuarioId) {
            throw new PostulacionInvalidaException('No puedes postularte a tu propio proyecto');
        }

        if (!in_array('colaborador', CatalogoMatch::csvALista($proyecto->pro_busca), true)) {
            throw new PostulacionInvalidaException('Este proyecto no está buscando colaboradores');
        }

        if ($this->miembroRepo->existeMiembro($proyectoId, $usuarioId)) {
            throw new PostulacionInvalidaException('Ya eres miembro de este proyecto');
        }

        if ($this->postulacionRepo->obtenerPorProyectoYUsuario($proyectoId, $usuarioId)) {
            throw new PostulacionInvalidaException('Ya tienes una postulación en este proyecto');
        }

        $puesto = $this->puestoRepo->buscarPorId($ppuId);
        if (!$puesto || $puesto->pro_id !== $proyectoId || $puesto->ppu_estado !== 1) {
            throw new PostulacionInvalidaException('El puesto no existe en este proyecto', ['ppu_id' => $ppuId]);
        }
        if ($puesto->cuposDisponibles() <= 0) {
            throw new PostulacionInvalidaException('El puesto ya no tiene cupos disponibles', ['ppu_id' => $ppuId]);
        }

        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->ppf_id) {
            throw new PostulacionInvalidaException('Debes completar tu perfil profesional antes de postularte');
        }

        $habilidadesUsuario = array_map(
            fn($item) => (int)$item['habilidad']['hab_id'],
            $this->perfilHabilidadRepo->listarPorPerfilProfesional((int)$perfil->ppf_id, (int)$perfil->per_id)
        );
        if (!in_array($habilidadId, $habilidadesUsuario, true)) {
            throw new PostulacionInvalidaException('La habilidad seleccionada no está en tu perfil');
        }

        $postulacion = new ProyectoPostulacion();
        $postulacion->pro_id = $proyectoId;
        $postulacion->usu_id = $usuarioId;
        $postulacion->hab_id = $habilidadId;
        $postulacion->ppo_tipo = self::TIPO_COLABORADOR;
        $postulacion->ppu_id = $ppuId;
        $postulacion->ppo_mensaje = $mensaje !== '' ? $mensaje : null;
        $postulacion->ppo_estado = ProyectoPostulacion::ESTADO_PENDIENTE;
        $postulacion->creado_por = $usuarioId;

        $postulacionId = $this->postulacionRepo->crear($postulacion);

        try {
            $nombrePostulante = trim(($perfil->per_nombres ?? '') . ' ' . ($perfil->per_ape_paterno ?? ''));
            (new FcmService())->notificarNuevaPostulacion(
                (int)$proyecto->usu_id,
                $nombrePostulante ?: 'Un usuario',
                $proyecto->pro_titulo,
                $postulacionId,
                self::TIPO_COLABORADOR,
                $puesto->ppu_nombre
            );
        } catch (\Throwable $e) {
            error_log('[FCM] Error notificando postulación de colaborador: ' . $e->getMessage());
        }

        return [
            'postulacion_id'    => $postulacionId,
            'proyecto_id'       => $proyectoId,
            'usuario_id'        => $usuarioId,
            'tipo'              => self::TIPO_COLABORADOR,
            'ppu_id'            => $ppuId,
            'hab_id'            => $habilidadId,
            'cupos_disponibles' => $puesto->cuposDisponibles(),
        ];
    }

    private function obtenerProyectoDisponible(int $proyectoId, int $usuarioId): Proyecto
    {
        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto || (int)$proyecto->pro_estado !== 1) {
            throw new PostulacionInvalidaException('El proyecto no está disponible', ['proyecto_id' => $proyectoId]);
        }

        if ($this->moderacionRepo->existeBloqueoEntre($usuarioId, (int)$proyecto->usu_id)) {
            throw new PostulacionInvalidaException('El proyecto no está disponible', ['proyecto_id' => $proyectoId]);
        }

        return $proyecto;
    }
}
