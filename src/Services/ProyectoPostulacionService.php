<?php

namespace App\Services;

use App\Exceptions\{
    CupoInvalidoException,
    PostulacionInvalidaException,
    ProyectoException
};
use App\Models\{
    ProyectoConversacion,
    ProyectoMiembro,
    ProyectoPostulacion
};
use App\Repositories\{
    ModeracionRepository,
    PerfilHabilidadRepository,
    PerfilProfesionalRepository,
    PerfilRepository,
    ProyectoConversacionRepository,
    ProyectoMiembroRepository,
    ProyectoPerfilRepository,
    ProyectoPostulacionRepository,
    ProyectoPuestoRepository,
    ProyectoRepository,
    UsuarioRepository
};
use App\Core\TareasPosteriores;
use App\Utils\Database;
use PDO;

class ProyectoPostulacionService
{
    private ProyectoRepository $proyectoRepo;
    private ProyectoPostulacionRepository $proyectoPostulacionRepo;
    private ProyectoPuestoRepository $proyectoPuestoRepo;
    private ProyectoMiembroRepository $proyectoMiembroRepo;
    private ProyectoPerfilRepository $proyectoPerfilRepo;
    private ProyectoConversacionRepository $proyectoConversacionRepo;
    private PerfilRepository $perfilRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;
    private PerfilProfesionalRepository $perfilProfesionalRepo;
    private UsuarioRepository $usuarioRepo;
    private ProyectoValidacionService $validacionService;
    private PDO $db;

    public function __construct()
    {
        $this->proyectoRepo = new ProyectoRepository();
        $this->proyectoPostulacionRepo = new ProyectoPostulacionRepository();
        $this->proyectoPuestoRepo = new ProyectoPuestoRepository();
        $this->proyectoMiembroRepo = new ProyectoMiembroRepository();
        $this->proyectoPerfilRepo = new ProyectoPerfilRepository();
        $this->proyectoConversacionRepo = new ProyectoConversacionRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
        $this->perfilProfesionalRepo = new PerfilProfesionalRepository();
        $this->usuarioRepo = new UsuarioRepository();
        $this->validacionService = new ProyectoValidacionService();
        $this->db = Database::obtenerConexion();
    }

    public function postularseAProyecto(array $datos, int $usuarioId): array
    {
        $proyectoId = isset($datos['proyecto_id']) ? (int)$datos['proyecto_id'] : 0;
        $habilidadId = isset($datos['hab_id']) ? (int)$datos['hab_id'] : null;

        if ($proyectoId <= 0) {
            throw new PostulacionInvalidaException('Debe indicar un proyecto válido', ['proyecto_id' => $proyectoId]);
        }

        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto || (int)$proyecto->pro_estado !== 1) {
            throw new PostulacionInvalidaException('El proyecto no está disponible', ['proyecto_id' => $proyectoId]);
        }

        if ($proyecto->usu_id === $usuarioId) {
            throw new PostulacionInvalidaException('No puedes postularte a tu propio proyecto');
        }

        if ($this->proyectoMiembroRepo->existeMiembro($proyectoId, $usuarioId)) {
            throw new PostulacionInvalidaException('Ya eres miembro de este proyecto');
        }

