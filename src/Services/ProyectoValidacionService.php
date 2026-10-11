<?php

namespace App\Services;

use App\Exceptions\{
    CiudadNoEncontradaException,
    CupoInvalidoException,
    DatosInvalidosException,
    PerfilProfesionalRequeridoException,
    SocioInvalidoException,
    TituloDuplicadoException,
    UsuarioInactivoException
};
use App\Repositories\{
    HabilidadRepository,
    PerfilProfesionalRepository,
    PerfilRepository,
    ProyectoRepository,
    UsuarioRepository
};

class ProyectoValidacionService
{
    private ProyectoRepository $proyectoRepo;
    private UsuarioRepository $usuarioRepo;
    private PerfilProfesionalRepository $perfilProfesionalRepo;
    private HabilidadRepository $habilidadRepo;
    private PerfilRepository $perfilRepo;

    public function __construct()
    {
        $this->proyectoRepo = new ProyectoRepository();
        $this->usuarioRepo = new UsuarioRepository();
        $this->perfilProfesionalRepo = new PerfilProfesionalRepository();
        $this->habilidadRepo = new HabilidadRepository();
        $this->perfilRepo = new PerfilRepository();
    }

    public function validarUsuario(int $usuarioId): void
    {
        $usuario = $this->usuarioRepo->buscarPorId($usuarioId);
        
        if (!$usuario) {
            throw new DatosInvalidosException('usuario_id', (string)$usuarioId, 'El usuario no existe');
        }
        
        if ($usuario->usu_estado !== 1) {
            throw new UsuarioInactivoException($usuarioId);
        }
    }

    public function validarDatosBasicos(array $datos): void
    {
        if (empty($datos['titulo'])) {
            throw new DatosInvalidosException('titulo', '', 'El título es requerido');
        }
        
        if (empty($datos['descripcion'])) {
            throw new DatosInvalidosException('descripcion', '', 'La descripción es requerida');
        }
    }

    public function normalizarInversion($valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_numeric($valor)) {
            $valor = (string)$valor;
        }

        if (!is_string($valor)) {
            throw new DatosInvalidosException('inversion', '', 'El valor de inversión debe ser texto');
        }

        $valor = trim($valor);

        if ($valor === '') {
            return null;
        }

        if (mb_strlen($valor) > 255) {
            throw new DatosInvalidosException('inversion', $valor, 'La inversión no puede exceder 255 caracteres');
        }

