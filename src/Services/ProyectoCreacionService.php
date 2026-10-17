<?php

namespace App\Services;

use App\Exceptions\{
    CupoInvalidoException,
    DatosInvalidosException,
    ProyectoException
};
use App\Models\{
    Proyecto,
    ProyectoMiembro,
    ProyectoPerfil
};
use App\Repositories\{
    PerfilHabilidadRepository,
    PerfilRepository,
    ProyectoAccionRepository,
    ProyectoMiembroRepository,
    ProyectoPerfilHabilidadRepository,
    ProyectoPerfilRepository,
    ProyectoPostulacionRepository,
    ProyectoRepository
};
use App\Core\CatalogoMatch;
use App\Repositories\ModeracionRepository;
use App\Services\Soporte\ArchivoService;
use App\Utils\Database;
use PDO;

class ProyectoCreacionService
{
    private ProyectoRepository $proyectoRepo;
    private ProyectoPerfilRepository $proyectoPerfilRepo;
    private ProyectoPerfilHabilidadRepository $proyectoPerfilHabilidadRepo;
    private ProyectoMiembroRepository $proyectoMiembroRepo;
    private ProyectoAccionRepository $proyectoAccionRepo;
    private ProyectoPostulacionRepository $proyectoPostulacionRepo;
    private PerfilRepository $perfilRepo;
    private PerfilHabilidadRepository $perfilHabilidadRepo;
    private ProyectoValidacionService $validacionService;
    private ArchivoService $archivoService;
    private AfinidadService $afinidadService;
    private ProyectoColaboradorService $colaboradorService;
    private ProyectoInversionService $inversionService;
    private ModeracionRepository $moderacionRepo;
    private PDO $db;
    private string $directorioImagenes = 'uploads/proyectos';

    public function __construct()
    {
        $this->proyectoRepo = new ProyectoRepository();
        $this->proyectoPerfilRepo = new ProyectoPerfilRepository();
        $this->proyectoPerfilHabilidadRepo = new ProyectoPerfilHabilidadRepository();
        $this->proyectoMiembroRepo = new ProyectoMiembroRepository();
        $this->proyectoAccionRepo = new ProyectoAccionRepository();
        $this->proyectoPostulacionRepo = new ProyectoPostulacionRepository();
        $this->perfilRepo = new PerfilRepository();
        $this->perfilHabilidadRepo = new PerfilHabilidadRepository();
        $this->validacionService = new ProyectoValidacionService();
        $this->archivoService = new ArchivoService();
        $this->afinidadService = new AfinidadService();
        $this->colaboradorService = new ProyectoColaboradorService();
        $this->inversionService = new ProyectoInversionService();
        $this->moderacionRepo = new ModeracionRepository();
        $this->db = Database::obtenerConexion();
    }