        $postulacionExistente = $this->proyectoPostulacionRepo->obtenerPorProyectoYUsuario($proyectoId, $usuarioId);
        if ($postulacionExistente) {
            throw new PostulacionInvalidaException('Ya tienes una postulación en este proyecto');
        }

        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->ppf_id) {
            throw new PostulacionInvalidaException('Debes completar tu perfil profesional antes de postularte');
        }

        $perfilProyecto = $this->proyectoPerfilRepo->buscarPorProyectoYPerfil($proyectoId, (int)$perfil->ppf_id);
        if (!$perfilProyecto) {
            throw new PostulacionInvalidaException('Tu perfil profesional no coincide con los requisitos del proyecto');
        }

        $cuposDisponibles = $this->proyectoPerfilRepo->obtenerCuposDisponibles($proyectoId);
        if ($cuposDisponibles <= 0) {
            throw new PostulacionInvalidaException('No hay cupos disponibles en este proyecto');
        }

        if ($habilidadId === null) {
            throw new PostulacionInvalidaException('Debes seleccionar una habilidad');
        }

        $habilidadesUsuario = $this->perfilHabilidadRepo->listarPorPerfilProfesional((int)$perfil->ppf_id, (int)$perfil->per_id);
        $habilidadSeleccionada = null;

        foreach ($habilidadesUsuario as $item) {
            if ((int)$item['habilidad']['hab_id'] === $habilidadId) {
                $habilidadSeleccionada = $habilidadId;
                break;
            }
        }

        if (!$habilidadSeleccionada) {
            throw new PostulacionInvalidaException('La habilidad seleccionada no está en tu perfil');
        }

        $postulacion = new ProyectoPostulacion();
        $postulacion->pro_id = $proyectoId;
        $postulacion->usu_id = $usuarioId;
        $postulacion->hab_id = $habilidadSeleccionada;
        $postulacion->ppo_estado = ProyectoPostulacion::ESTADO_PENDIENTE;

        $postulacionId = $this->proyectoPostulacionRepo->crear($postulacion);

        try {
            $nombrePostulante = trim(($perfil->per_nombres ?? '') . ' ' . ($perfil->per_ape_paterno ?? ''));
            (new FcmService())->notificarNuevaPostulacion(
                (int)$proyecto->usu_id,
                $nombrePostulante ?: 'Un usuario',
                $proyecto->pro_titulo,
                $postulacionId
            );
        } catch (\Throwable $e) {
            error_log('[FCM] Error notificando postulación: ' . $e->getMessage());
        }

        return [
            'postulacion_id' => $postulacionId,
            'proyecto_id' => $proyectoId,
            'usuario_id' => $usuarioId,
            'hab_id' => $habilidadSeleccionada,
            'cupos_disponibles' => $cuposDisponibles
        ];
    }

    public function listarPostulaciones(array $filtros, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $proyectoId = isset($filtros['proyecto_id']) ? (int)$filtros['proyecto_id'] : null;
        $estado = isset($filtros['estado']) ? (int)$filtros['estado'] : null;

        if ($proyectoId) {
            $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
            if (!$proyecto || $proyecto->usu_id !== $usuarioId) {
                throw new ProyectoException('Proyecto no encontrado o no autorizado', 404, null, 'PROYECTO_NO_ENCONTRADO');
            }
        }

        $postulaciones = $this->proyectoPostulacionRepo->listarPorPropietario($usuarioId, $proyectoId, $estado);

        return array_map(function (array $postulacion) {
            $usuarioPostulante = (int)$postulacion['usu_id'];
            $postulante = $this->obtenerDetallePostulante($usuarioPostulante);

            return [
                'postulacion' => [
                    'ppo_id' => (int)$postulacion['ppo_id'],
                    'proyecto_id' => (int)$postulacion['pro_id'],
                    'hab_id' => isset($postulacion['hab_id']) ? (int)$postulacion['hab_id'] : null,
                    'tipo' => $postulacion['ppo_tipo'] ?? ProyectoColaboradorService::TIPO_SOCIO,
                    'puesto' => $postulacion['ppu_nombre'] ?? null,
                    'mensaje' => $postulacion['ppo_mensaje'] ?? null,
                    'monto' => isset($postulacion['ppo_monto']) ? (float)$postulacion['ppo_monto'] : null,
                    'estado' => (int)$postulacion['ppo_estado'],
                    'fecha' => $postulacion['ppo_fecha'],
                    'proyecto' => [
                        'pro_id' => (int)$postulacion['pro_id'],
                        'titulo' => $postulacion['pro_titulo'] ?? null,
                        'estado' => isset($postulacion['pro_estado']) ? (int)$postulacion['pro_estado'] : null,
                    ],
                ],
                'postulante' => $postulante
            ];
        }, $postulaciones);
    }

    public function cambiarEstadoPostulacion(int $postulacionId, string $estado, int $usuarioId): array
    {
        $accionMap = [
            'aceptado'  => 'aceptar',
            'rechazado' => 'rechazar',
        ];

        if (!isset($accionMap[$estado])) {
            throw new PostulacionInvalidaException('Estado inválido, use "aceptado" o "rechazado"');
        }

        return $this->gestionarPostulacion([
            'postulacion_id' => $postulacionId,
            'accion'         => $accionMap[$estado],
        ], $usuarioId);
    }

    public function obtenerPostulantesDeProyecto(int $proyectoId, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        if ((int)$proyecto->usu_id !== $usuarioId) {
            throw new ProyectoException('No autorizado', 403, null, 'NO_AUTORIZADO');
        }

        $estados = [
            ProyectoPostulacion::ESTADO_PENDIENTE => 'pendiente',
            ProyectoPostulacion::ESTADO_ACEPTADO  => 'aceptado',
            ProyectoPostulacion::ESTADO_RECHAZADO => 'rechazado',
        ];

        $postulaciones = $this->proyectoPostulacionRepo->listarPorPropietario($usuarioId, $proyectoId);

        return array_map(function (array $postulacion) use ($estados) {
            $postulante = $this->obtenerDetallePostulante((int)$postulacion['usu_id']);

            return [
                'postulacion_id' => (int)$postulacion['ppo_id'],
                'estado'         => $estados[(int)$postulacion['ppo_estado']] ?? 'pendiente',
                'fecha'          => $postulacion['ppo_fecha'],
                'hab_id'         => isset($postulacion['hab_id']) ? (int)$postulacion['hab_id'] : null,
                'tipo'           => $postulacion['ppo_tipo'] ?? ProyectoColaboradorService::TIPO_SOCIO,
                'puesto'         => $postulacion['ppu_nombre'] ?? null,
                'mensaje'        => $postulacion['ppo_mensaje'] ?? null,
                'monto'          => isset($postulacion['ppo_monto']) ? (float)$postulacion['ppo_monto'] : null,
                'postulante'     => $postulante,
            ];
        }, $postulaciones);
    }

    public function obtenerMisPostulaciones(int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $registros = $this->proyectoPostulacionRepo->listarPorPostulante($usuarioId);

        $estados = [
            ProyectoPostulacion::ESTADO_PENDIENTE  => 'pendiente',
            ProyectoPostulacion::ESTADO_ACEPTADO   => 'aceptado',
            ProyectoPostulacion::ESTADO_RECHAZADO  => 'rechazado',
        ];

        $datos = array_map(function (array $registro) use ($estados) {
            return [
                'postulacion_id' => (int)$registro['ppo_id'],
                'proyecto'       => [
                    'pro_id' => (int)$registro['pro_id'],
                    'titulo' => $registro['pro_titulo'],
                    'imagen' => $registro['pro_imagen'],
                ],
                'estado' => $estados[(int)$registro['ppo_estado']] ?? 'pendiente',
                'tipo'   => $registro['ppo_tipo'] ?? ProyectoColaboradorService::TIPO_SOCIO,
                'puesto' => $registro['ppu_nombre'] ?? null,
                'monto'  => isset($registro['ppo_monto']) ? (float)$registro['ppo_monto'] : null,
                'fecha'  => $registro['ppo_fecha'],
            ];
        }, $registros);

        return ['datos' => $datos];
    }

    /**
     * Constelación: creadores que aceptaron mis postulaciones, agrupados.
     * Cada creador trae los proyectos a los que me uní y el tipo de cada unión
     * (socio | colaborador | inversionista). Se ocultan los creadores con bloqueo.
     */
    public function obtenerConstelacion(int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $moderacionRepo = new ModeracionRepository();
        $nodos = [];

        foreach ($this->proyectoPostulacionRepo->listarAceptadasConCreador($usuarioId) as $fila) {
            $creadorId = (int)$fila['creador_id'];

            if (!isset($nodos[$creadorId])) {
                if ($moderacionRepo->existeBloqueoEntre($usuarioId, $creadorId)) {
                    $nodos[$creadorId] = null;
                    continue;
                }
                $nombre = trim((string)$fila['creador_nombre']);
                $nodos[$creadorId] = [
                    'creador' => [
                        'usu_id'             => $creadorId,
                        'nombre'             => $nombre !== '' ? $nombre : 'Usuario de ENXU',
                        'imagen'             => $fila['creador_imagen'],
                        'titulo_profesional' => $fila['creador_titulo'],
                    ],
                    'tipos'   => [],
                    'uniones' => [],
                ];
            }
            if ($nodos[$creadorId] === null) {
                continue;
            }

            $tipo = $fila['ppo_tipo'] ?: ProyectoColaboradorService::TIPO_SOCIO;
            $nodos[$creadorId]['uniones'][] = [
                'postulacion_id' => (int)$fila['ppo_id'],
                'pro_id'         => (int)$fila['pro_id'],
                'titulo'         => $fila['pro_titulo'],
                'tipo'           => $tipo,
                'puesto'         => $fila['ppu_nombre'],
                'monto'          => $fila['ppo_monto'] !== null ? (float)$fila['ppo_monto'] : null,
            ];
            if (!in_array($tipo, $nodos[$creadorId]['tipos'], true)) {
                $nodos[$creadorId]['tipos'][] = $tipo;
            }
        }

        return array_values(array_filter($nodos));
    }

    public function gestionarPostulacion(array $datos, int $usuarioId): array
    {
        $postulacionId = isset($datos['postulacion_id']) ? (int)$datos['postulacion_id'] : 0;
        $accion = isset($datos['accion']) ? strtolower(trim($datos['accion'])) : '';

        if ($postulacionId <= 0) {
            throw new PostulacionInvalidaException('Debe indicar una postulación válida');
        }

        if (!in_array($accion, ['aceptar', 'rechazar'], true)) {
            throw new PostulacionInvalidaException('Acción inválida, use "aceptar" o "rechazar"');
        }

        $this->validacionService->validarUsuario($usuarioId);

        $detalle = $this->proyectoPostulacionRepo->obtenerDetalle($postulacionId);
        if (!$detalle) {
            throw new PostulacionInvalidaException('La postulación no existe', ['postulacion_id' => $postulacionId]);
        }

        if ((int)$detalle['propietario_id'] !== $usuarioId) {
            throw new ProyectoException('No autorizado', 403, null, 'NO_AUTORIZADO');
        }

        if ((int)$detalle['ppo_estado'] !== ProyectoPostulacion::ESTADO_PENDIENTE) {
            throw new PostulacionInvalidaException('La postulación ya fue gestionada previamente', ['postulacion_id' => $postulacionId]);
        }

        if ($accion === 'rechazar') {
            $this->proyectoPostulacionRepo->actualizarEstado($postulacionId, ProyectoPostulacion::ESTADO_RECHAZADO, $usuarioId);

            return [
                'postulacion_id' => $postulacionId,
                'estado' => ProyectoPostulacion::ESTADO_RECHAZADO,
                'resultado' => 'rechazada'
            ];
        }

        $proyectoId = (int)$detalle['pro_id'];
        $postulanteId = (int)$detalle['usu_id'];

        if ($this->proyectoMiembroRepo->existeMiembro($proyectoId, $postulanteId)) {
            throw new PostulacionInvalidaException('El postulante ya forma parte del proyecto', ['postulacion_id' => $postulacionId]);
        }

        $tipo = $detalle['ppo_tipo'] ?? ProyectoColaboradorService::TIPO_SOCIO;
        if ($tipo === ProyectoColaboradorService::TIPO_COLABORADOR) {
            return $this->aceptarColaborador($detalle, $usuarioId);
        }
        if ($tipo === ProyectoInversionService::TIPO_INVERSIONISTA) {
            return $this->aceptarInversionista($detalle, $usuarioId);
        }

        $perfilPostulante = $this->perfilRepo->obtenerPorUsuario($postulanteId);
        if (!$perfilPostulante || !$perfilPostulante->ppf_id) {
            throw new PostulacionInvalidaException('El postulante no tiene un perfil profesional configurado');
        }

        $perfilProyecto = $this->proyectoPerfilRepo->buscarPorProyectoYPerfil($proyectoId, (int)$perfilPostulante->ppf_id);
        if (!$perfilProyecto) {
            throw new PostulacionInvalidaException('El proyecto no tiene cupos para el perfil profesional del postulante', ['ppf_id' => $perfilPostulante->ppf_id]);
        }

        if ($perfilProyecto->prp_cupos_ocupados >= $perfilProyecto->prp_cupos) {
            throw new CupoInvalidoException('No hay cupos disponibles para el perfil del postulante', ['ppf_id' => $perfilPostulante->ppf_id]);
        }

        $cuposDisponibles = $this->proyectoPerfilRepo->obtenerCuposDisponibles($proyectoId);
        if ($cuposDisponibles <= 0) {
            throw new PostulacionInvalidaException('El proyecto ya no tiene cupos disponibles');
        }

        $this->db->beginTransaction();
        try {
            $miembro = new ProyectoMiembro();
            $miembro->pro_id = $proyectoId;
            $miembro->usu_id = $postulanteId;
            $miembro->hab_id = (int)$detalle['hab_id'];
            $miembro->pm_estado = 1;

            $this->proyectoMiembroRepo->crear($miembro);

            if (!$this->proyectoPerfilRepo->incrementarCuposOcupados($perfilProyecto->prp_id)) {
                throw new CupoInvalidoException('No fue posible reservar el cupo para el postulante', ['ppf_id' => $perfilPostulante->ppf_id]);
            }

            $this->proyectoPostulacionRepo->actualizarEstado($postulacionId, ProyectoPostulacion::ESTADO_ACEPTADO, $usuarioId);

            $conversacionId = $this->asegurarConversacionProyecto(
                $proyectoId,
                (int)$detalle['propietario_id'],
                $postulanteId,
                $usuarioId
            );

            $cuposRestantes = $this->proyectoPerfilRepo->obtenerCuposDisponibles($proyectoId);
            if ($cuposRestantes <= 0) {
                $this->proyectoRepo->actualizarEstado($proyectoId, 0, $usuarioId);
            }

            $this->db->commit();
            $this->avisarAceptacion($detalle);

            return [
                'postulacion_id' => $postulacionId,
                'estado' => ProyectoPostulacion::ESTADO_ACEPTADO,
                'miembro' => [
                    'pro_id' => $proyectoId,
                    'usu_id' => $postulanteId,
                    'hab_id' => (int)$detalle['hab_id']
                ],
                'conversacion_id' => $conversacionId,
                'cupos_disponibles' => $cuposRestantes
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Los colaboradores ocupan cupos de su puesto (proyecto_puesto), no de los perfiles de socio,
     * y llenar un puesto no cierra el proyecto.
     */
    private function aceptarColaborador(array $detalle, int $usuarioId): array
    {
        $postulacionId = (int)$detalle['ppo_id'];
        $proyectoId = (int)$detalle['pro_id'];
        $postulanteId = (int)$detalle['usu_id'];
        $ppuId = isset($detalle['ppu_id']) ? (int)$detalle['ppu_id'] : 0;

        $puesto = $ppuId > 0 ? $this->proyectoPuestoRepo->buscarPorId($ppuId) : null;
        if (!$puesto || $puesto->ppu_estado !== 1) {
            throw new PostulacionInvalidaException('El puesto de esta postulación ya no está disponible', ['postulacion_id' => $postulacionId]);
        }

        if ($puesto->cuposDisponibles() <= 0) {
            throw new CupoInvalidoException('No hay cupos disponibles en el puesto', ['ppu_id' => $ppuId]);
        }

        $this->db->beginTransaction();
        try {
            $miembro = new ProyectoMiembro();
            $miembro->pro_id = $proyectoId;
            $miembro->usu_id = $postulanteId;
            $miembro->hab_id = (int)$detalle['hab_id'];
            $miembro->pm_tipo = ProyectoColaboradorService::TIPO_COLABORADOR;
            $miembro->ppu_id = $ppuId;
            $miembro->pm_estado = 1;

            $this->proyectoMiembroRepo->crear($miembro);

            if (!$this->proyectoPuestoRepo->incrementarCuposOcupados($ppuId)) {
                throw new CupoInvalidoException('No fue posible reservar el cupo del puesto', ['ppu_id' => $ppuId]);
            }

            $this->proyectoPostulacionRepo->actualizarEstado($postulacionId, ProyectoPostulacion::ESTADO_ACEPTADO, $usuarioId);

            $conversacionId = $this->asegurarConversacionProyecto(
                $proyectoId,
                (int)$detalle['propietario_id'],
                $postulanteId,
                $usuarioId
            );

            $this->db->commit();
            $this->avisarAceptacion($detalle);

            return [
                'postulacion_id' => $postulacionId,
                'estado' => ProyectoPostulacion::ESTADO_ACEPTADO,
                'tipo' => ProyectoColaboradorService::TIPO_COLABORADOR,
                'miembro' => [
                    'pro_id' => $proyectoId,
                    'usu_id' => $postulanteId,
                    'hab_id' => (int)$detalle['hab_id'],
                    'ppu_id' => $ppuId,
                ],
                'conversacion_id' => $conversacionId,
                'cupos_disponibles' => $puesto->cuposDisponibles() - 1
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Los inversionistas no consumen cupos ni cierran el proyecto; solo se vuelven miembros
     * y se abre el chat con el creador.
     */
    private function aceptarInversionista(array $detalle, int $usuarioId): array
    {
        $postulacionId = (int)$detalle['ppo_id'];
        $proyectoId = (int)$detalle['pro_id'];
        $postulanteId = (int)$detalle['usu_id'];

        $this->db->beginTransaction();
        try {
            $miembro = new ProyectoMiembro();
            $miembro->pro_id = $proyectoId;
            $miembro->usu_id = $postulanteId;
            $miembro->hab_id = null;
            $miembro->pm_tipo = ProyectoInversionService::TIPO_INVERSIONISTA;
            $miembro->pm_estado = 1;

            $this->proyectoMiembroRepo->crear($miembro);

            $this->proyectoPostulacionRepo->actualizarEstado($postulacionId, ProyectoPostulacion::ESTADO_ACEPTADO, $usuarioId);

            $conversacionId = $this->asegurarConversacionProyecto(
                $proyectoId,
                (int)$detalle['propietario_id'],
                $postulanteId,
                $usuarioId
            );

            $this->db->commit();
            $this->avisarAceptacion($detalle);

            return [
                'postulacion_id' => $postulacionId,
                'estado' => ProyectoPostulacion::ESTADO_ACEPTADO,
                'tipo' => ProyectoInversionService::TIPO_INVERSIONISTA,
                'miembro' => [
                    'pro_id' => $proyectoId,
                    'usu_id' => $postulanteId,
                    'hab_id' => null,
                ],
                'monto' => isset($detalle['ppo_monto']) ? (float)$detalle['ppo_monto'] : null,
                'conversacion_id' => $conversacionId,
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function obtenerDetallePostulante(int $usuarioId): array
    {
        $usuario = $this->usuarioRepo->buscarPorId($usuarioId);
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        $perfilProfesional = null;
        $habilidades = [];

        if ($perfil && $perfil->ppf_id) {
            $perfilProfesional = $this->perfilProfesionalRepo->obtenerPorId((int)$perfil->ppf_id);
            $habilidades = array_map(
                fn($item) => $item['habilidad'],
                $this->perfilHabilidadRepo->listarPorPerfilProfesional((int)$perfil->ppf_id, (int)$perfil->per_id)
            );
        }

        return [
            'usuario' => $usuario ? $usuario->toArray() : null,
            'perfil' => $perfil ? $perfil->toArray() : null,
            'perfil_profesional' => $perfilProfesional ? $perfilProfesional->toArray() : null,
            'habilidades' => $habilidades
        ];
    }

    /**
     * Avisa al postulante que fue aceptado. Se envía después de responder a la app,
     * para no hacerla esperar, y un fallo del aviso no deshace la aceptación.
     */
    private function avisarAceptacion(array $detalle): void
    {
        $postulanteId  = (int)$detalle['usu_id'];
        $postulacionId = (int)$detalle['ppo_id'];
        $titulo        = (string)($detalle['pro_titulo'] ?? '');

        TareasPosteriores::agregar(function () use ($postulanteId, $postulacionId, $titulo) {
            try {
                (new FcmService())->notificarPostulacionAceptada(
                    $postulanteId,
                    '¡Felicidades! Fuiste seleccionado 🎉',
                    "Tu postulación al proyecto \"$titulo\" fue aceptada. ¡Eres parte del equipo!",
                    $postulacionId
                );
            } catch (\Throwable $e) {
                error_log('[FCM] Error notificando aceptación: ' . $e->getMessage());
            }
        });
    }

    private function asegurarConversacionProyecto(int $proyectoId, int $creadorId, int $socioId, int $usuarioId): int
    {
        $conversacion = $this->proyectoConversacionRepo->obtenerPorProyectoYSocio($proyectoId, $socioId);
        if ($conversacion) {
            return (int)$conversacion->pc_id;
        }

        $nuevaConversacion = new ProyectoConversacion();
        $nuevaConversacion->pro_id = $proyectoId;
        $nuevaConversacion->creador_id = $creadorId;
        $nuevaConversacion->socio_id = $socioId;
        $nuevaConversacion->pc_estado = ProyectoConversacion::ESTADO_ACTIVO;
        $nuevaConversacion->creado_por = $usuarioId;

        return $this->proyectoConversacionRepo->crear($nuevaConversacion);
    }
}
