<?php

namespace App\Services;

use App\Core\CatalogoCv;
use App\Models\CvEducacion;
use App\Models\CvExperiencia;
use App\Models\CvIdioma;
use App\Models\Perfil;
use App\Repositories\ConexionSolicitudRepository;
use App\Repositories\CvEducacionRepository;
use App\Repositories\CvExperienciaRepository;
use App\Repositories\CvIdiomaRepository;
use App\Repositories\ModeracionRepository;
use App\Repositories\PerfilRepository;

/**
 * CV Profesional: experiencia laboral, educación complementaria e idiomas.
 * El dueño siempre sale del token; los registros se verifican contra su perfil.
 * Errores: \RuntimeException con código HTTP (400 validación, 403 sin acceso, 404 no encontrado).
 */
class PerfilCvService
{
    public const SECCIONES = ['experiencia', 'educacion', 'idiomas'];

    private PerfilRepository $perfilRepo;
    private CvExperienciaRepository $experienciaRepo;
    private CvEducacionRepository $educacionRepo;
    private CvIdiomaRepository $idiomaRepo;
    private ConexionSolicitudRepository $conexionRepo;
    private ModeracionRepository $moderacionRepo;

    public function __construct()
    {
        $this->perfilRepo = new PerfilRepository();
        $this->experienciaRepo = new CvExperienciaRepository();
        $this->educacionRepo = new CvEducacionRepository();
        $this->idiomaRepo = new CvIdiomaRepository();
        $this->conexionRepo = new ConexionSolicitudRepository();
        $this->moderacionRepo = new ModeracionRepository();
    }

    // ── Lectura ─────────────────────────────────────────────

    public function obtenerMio(int $usuarioId): array
    {
        return $this->armarCv($this->perfilRepo->obtenerPorUsuario($usuarioId));
    }

    /**
     * CV de otro usuario: solo si hay conexión aceptada y ningún bloqueo entre ambos.
     */
    public function obtenerDe(int $solicitanteId, int $usuarioId): array
    {
        if ($solicitanteId === $usuarioId) {
            return $this->obtenerMio($usuarioId);
        }

        if ($this->moderacionRepo->existeBloqueoEntre($solicitanteId, $usuarioId)
            || !$this->conexionRepo->existeAceptadaEntre($solicitanteId, $usuarioId)) {
            throw new \RuntimeException('Solo tus conexiones pueden ver este CV', 403);
        }

        return $this->armarCv($this->perfilRepo->obtenerPorUsuario($usuarioId));
    }

    // ── Escritura ───────────────────────────────────────────

    public function crear(int $usuarioId, string $seccion, array $datos): array
    {
        $perfilId = $this->perfilIdDe($usuarioId);
        $this->validarLimite($seccion, $perfilId);

        switch ($seccion) {
            case 'experiencia':
                $exp = $this->validarExperiencia($datos);
                $exp->per_id = $perfilId;
                $exp->pce_id = $this->experienciaRepo->crear($exp, $usuarioId);
                return $exp->toArray();

            case 'educacion':
                $edu = $this->validarEducacion($datos);
                $edu->per_id = $perfilId;
                $edu->pcd_id = $this->educacionRepo->crear($edu, $usuarioId);
                return $edu->toArray();

            default:
                $idioma = $this->validarIdioma($datos, $perfilId, null);
                $idioma->per_id = $perfilId;
                $this->guardarIdioma(fn() => $idioma->pci_id = $this->idiomaRepo->crear($idioma, $usuarioId));
                return $idioma->toArray();
        }
    }

    public function actualizar(int $usuarioId, string $seccion, int $id, array $datos): array
    {
        $perfilId = $this->perfilIdDe($usuarioId);
        $this->verificarPropiedad($seccion, $id, $perfilId);

        switch ($seccion) {
            case 'experiencia':
                $exp = $this->validarExperiencia($datos);
                $exp->pce_id = $id;
                $exp->per_id = $perfilId;
                $this->experienciaRepo->actualizar($exp, $usuarioId);
                return $exp->toArray();

            case 'educacion':
                $edu = $this->validarEducacion($datos);
                $edu->pcd_id = $id;
                $edu->per_id = $perfilId;
                $this->educacionRepo->actualizar($edu, $usuarioId);
                return $edu->toArray();

            default:
                $idioma = $this->validarIdioma($datos, $perfilId, $id);
                $idioma->pci_id = $id;
                $idioma->per_id = $perfilId;
                $this->guardarIdioma(fn() => $this->idiomaRepo->actualizar($idioma, $usuarioId));
                return $idioma->toArray();
        }
    }