    public function crearProyecto(array $datos, int $usuarioId, ?array $archivoImagen = null): array
    {
        $this->validacionService->validarDatosBasicos($datos);
        $this->validacionService->validarReglasNegocio($datos, $usuarioId);
        $this->validacionService->validarUsuario($usuarioId);

        $perfilesPayload = $datos['perfiles'] ?? [];
        if (!is_array($perfilesPayload)) {
            throw new DatosInvalidosException('perfiles', '', 'Debe ser un arreglo de perfiles válido');
        }

        $sociosPayload = $datos['socios'] ?? [];
        if (!is_array($sociosPayload)) {
            throw new DatosInvalidosException('socios', '', 'Debe ser un arreglo de socios válido');
        }
        
        $perfilesConfigurados = $this->validacionService->validarPerfilesProyecto($perfilesPayload);
        $sociosValidados = $this->validacionService->validarSocios($sociosPayload, $perfilesConfigurados);
        $accionesDescripcion = $this->validacionService->validarAcciones($datos['acciones'] ?? []);
        $puestosValidados = $this->colaboradorService->validarPuestos($datos['puestos'] ?? []);

        $proyecto = $this->prepararProyecto($datos, $usuarioId);
        $proyecto->pro_inversion = $this->validacionService->normalizarInversion($datos['inversion'] ?? null);
        $proyecto->pro_imagen = $this->procesarImagenProyecto($datos, $archivoImagen, null);

        $this->db->beginTransaction();
        try {
            $proyectoId = $this->proyectoRepo->crear($proyecto);

            $perfilesInsertados = $this->crearPerfilesDeProyecto($proyectoId, $usuarioId, $perfilesConfigurados);
            //$sociosInsertados = $this->registrarSocios($proyectoId, $perfilesInsertados, $sociosValidados);
            $this->proyectoAccionRepo->crearMultiples($proyectoId, $accionesDescripcion);
            $this->colaboradorService->sincronizarPuestos($proyectoId, $puestosValidados, $usuarioId);

            $this->db->commit();

            $proyectoCreado = $this->proyectoRepo->buscarPorId($proyectoId);

            return [
                'proyecto_id' => $proyectoId,
                'proyecto' => $proyectoCreado ? $proyectoCreado->toArray() : null,
                'perfiles' => array_values($perfilesInsertados),
                'puestos_colaborador' => $this->colaboradorService->listarPuestosPublicos($proyectoId),
                'socios' => [],
                'acciones' => $this->proyectoAccionRepo->listarPorProyecto($proyectoId)
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function actualizarProyecto(int $proyectoId, array $datos, int $usuarioId, ?array $archivoImagen = null): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        if ($proyecto->usu_id !== $usuarioId) {
            throw new ProyectoException('No autorizado', 403, null, 'NO_AUTORIZADO');
        }

        if ($proyecto->pro_estado !== 1) {
            throw new ProyectoException('No se puede actualizar un proyecto inactivo', 400, null, 'PROYECTO_INACTIVO');
        }

        if (isset($datos['titulo'])) {
            $tituloNuevo = trim($datos['titulo']);
            if ($tituloNuevo !== $proyecto->pro_titulo) {
                if ($this->proyectoRepo->tituloExisteParaUsuario($tituloNuevo, $usuarioId)) {
                    throw new ProyectoException('Título duplicado', 400, null, 'TITULO_DUPLICADO');
                }
                $proyecto->pro_titulo = $tituloNuevo;
            }
        }

        if (isset($datos['descripcion'])) {
            $proyecto->pro_descripcion = trim($datos['descripcion']);
        }

        if (isset($datos['ciudad_id'])) {
            $ciudadId = (int)$datos['ciudad_id'];
            if ($ciudadId > 0 && !$this->proyectoRepo->ciudadExiste($ciudadId)) {
                throw new ProyectoException('Ciudad no encontrada', 400, null, 'CIUDAD_NO_ENCONTRADA');
            }
            $proyecto->pro_ciudad_id = $ciudadId > 0 ? $ciudadId : null;
        }

        if (isset($datos['remoto'])) {
            $proyecto->pro_remoto = $this->valorBool($datos['remoto']);
        }

        $this->aplicarSenalesMatch($proyecto, $datos);

        $accionesDescripcion = null;
        if (array_key_exists('acciones', $datos)) {
            $accionesDescripcion = $this->validacionService->validarAcciones($datos['acciones']);
        }

        $perfilesNuevos = null;
        if (array_key_exists('perfiles', $datos)) {
            $perfilesPayload = $datos['perfiles'] ?? [];
            if (!is_array($perfilesPayload)) {
                throw new ProyectoException('perfiles debe ser un arreglo', 400, null, 'DATOS_INVALIDOS');
            }
            $perfilesNuevos = $this->validacionService->validarPerfilesProyecto($perfilesPayload);
        }

        $puestosNuevos = null;
        if (array_key_exists('puestos', $datos)) {
            $puestosNuevos = $this->colaboradorService->validarPuestos($datos['puestos']);
        }

        if (array_key_exists('inversion', $datos)) {
            $proyecto->pro_inversion = $this->validacionService->normalizarInversion($datos['inversion']);
        }

        $proyecto->pro_imagen = $this->procesarImagenProyecto($datos, $archivoImagen, $proyecto->pro_imagen);

        if (isset($datos['fecha_inicio'])) {
            $proyecto->pro_fecha_inicio = $datos['fecha_inicio'];
        }

        if (!$proyecto->validarTitulo()) {
            throw new ProyectoException('Título inválido', 400, null, 'TITULO_INVALIDO');
        }

        if (!$proyecto->validarDescripcion()) {
            throw new ProyectoException('Descripción requerida', 400, null, 'DESCRIPCION_REQUERIDA');
        }

        $proyecto->actualizado_por = $usuarioId;
        $proyecto->setFechaActualizacionActual();

        $actualizado = $this->proyectoRepo->actualizar($proyecto);

        if (!$actualizado) {
            throw new ProyectoException('No se pudo actualizar el proyecto', 500, null, 'PROYECTO_NO_ACTUALIZADO');
        }

        if ($accionesDescripcion !== null) {
            $this->proyectoAccionRepo->eliminarPorProyecto($proyectoId);
            $this->proyectoAccionRepo->crearMultiples($proyectoId, $accionesDescripcion);
        }

        if ($perfilesNuevos !== null) {
            $this->proyectoPerfilHabilidadRepo->eliminarPorProyecto($proyectoId);
            $this->proyectoPerfilRepo->eliminarPorProyecto($proyectoId);
            $this->crearPerfilesDeProyecto($proyectoId, $usuarioId, $perfilesNuevos);
        }

        if ($puestosNuevos !== null) {
            $this->colaboradorService->sincronizarPuestos($proyectoId, $puestosNuevos, $usuarioId);
        }

        return [
            'proyecto_id' => $proyectoId,
            'proyecto'    => $proyecto->toArray(),
            'perfiles'    => $this->proyectoPerfilRepo->listarConHabilidadesPorProyecto($proyectoId),
            'puestos_colaborador' => $this->colaboradorService->listarPuestosPublicos($proyectoId),
            'acciones'    => $this->proyectoAccionRepo->listarPorProyecto($proyectoId),
            'mensaje'     => 'Proyecto actualizado exitosamente'
        ];
    }

    public function eliminarProyecto(int $proyectoId, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        if ($proyecto->usu_id !== $usuarioId) {
            throw new ProyectoException('No autorizado', 403, null, 'NO_AUTORIZADO');
        }

        if ($proyecto->pro_estado === 0) {
            throw new ProyectoException('El proyecto ya está anulado', 400, null, 'PROYECTO_YA_ANULADO');
        }

        $eliminado = $this->proyectoRepo->actualizarEstado($proyectoId, 0, $usuarioId);

        if (!$eliminado) {
            throw new ProyectoException('No se pudo anular el proyecto', 500, null, 'PROYECTO_NO_ELIMINADO');
        }

        return [
            'proyecto_id' => $proyectoId,
            'estado' => 0,
            'mensaje' => 'Proyecto anulado exitosamente'
        ];
    }

    public function listarTodosLosProyectos(int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $contexto = $this->afinidadService->contextoUsuario($usuarioId);
        $registros = $this->proyectoRepo->listarTodos($usuarioId);

        $proyectos = array_map(function (array $registro) use ($contexto) {
            $perfiles = array_values(array_filter(
                array_map('trim', explode(',', $registro['perfiles_requeridos'] ?? '')),
                fn($v) => $v !== ''
            ));

            $perfilesIds = array_values(array_filter(
                array_map('intval', explode(',', $registro['perfiles_ids'] ?? '')),
                fn($v) => $v > 0
            ));

            $habIdsProyecto = array_values(array_filter(
                array_map('intval', explode(',', $registro['habilidades_requeridas_ids'] ?? '')),
                fn($v) => $v > 0
            ));

            $busca = CatalogoMatch::csvALista($registro['pro_busca'] ?? null);

            return [
                'pro_id'              => (int)$registro['pro_id'],
                'titulo'              => $registro['pro_titulo'],
                'descripcion'         => $registro['pro_descripcion'],
                'imagen'              => $registro['pro_imagen'],
                'remoto'              => (bool)$registro['pro_remoto'],
                'etapa'               => $registro['pro_etapa'] ?? null,
                'sector'              => $registro['pro_sector'] ?? null,
                'busca'               => $busca,
                'compromiso'          => $registro['pro_compromiso'] ?? null,
                'fecha_cierre'        => $registro['pro_fecha_cierre'],
                'perfiles_requeridos' => $perfiles,
                'creador'             => [
                    'usu_id' => (int)$registro['creador_id'],
                    'nombre' => $registro['creador_nombre'],
                    'imagen' => $registro['creador_imagen'],
                ],
                'elegibilidad'        => $this->calcularElegibilidad(
                    $contexto['ppf_id'],
                    $perfilesIds,
                    (int)$registro['cupos_disponibles'],
                    (bool)$registro['ya_postulado'],
                    (bool)$registro['ya_miembro']
                ),
                'afinidad'            => $this->afinidadService->calcular($contexto, [
                    'ppf_ids' => $perfilesIds,
                    'hab_ids' => $habIdsProyecto,
                    'remoto'  => (int)$registro['pro_remoto'],
                    'ciu_id'  => $registro['pro_ciudad_id'] ?? null,
                    'sector'  => $registro['pro_sector'] ?? null,
                    'busca'   => $busca,
                ]),
            ];
        }, $registros);

        // Mayor afinidad primero; a igual afinidad se conserva el orden SQL (más recientes),
        // ya que usort es estable desde PHP 8.0
        usort($proyectos, fn(array $a, array $b) => $b['afinidad']['porcentaje'] <=> $a['afinidad']['porcentaje']);

        return $proyectos;
    }

    private function calcularSolidez(array $acciones): array
    {
        $total = count($acciones);
        if ($total === 0) {
            return ['porcentaje' => 0, 'completadas' => 0, 'total' => 0];
        }

        $completadas = count(array_filter($acciones, fn($a) => (int)$a['pro_acc_estado'] === 1));

        return [
            'porcentaje'  => (int)round(($completadas / $total) * 100),
            'completadas' => $completadas,
            'total'       => $total,
        ];
    }

    private function calcularElegibilidad(
        ?int $ppfIdUsuario,
        array $perfilesIds,
        int $cuposDisponibles,
        bool $yaPostulado,
        bool $yaMiembro
    ): array {
        if ($yaMiembro) {
            return ['puede_postular' => false, 'razon' => 'ya_miembro'];
        }

        if ($yaPostulado) {
            return ['puede_postular' => false, 'razon' => 'ya_postulado'];
        }

        if (!$ppfIdUsuario) {
            return ['puede_postular' => false, 'razon' => 'sin_perfil'];
        }

        if (!empty($perfilesIds) && !in_array((int)$ppfIdUsuario, $perfilesIds)) {
            return ['puede_postular' => false, 'razon' => 'perfil_no_coincide'];
        }

        if ($cuposDisponibles <= 0) {
            return ['puede_postular' => false, 'razon' => 'sin_cupos'];
        }

        return ['puede_postular' => true, 'razon' => 'elegible'];
    }

    public function obtenerDetallePublico(int $proyectoId, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);

        $datos = $this->proyectoRepo->buscarPublicoPorId($proyectoId);
        if (!$datos) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        if ($this->moderacionRepo->existeBloqueoEntre($usuarioId, (int)$datos['creador_id'])) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        $perfiles    = $this->proyectoPerfilRepo->listarConHabilidadesPorProyecto($proyectoId);
        $acciones    = $this->proyectoAccionRepo->listarPorProyecto($proyectoId);
        $contexto      = $this->afinidadService->contextoUsuario($usuarioId);

        $ppfIdUsuario     = $contexto['ppf_id'];
        $perfilesIds      = array_map('intval', array_column($perfiles, 'ppf_id'));
        $cuposDisponibles = array_sum(array_column($perfiles, 'cupos_disponibles'));
        $yaPostulado      = (bool)$this->proyectoPostulacionRepo->obtenerPorProyectoYUsuario($proyectoId, $usuarioId);
        $yaMiembro        = $this->proyectoMiembroRepo->existeMiembro($proyectoId, $usuarioId);

        $habIdsProyecto = array_values(array_unique(array_merge([], ...array_map(
            fn($p) => array_map('intval', array_column($p['habilidades'] ?? [], 'hab_id')),
            $perfiles
        ))));

        $busca = CatalogoMatch::csvALista($datos['pro_busca'] ?? null);
        $puestos = $this->colaboradorService->listarPuestosPublicos($proyectoId);

        return [
            'pro_id'             => (int)$datos['pro_id'],
            'titulo'             => $datos['pro_titulo'],
            'descripcion'        => $datos['pro_descripcion'],
            'imagen'             => $datos['pro_imagen'],
            'remoto'             => (bool)$datos['pro_remoto'],
            'etapa'              => $datos['pro_etapa'] ?? null,
            'sector'             => $datos['pro_sector'] ?? null,
            'busca'              => $busca,
            'compromiso'         => $datos['pro_compromiso'] ?? null,
            'pitch_url'          => $datos['pro_pitch_url'] ?? null,
            'inversion'          => $datos['pro_inversion'],
            'inversion_retorno'  => $datos['pro_inversion_retorno'] ?? null,
            'inversion_uso'      => $datos['pro_inversion_uso'] ?? null,
            'fecha_inicio'       => $datos['pro_fecha_inicio'],
            'fecha_cierre'       => $datos['pro_fecha_cierre'],
            'creador'            => [
                'usu_id' => (int)$datos['creador_id'],
                'nombre' => $datos['creador_nombre'],
                'imagen' => $datos['creador_imagen'],
            ],
            'perfiles_requeridos' => $perfiles,
            'puestos_colaborador' => $puestos,
            'acciones'            => $acciones,
            'solidez'             => $this->calcularSolidez($acciones),
            'afinidad'            => $this->afinidadService->calcular($contexto, [
                'ppf_ids' => $perfilesIds,
                'hab_ids' => $habIdsProyecto,
                'remoto'  => (int)$datos['pro_remoto'],
                'ciu_id'  => $datos['pro_ciudad_id'] ?? null,
                'sector'  => $datos['pro_sector'] ?? null,
                'busca'   => $busca,
            ]),
            'elegibilidad'        => $this->calcularElegibilidad(
                $ppfIdUsuario,
                $perfilesIds,
                $cuposDisponibles,
                $yaPostulado,
                $yaMiembro
            ),
            'elegibilidad_colaborador' => $this->colaboradorService->calcularElegibilidad(
                $busca,
                $puestos,
                $yaPostulado,
                $yaMiembro,
                (bool)$ppfIdUsuario
            ),
            'elegibilidad_inversion' => $this->inversionService->calcularElegibilidad(
                $busca,
                (int)$datos['creador_id'] === $usuarioId,
                $yaPostulado,
                $yaMiembro,
                $usuarioId
            ),
        ];
    }

    public function actualizarEstadoAccion(int $proyectoId, int $accionId, int $estado, int $usuarioId): array
    {
        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        if (!$proyecto) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }

        if ($proyecto->usu_id !== $usuarioId) {
            throw new ProyectoException('No autorizado', 403, null, 'NO_AUTORIZADO');
        }

        $accion = $this->proyectoAccionRepo->buscarPorId($accionId);
        if (!$accion || $accion->pro_id !== $proyectoId) {
            throw new ProyectoException('Acción no encontrada', 404, null, 'ACCION_NO_ENCONTRADA');
        }

        $this->proyectoAccionRepo->actualizarEstado($accionId, $proyectoId, $estado);

        return [
            'pro_acc_id'          => $accionId,
            'pro_id'              => $proyectoId,
            'pro_acc_descripcion' => $accion->pro_acc_descripcion,
            'pro_acc_estado'      => $estado,
        ];
    }

