<?php

namespace App\Services;

use App\Exceptions\DatosInvalidosException;
use App\Models\Perfil;
use App\Models\PerfilPortafolio;
use App\Repositories\PerfilPortafolioRepository;
use App\Repositories\PerfilRepository;
use App\Services\Soporte\ArchivoService;

class PerfilPortafolioService
{
    private const LIMITE_PORTAFOLIOS = 10;

    private PerfilRepository $perfilRepo;
    private PerfilPortafolioRepository $portafolioRepo;
    private ArchivoService $archivoService;
    private string $directorioImagenes = 'uploads/portafolio';

    public function __construct()
    {
        $this->perfilRepo = new PerfilRepository();
        $this->portafolioRepo = new PerfilPortafolioRepository();
        $this->archivoService = new ArchivoService();
    }

    public function listar(int $usuarioId, bool $soloActivos = true): array
    {
        $perfil = $this->obtenerPerfilDeUsuario($usuarioId);
        return $this->portafolioRepo->listarPorPerfil($perfil->per_id, $soloActivos);
    }

    public function crear(array $datos, int $usuarioId, ?array $archivoImagen = null): array
    {
        $perfil = $this->obtenerPerfilDeUsuario($usuarioId);

        $totalActivos = $this->portafolioRepo->contarActivosPorPerfil($perfil->per_id);
        if ($totalActivos >= self::LIMITE_PORTAFOLIOS) {
            throw new DatosInvalidosException('portafolio', '', 'Solo se permiten hasta 10 portafolios activos');
        }

        [$empresa, $puesto, $descripcion] = $this->validarCamposObligatorios($datos);
        $imagen = $this->procesarImagen($datos, $archivoImagen, null);

        $portafolio = new PerfilPortafolio();
        $portafolio->per_id = $perfil->per_id;
        $portafolio->por_empresa = $empresa;
        $portafolio->por_puesto = $puesto;
        $portafolio->por_descripcion = $descripcion;
        $portafolio->por_imagen = $imagen;
        $portafolio->creado_por = $usuarioId;
        $portafolio->por_estado = 1;

        $nuevoId = $this->portafolioRepo->crear($portafolio);
        $portafolio->por_id = $nuevoId;

        return $portafolio->toArray();
    }

    public function actualizar(int $portafolioId, array $datos, int $usuarioId, ?array $archivoImagen = null): array
    {
        $perfil = $this->obtenerPerfilDeUsuario($usuarioId);
        $portafolio = $this->portafolioRepo->obtenerPorId($portafolioId);

        if (!$portafolio || $portafolio->per_id !== $perfil->per_id) {
            throw new DatosInvalidosException('portafolio', (string)$portafolioId, 'Portafolio no encontrado o no pertenece al usuario');
        }

        $this->validarCamposObligatorios($datos, false, $portafolio);

        if (array_key_exists('empresa', $datos)) {
            $portafolio->por_empresa = $this->sanearTexto($datos['empresa'], 'empresa', 150);
        }
        if (array_key_exists('puesto', $datos)) {
            $portafolio->por_puesto = $this->sanearTexto($datos['puesto'], 'puesto', 150);
        }
        if (array_key_exists('descripcion', $datos)) {
            $portafolio->por_descripcion = $this->sanearTexto($datos['descripcion'], 'descripcion');
        }

        $estadoSolicitado = null;
        if (array_key_exists('estado', $datos)) {
            $estadoSolicitado = $this->valorBool($datos['estado']) ? 1 : 0;
            if ($estadoSolicitado === 1 && $portafolio->por_estado === 0) {
                $totalActivos = $this->portafolioRepo->contarActivosPorPerfil($perfil->per_id);
                if ($totalActivos >= self::LIMITE_PORTAFOLIOS) {
                    throw new DatosInvalidosException('portafolio', '', 'Solo se permiten hasta 10 portafolios activos');
                }
            }
            $portafolio->por_estado = $estadoSolicitado;
        }

        $portafolio->por_imagen = $this->procesarImagen($datos, $archivoImagen, $portafolio->por_imagen);
        $portafolio->actualizado_por = $usuarioId;

        $this->portafolioRepo->actualizar($portafolio);

        return $portafolio->toArray();
    }