        return $valor;
    }

    public function validarAcciones($acciones): array
    {
        if ($acciones === null) {
            return [];
        }

        if (!is_array($acciones)) {
            throw new DatosInvalidosException('acciones', '', 'El campo acciones debe ser un arreglo');
        }

        $descripciones = [];
        foreach ($acciones as $indice => $accion) {
            if (is_string($accion)) {
                $descripcion = trim($accion);
            } elseif (is_array($accion) && array_key_exists('descripcion', $accion)) {
                $descripcion = trim((string) $accion['descripcion']);
            } else {
                throw new DatosInvalidosException('acciones', (string)$indice, 'Cada acción debe incluir la descripción');
            }

            if ($descripcion === '') {
                throw new DatosInvalidosException('acciones', (string)$indice, 'La descripción de la acción no puede estar vacía');
            }

            if (mb_strlen($descripcion) > 255) {
                throw new DatosInvalidosException('acciones', (string)$indice, 'La descripción de la acción no puede exceder 255 caracteres');
            }

            $descripciones[] = $descripcion;
        }

        return $descripciones;
    }

    public function validarReglasNegocio(array $datos, int $usuarioId): void
    {
        $titulo = trim($datos['titulo']);
        
        if ($this->proyectoRepo->tituloExisteParaUsuario($titulo, $usuarioId)) {
            throw new TituloDuplicadoException($titulo, $usuarioId);
        }
        
        if (isset($datos['ciudad_id']) && !empty($datos['ciudad_id'])) {
            $ciudadId = (int) $datos['ciudad_id'];
            if (!$this->proyectoRepo->ciudadExiste($ciudadId)) {
                throw new CiudadNoEncontradaException($ciudadId);
            }
        }
    }

    public function validarPerfilesProyecto(array $perfiles): array
    {
        if (empty($perfiles) || !is_array($perfiles)) {
            throw new CupoInvalidoException('Debes definir al menos un perfil profesional para el proyecto');
        }

        $resultado = [];

        foreach ($perfiles as $indice => $perfil) {
            if (!is_array($perfil)) {
                throw new CupoInvalidoException('Formato inválido en perfiles', ['indice' => $indice]);
            }

            $ppfId = isset($perfil['ppf_id']) ? (int)$perfil['ppf_id'] : null;
            $cupos = isset($perfil['cupos']) ? (int)$perfil['cupos'] : 0;
            $habilidades = $perfil['habilidades_requeridas'] ?? [];

            if (!$ppfId) {
                throw new CupoInvalidoException('ppf_id es requerido', ['indice' => $indice]);
            }

            if (isset($resultado[$ppfId])) {
                throw new CupoInvalidoException('No se puede repetir el mismo perfil profesional', ['ppf_id' => $ppfId]);
            }

            if (!$this->perfilProfesionalRepo->existePorId($ppfId)) {
                throw new PerfilProfesionalRequeridoException($ppfId);
            }

            if ($cupos <= 0) {
                throw new CupoInvalidoException('Los cupos deben ser mayores a 0', ['ppf_id' => $ppfId]);
            }

            if (!is_array($habilidades) || empty($habilidades)) {
                throw new CupoInvalidoException('Cada perfil debe tener al menos una habilidad requerida', ['ppf_id' => $ppfId]);
            }

            $habilidades = array_unique(array_map('intval', $habilidades));
            $habilidadesEncontradas = $this->habilidadRepo->buscarPorIds($habilidades);
            if (count($habilidadesEncontradas) !== count($habilidades)) {
                throw new CupoInvalidoException('Algunas habilidades no existen', ['ppf_id' => $ppfId]);
            }

            $detalleHabilidades = array_map(fn($hab) => $hab->toArray(), $habilidadesEncontradas);

            $resultado[$ppfId] = [
                'ppf_id' => $ppfId,
                'cupos' => $cupos,
                'habilidades' => array_map(fn($hab) => $hab->hab_id, $habilidadesEncontradas),
                'habilidades_detalle' => $detalleHabilidades
            ];
        }

        return $resultado;
    }

    public function validarSocios(array $socios, array $perfilesConfigurados): array
    {
        if (empty($socios)) {
            return [];
        }

        $resultado = [];
        $usuariosProcesados = [];

        foreach ($socios as $indice => $socio) {
            if (!is_array($socio)) {
                throw new SocioInvalidoException(0, 'Formato inválido', ['indice' => $indice]);
            }

            $usuarioId = isset($socio['usu_id']) ? (int)$socio['usu_id'] : null;
            $habilidadId = isset($socio['hab_id']) ? (int)$socio['hab_id'] : null;

            if (!$usuarioId) {
                throw new SocioInvalidoException(0, 'El campo usu_id es requerido', ['indice' => $indice]);
            }

            if ($habilidadId === null) {
                throw new SocioInvalidoException($usuarioId, 'Debe indicar la habilidad que cubrirá en el proyecto');
            }

            if (isset($usuariosProcesados[$usuarioId])) {
                throw new SocioInvalidoException($usuarioId, 'El socio está duplicado en la petición');
            }

            $perfilUsuario = $this->perfilRepo->obtenerPorUsuario($usuarioId);
            if (!$perfilUsuario || !$perfilUsuario->ppf_id) {
                throw new SocioInvalidoException($usuarioId, 'El usuario no tiene un perfil profesional configurado');
            }

            $ppfId = (int)$perfilUsuario->ppf_id;

            if (!isset($perfilesConfigurados[$ppfId])) {
                throw new SocioInvalidoException($usuarioId, 'El perfil del socio no está contemplado en el proyecto', ['ppf_id' => $ppfId]);
            }

            if (!in_array($habilidadId, $perfilesConfigurados[$ppfId]['habilidades'], true)) {
                throw new SocioInvalidoException($usuarioId, 'La habilidad seleccionada no coincide con los requisitos del perfil', ['hab_id' => $habilidadId]);
            }

            $usuariosProcesados[$usuarioId] = true;
            $resultado[] = [
                'usu_id' => $usuarioId,
                'hab_id' => $habilidadId,
                'ppf_id' => $ppfId
            ];
        }

        return $resultado;
    }
}