    public function obtenerProyectosPorUsuario(int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);
        
        $proyectos = $this->proyectoRepo->buscarPorUsuario($usuarioId);
        
        $proyectosArray = [];
        foreach ($proyectos as $proyecto) {
            $item = $proyecto->toArray();
            if ($proyecto->pro_id) {
                $acciones = $this->proyectoAccionRepo->listarPorProyecto($proyecto->pro_id);
                $item['acciones'] = $acciones;
                $item['solidez']  = $this->calcularSolidez($acciones);
                $item['puestos_colaborador'] = $this->colaboradorService->listarPuestosPublicos($proyecto->pro_id);
            }
            $proyectosArray[] = $item;
        }
        
        return $proyectosArray;
    }

    public function obtenerProyectoPorId(int $proyectoId, int $usuarioId): array
    {
        $this->validacionService->validarUsuario($usuarioId);
        
        $proyecto = $this->proyectoRepo->buscarPorId($proyectoId);
        
        if (!$proyecto) {
            throw new ProyectoException('Proyecto no encontrado', 404, null, 'PROYECTO_NO_ENCONTRADO');
        }
        
        if ($proyecto->usu_id !== $usuarioId) {
            throw new ProyectoException('No autorizado', 403, null, 'NO_AUTORIZADO');
        }
        
        $resultado = $proyecto->toArray();
        $acciones = $this->proyectoAccionRepo->listarPorProyecto($proyectoId);
        $resultado['acciones'] = $acciones;
        $resultado['solidez']  = $this->calcularSolidez($acciones);
        $resultado['puestos_colaborador'] = $this->colaboradorService->listarPuestosPublicos($proyectoId);

        return $resultado;
    }

    private function prepararProyecto(array $datos, int $usuarioId): Proyecto
    {
        $proyecto = new Proyecto();
        $proyecto->usu_id = $usuarioId;
        $proyecto->pro_titulo = trim($datos['titulo']);
        $proyecto->pro_descripcion = trim($datos['descripcion']);
        $proyecto->pro_ciudad_id = !empty($datos['ciudad_id']) ? (int) $datos['ciudad_id'] : null;
        $proyecto->pro_remoto = $this->valorBool($datos['remoto'] ?? false);
        $proyecto->pro_inversion = $this->validacionService->normalizarInversion($datos['inversion'] ?? null);
        // Al crear es obligatorio indicar qué busca el proyecto
        if (!array_key_exists('busca', $datos)) {
            throw new ProyectoException('Elige qué buscas para este proyecto', 400, null, 'DATOS_INVALIDOS');
        }
        $this->aplicarSenalesMatch($proyecto, $datos);
        $proyecto->pro_estado = 1;
        $proyecto->creado_por = $usuarioId;
        
        $proyecto->setFechaInicioActual();
        $proyecto->setFechaCreacionActual();
        $proyecto->setFechaActualizacionActual();
        
        return $proyecto;
    }

    /**
     * Etapa, sector, qué busca, tipo de compromiso, enlace al pitch y datos de inversión.
     * Solo se modifican los campos presentes en la petición.
     */
    private function aplicarSenalesMatch(Proyecto $proyecto, array $datos): void
    {
        try {
            if (array_key_exists('etapa', $datos)) {
                $proyecto->pro_etapa = CatalogoMatch::valor($datos['etapa'], CatalogoMatch::ETAPAS, 'etapa');
            }
            if (array_key_exists('sector', $datos)) {
                $proyecto->pro_sector = CatalogoMatch::valor($datos['sector'], CatalogoMatch::SECTORES, 'sector');
            }
            if (array_key_exists('busca', $datos)) {
                $proyecto->pro_busca = CatalogoMatch::lista($datos['busca'], CatalogoMatch::BUSCA, 'busca', 4);
                if ($proyecto->pro_busca === null) {
                    throw new \InvalidArgumentException('Elige qué buscas para este proyecto');
                }
            }
            if (array_key_exists('compromiso', $datos)) {
                $proyecto->pro_compromiso = CatalogoMatch::valor($datos['compromiso'], CatalogoMatch::COMPROMISOS_PROYECTO, 'compromiso');
            }
            // "¿Qué ofreces a quien se una?" solo aplica cuando se busca socio
            if (!in_array('socio', CatalogoMatch::csvALista($proyecto->pro_busca), true)) {
                $proyecto->pro_compromiso = null;
            }
            // Un pitch ya guardado de otro sitio se conserva si no se cambia
            $pitchSinCambio = $proyecto->pro_pitch_url !== null
                && trim((string) ($datos['pitch_url'] ?? '')) === $proyecto->pro_pitch_url;
            if (array_key_exists('pitch_url', $datos) && !$pitchSinCambio) {
                $proyecto->pro_pitch_url = CatalogoMatch::urlPitch($datos['pitch_url']);
            }
            if (array_key_exists('inversion_retorno', $datos)) {
                $proyecto->pro_inversion_retorno = CatalogoMatch::valor($datos['inversion_retorno'], CatalogoMatch::TIPOS_INVERSION, 'inversion_retorno');
            }
            if (array_key_exists('inversion_uso', $datos)) {
                $proyecto->pro_inversion_uso = CatalogoMatch::textoOpcional($datos['inversion_uso'], 'El uso del dinero', 300);
            }
        } catch (\InvalidArgumentException $e) {
            throw new ProyectoException($e->getMessage(), 400, null, 'DATOS_INVALIDOS');
        }
    }

    private function crearPerfilesDeProyecto(int $proyectoId, int $usuarioId, array $perfilesConfigurados): array
    {
        $perfilesInsertados = [];

        foreach ($perfilesConfigurados as $ppfId => $config) {
            $proyectoPerfil = new ProyectoPerfil();
            $proyectoPerfil->pro_id = $proyectoId;
            $proyectoPerfil->ppf_id = $ppfId;
            $proyectoPerfil->prp_cupos = $config['cupos'];
            $proyectoPerfil->prp_cupos_ocupados = 0;
            $proyectoPerfil->prp_estado = 1;
            $proyectoPerfil->creado_por = $usuarioId;

            $prpId = $this->proyectoPerfilRepo->crear($proyectoPerfil);

            foreach ($config['habilidades'] as $habId) {
                $this->proyectoPerfilHabilidadRepo->crear($prpId, $habId);
            }

            $perfilDatos = $proyectoPerfil->toArray();
            $perfilDatos['prp_id'] = $prpId;
            $perfilDatos['habilidades'] = $config['habilidades_detalle'];
            $perfilesInsertados[$ppfId] = $perfilDatos;
        }

        return $perfilesInsertados;
    }

    private function registrarSocios(int $proyectoId, array &$perfilesInsertados, array $sociosValidados): array
    {
        if (empty($sociosValidados)) {
            return [];
        }

        $sociosInsertados = [];

        foreach ($sociosValidados as $socio) {
            $ppfId = $socio['ppf_id'];
            $perfilProyecto = $perfilesInsertados[$ppfId];

            if ($perfilProyecto['prp_cupos_ocupados'] >= $perfilProyecto['prp_cupos']) {
                throw new CupoInvalidoException('No hay cupos disponibles para el perfil solicitado', ['ppf_id' => $ppfId]);
            }

            $miembro = new ProyectoMiembro();
            $miembro->pro_id = $proyectoId;
            $miembro->usu_id = $socio['usu_id'];
            $miembro->hab_id = $socio['hab_id'];
            $miembro->pm_estado = 1;

            $miembroId = $this->proyectoMiembroRepo->crear($miembro);

            $actualizado = $this->proyectoPerfilRepo->incrementarCuposOcupados($perfilProyecto['prp_id']);
            if (!$actualizado) {
                throw new CupoInvalidoException('No fue posible reservar el cupo para el socio', ['ppf_id' => $ppfId]);
            }

            $perfilesInsertados[$ppfId]['prp_cupos_ocupados']++;
            $sociosInsertados[] = [
                'pm_id' => $miembroId,
                'pro_id' => $proyectoId,
                'usu_id' => $miembro->usu_id,
                'hab_id' => $miembro->hab_id,
                'ppf_id' => $ppfId
            ];
        }

        return $sociosInsertados;
    }

    private function procesarImagenProyecto(array $datos, ?array $archivoImagen, ?string $imagenActual): ?string
    {
        $eliminar = $this->valorBool($datos['eliminar_imagen'] ?? false);
        if ($eliminar && $imagenActual) {
            $this->archivoService->eliminarArchivo($imagenActual);
            $imagenActual = null;
        }

        if ($archivoImagen) {
            return $this->archivoService->guardarImagenDesdeArchivo(
                $archivoImagen,
                $this->directorioImagenes,
                ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                5 * 1024 * 1024,
                $imagenActual
            );
        }

        $imagenBase64 = isset($datos['imagen']) && is_string($datos['imagen']) ? $datos['imagen'] : null;

        return $this->archivoService->guardarImagenBase64(
            $imagenBase64,
            $this->directorioImagenes,
            ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            5 * 1024 * 1024,
            $imagenActual
        );
    }

    private function valorBool($valor): bool
    {
        if (is_bool($valor)) {
            return $valor;
        }

        if (is_numeric($valor)) {
            return (int)$valor === 1;
        }

        if (is_string($valor)) {
            return in_array(strtolower($valor), ['1', 'true', 'on', 'yes'], true);
        }

        return false;
    }
}