    public function obtenerPublico(int $usuarioId, int $portafolioId): array
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil) {
            throw new DatosInvalidosException('usuario', (string)$usuarioId, 'Usuario no encontrado');
        }

        $portafolio = $this->portafolioRepo->obtenerPorId($portafolioId);

        if (!$portafolio || $portafolio->per_id !== $perfil->per_id || $portafolio->por_estado !== 1) {
            throw new DatosInvalidosException('portafolio', (string)$portafolioId, 'Portafolio no encontrado');
        }

        return $portafolio->toArray();
    }

    public function obtener(int $portafolioId, int $usuarioId): array
    {
        $perfil = $this->obtenerPerfilDeUsuario($usuarioId);
        $portafolio = $this->portafolioRepo->obtenerPorId($portafolioId);

        if (!$portafolio || $portafolio->per_id !== $perfil->per_id) {
            throw new DatosInvalidosException('portafolio', (string)$portafolioId, 'Portafolio no encontrado o no pertenece al usuario');
        }

        return $portafolio->toArray();
    }

    public function eliminar(int $portafolioId, int $usuarioId): void
    {
        $perfil = $this->obtenerPerfilDeUsuario($usuarioId);
        $portafolio = $this->portafolioRepo->obtenerPorId($portafolioId);

        if (!$portafolio || $portafolio->per_id !== $perfil->per_id) {
            throw new DatosInvalidosException('portafolio', (string)$portafolioId, 'Portafolio no encontrado o no pertenece al usuario');
        }

        $this->portafolioRepo->desactivar($portafolioId, $usuarioId);
    }

    private function obtenerPerfilDeUsuario(int $usuarioId): Perfil
    {
        $perfil = $this->perfilRepo->obtenerPorUsuario($usuarioId);
        if (!$perfil) {
            throw new DatosInvalidosException('perfil', (string)$usuarioId, 'Debe crear su perfil antes de administrar portafolios');
        }
        return $perfil;
    }

    private function validarCamposObligatorios(array $datos, bool $requiereTodos = true, ?PerfilPortafolio $actual = null): array
    {
        $empresa = $datos['empresa'] ?? ($requiereTodos ? null : ($actual ? $actual->por_empresa : null));
        $puesto = $datos['puesto'] ?? ($requiereTodos ? null : ($actual ? $actual->por_puesto : null));
        $descripcion = $datos['descripcion'] ?? ($requiereTodos ? null : ($actual ? $actual->por_descripcion : null));

        if ($requiereTodos) {
            if ($empresa === null || $puesto === null || $descripcion === null) {
                throw new DatosInvalidosException('portafolio', '', 'empresa, puesto y descripción son obligatorios');
            }
        }

        if ($empresa !== null) {
            $empresa = $this->sanearTexto($empresa, 'empresa', 150);
        }
        if ($puesto !== null) {
            $puesto = $this->sanearTexto($puesto, 'puesto', 150);
        }
        if ($descripcion !== null) {
            $descripcion = $this->sanearTexto($descripcion, 'descripcion');
        }

        return [$empresa, $puesto, $descripcion];
    }

    private function sanearTexto($valor, string $campo, int $max = 65535): string
    {
        if (is_numeric($valor)) {
            $valor = (string)$valor;
        }
        if (!is_string($valor)) {
            throw new DatosInvalidosException($campo, '', 'El campo debe ser texto');
        }
        $valor = trim($valor);
        if ($valor === '') {
            throw new DatosInvalidosException($campo, '', 'El campo no puede estar vacío');
        }
        if (mb_strlen($valor) > $max) {
            throw new DatosInvalidosException($campo, '', sprintf('El campo no puede exceder %d caracteres', $max));
        }
        return $valor;
    }

    private function procesarImagen(array $datos, ?array $archivoImagen, ?string $imagenActual): ?string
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
        if ($imagenBase64 !== null) {
            return $this->archivoService->guardarImagenBase64(
                $imagenBase64,
                $this->directorioImagenes,
                ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                5 * 1024 * 1024,
                $imagenActual
            );
        }

        return $imagenActual;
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