    public function eliminar(int $usuarioId, string $seccion, int $id): void
    {
        $perfilId = $this->perfilIdDe($usuarioId);
        $this->verificarPropiedad($seccion, $id, $perfilId);

        switch ($seccion) {
            case 'experiencia':
                $this->experienciaRepo->eliminar($id, $perfilId);
                break;
            case 'educacion':
                $this->educacionRepo->eliminar($id, $perfilId);
                break;
            default:
                $this->idiomaRepo->eliminar($id, $perfilId);
        }
    }

    // ── Apoyo ───────────────────────────────────────────────

    /** Si dos peticiones agregan el mismo idioma a la vez, el índice UNIQUE responde con 400 y no con error de BD. */
    private function guardarIdioma(callable $guardar): void
    {
        try {
            $guardar();
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new \RuntimeException('Ya agregaste ese idioma', 400);
            }
            throw $e;
        }
    }

    private function armarCv(?Perfil $perfil): array
    {
        if (!$perfil || !$perfil->per_id) {
            return ['experiencia' => [], 'educacion' => [], 'idiomas' => []];
        }

        $perfilId = (int)$perfil->per_id;
        $aArreglo = fn($registro) => $registro->toArray();

        return [
            'experiencia' => array_map($aArreglo, $this->experienciaRepo->listarPorPerfil($perfilId)),
            'educacion'   => array_map($aArreglo, $this->educacionRepo->listarPorPerfil($perfilId)),
            'idiomas'     => array_map($aArreglo, $this->idiomaRepo->listarPorPerfil($perfilId)),
        ];
    }

    private function perfilIdDe(int $usuarioId): int
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil || !$perfil->per_id) {
            throw new \RuntimeException('Debes crear tu perfil antes de completar tu CV', 400);
        }

        return (int)$perfil->per_id;
    }

    private function validarLimite(string $seccion, int $perfilId): void
    {
        switch ($seccion) {
            case 'experiencia':
                $total = $this->experienciaRepo->contarPorPerfil($perfilId);
                break;
            case 'educacion':
                $total = $this->educacionRepo->contarPorPerfil($perfilId);
                break;
            default:
                $total = $this->idiomaRepo->contarPorPerfil($perfilId);
        }

        if ($total >= CatalogoCv::MAX_REGISTROS) {
            throw new \RuntimeException('Puedes registrar como máximo ' . CatalogoCv::MAX_REGISTROS . ' elementos en esta sección', 400);
        }
    }

    /** 404 si el registro no existe o no es del perfil autenticado. */
    private function verificarPropiedad(string $seccion, int $id, int $perfilId): void
    {
        switch ($seccion) {
            case 'experiencia':
                $registro = $this->experienciaRepo->buscarDelPerfil($id, $perfilId);
                break;
            case 'educacion':
                $registro = $this->educacionRepo->buscarDelPerfil($id, $perfilId);
                break;
            default:
                $registro = $this->idiomaRepo->buscarDelPerfil($id, $perfilId);
        }

        if (!$registro) {
            throw new \RuntimeException('Registro no encontrado', 404);
        }
    }

    private function validarExperiencia(array $datos): CvExperiencia
    {
        $exp = new CvExperiencia();
        $exp->pce_cargo = $this->textoObligatorio($datos['cargo'] ?? null, 'El cargo', 100);
        $exp->pce_empresa = $this->textoObligatorio($datos['empresa'] ?? null, 'La empresa u organización', 150);
        $exp->pce_actual = filter_var($datos['actual'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $exp->pce_fecha_inicio = $this->mesAnio($datos['fecha_inicio'] ?? null, 'La fecha de inicio');

        if ($exp->pce_actual) {
            $exp->pce_fecha_fin = null;
        } else {
            $exp->pce_fecha_fin = $this->mesAnio($datos['fecha_fin'] ?? null, 'La fecha de fin');
            if ($exp->pce_fecha_inicio > $exp->pce_fecha_fin) {
                throw new \RuntimeException('La fecha de inicio no puede ser posterior a la fecha de fin', 400);
            }
        }

        $exp->pce_funciones = $this->textoOpcional($datos['funciones'] ?? null, 'Las funciones', 1000);
        $exp->pce_logros = $this->textoOpcional($datos['logros'] ?? null, 'Los logros y responsabilidades', 1000);

        return $exp;
    }

    private function validarEducacion(array $datos): CvEducacion
    {
        $edu = new CvEducacion();
        $edu->pcd_nombre = $this->textoObligatorio($datos['nombre'] ?? null, 'El nombre del curso o certificación', 150);
        $edu->pcd_institucion = $this->textoObligatorio($datos['institucion'] ?? null, 'La institución', 150);
        $edu->pcd_anio_fin = $this->anio($datos['anio_fin'] ?? null, 'El año');

        $inicio = $datos['anio_inicio'] ?? null;
        $edu->pcd_anio_inicio = ($inicio === null || $inicio === '') ? null : $this->anio($inicio, 'El año de inicio');
        if ($edu->pcd_anio_inicio !== null && $edu->pcd_anio_inicio > $edu->pcd_anio_fin) {
            throw new \RuntimeException('El año de inicio no puede ser posterior al año de fin', 400);
        }

        $edu->pcd_descripcion = $this->textoOpcional($datos['descripcion'] ?? null, 'La descripción', 500);

        return $edu;
    }

    private function validarIdioma(array $datos, int $perfilId, ?int $excluirId): CvIdioma
    {
        $idioma = strtolower(trim((string)($datos['idioma'] ?? '')));
        $nivel = strtolower(trim((string)($datos['nivel'] ?? '')));

        if (!array_key_exists($idioma, CatalogoCv::IDIOMAS)) {
            throw new \RuntimeException('Elige un idioma de la lista', 400);
        }
        if (!array_key_exists($nivel, CatalogoCv::NIVELES)) {
            throw new \RuntimeException('Elige un nivel: Básico, Intermedio, Avanzado o Nativo', 400);
        }
        if ($this->idiomaRepo->existeIdioma($perfilId, $idioma, $excluirId)) {
            throw new \RuntimeException('Ya agregaste ese idioma', 400);
        }

        $registro = new CvIdioma();
        $registro->pci_idioma = $idioma;
        $registro->pci_nivel = $nivel;

        return $registro;
    }

    private function textoObligatorio($valor, string $campo, int $maximo): string
    {
        $texto = is_string($valor) ? trim($valor) : '';
        if ($texto === '') {
            throw new \RuntimeException("{$campo} es obligatorio", 400);
        }
        if (mb_strlen($texto) > $maximo) {
            throw new \RuntimeException("{$campo} no puede superar {$maximo} caracteres", 400);
        }

        return $texto;
    }

    private function textoOpcional($valor, string $campo, int $maximo): ?string
    {
        if ($valor === null) {
            return null;
        }
        if (!is_string($valor)) {
            throw new \RuntimeException("{$campo} debe ser texto", 400);
        }

        $texto = trim($valor);
        if ($texto === '') {
            return null;
        }
        if (mb_strlen($texto) > $maximo) {
            throw new \RuntimeException("{$campo} no puede superar {$maximo} caracteres", 400);
        }

        return $texto;
    }

    /** "YYYY-MM" → "YYYY-MM-01". No admite meses futuros. */
    private function mesAnio($valor, string $campo): string
    {
        $texto = is_string($valor) ? trim($valor) : '';
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $texto, $partes)) {
            throw new \RuntimeException("{$campo} debe tener mes y año válidos", 400);
        }
        if ((int)$partes[1] < CatalogoCv::ANIO_MINIMO) {
            throw new \RuntimeException("{$campo} no puede ser anterior a " . CatalogoCv::ANIO_MINIMO, 400);
        }
        if ($texto > date('Y-m')) {
            throw new \RuntimeException("{$campo} no puede ser una fecha futura", 400);
        }

        return $texto . '-01';
    }

    /** Año entre ANIO_MINIMO y el año actual + 6 (estudios en curso). */
    private function anio($valor, string $campo): int
    {
        $texto = is_scalar($valor) ? trim((string)$valor) : '';
        if (!preg_match('/^\d{4}$/', $texto)) {
            throw new \RuntimeException("{$campo} debe ser un año válido", 400);
        }

        $anio = (int)$texto;
        $maximo = (int)date('Y') + 6;
        if ($anio < CatalogoCv::ANIO_MINIMO || $anio > $maximo) {
            throw new \RuntimeException("{$campo} debe estar entre " . CatalogoCv::ANIO_MINIMO . " y {$maximo}", 400);
        }

        return $anio;
    }
}
