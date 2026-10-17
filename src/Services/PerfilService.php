<?php

namespace App\Services;

use App\Core\CatalogoMatch;
use App\Models\Perfil;
use App\Repositories\PerfilProfesionalRepository;
use App\Repositories\PerfilRepository;
use App\Services\Soporte\ArchivoService;
use Exception;

class PerfilService
{
    private PerfilRepository $perfilRepo;
    private PerfilProfesionalRepository $perfilProfesionalRepo;
    private ArchivoService $archivoService;
    private string $directorioImagenes = 'uploads/perfil';

    public function __construct()
    {
        $this->perfilRepo = new PerfilRepository();
        $this->perfilProfesionalRepo = new PerfilProfesionalRepository();
        $this->archivoService = new ArchivoService();
    }

    public function guardarOActualizar(int $usuarioId, array $datos, ?array $archivoImagen = null): array
    {
        if (isset($datos['ppf_id']) && !$this->perfilProfesionalRepo->existePorId((int)$datos['ppf_id'])) {
            throw new Exception('El perfil profesional seleccionado no existe');
        }

        if (array_key_exists('per_genero', $datos)) {
            $datos['per_genero'] = $this->normalizarGenero($datos['per_genero']);
        }

        $perfilExistente = $this->perfilRepo->obtenerPorUsuario($usuarioId);

        if ($perfilExistente) {
            $perfilExistente->per_nombres = $datos['per_nombres'] ?? $perfilExistente->per_nombres;
            $perfilExistente->per_ape_paterno = $datos['per_ape_paterno'] ?? $perfilExistente->per_ape_paterno;
            $perfilExistente->per_ape_materno = $datos['per_ape_materno'] ?? $perfilExistente->per_ape_materno;
            $perfilExistente->per_genero = $datos['per_genero'] ?? $perfilExistente->per_genero;
            $perfilExistente->per_empresa = $datos['per_empresa'] ?? $perfilExistente->per_empresa;
            $perfilExistente->ppf_id = $datos['ppf_id'] ?? $perfilExistente->ppf_id;
            $perfilExistente->per_idioma = $datos['per_idioma'] ?? $perfilExistente->per_idioma;
            $perfilExistente->per_tema = $datos['per_tema'] ?? $perfilExistente->per_tema;
            $perfilExistente->per_titulo = $datos['per_titulo'] ?? $perfilExistente->per_titulo;
            $perfilExistente->per_descripcion = $datos['per_descripcion'] ?? $perfilExistente->per_descripcion;
            $perfilExistente->per_imagen = $this->procesarImagenPerfil($datos, $archivoImagen, $perfilExistente->per_imagen);
            $perfilExistente->per_remoto = $datos['per_remoto'] ?? $perfilExistente->per_remoto;
            $perfilExistente->per_disponibilidad = $datos['per_disponibilidad'] ?? $perfilExistente->per_disponibilidad;
            $perfilExistente->ciu_id = $datos['ciu_id'] ?? $perfilExistente->ciu_id;
            $this->aplicarSenalesMatch($perfilExistente, $datos);

            $this->perfilRepo->actualizar($perfilExistente);

            return [
                'perfil' => $perfilExistente->toArray(),
                'accion' => 'actualizado'
            ];
        } else {
            $perfil = new Perfil();
            $perfil->usu_id = $usuarioId;
            $perfil->per_nombres = $datos['per_nombres'] ?? null;
            $perfil->per_ape_paterno = $datos['per_ape_paterno'] ?? null;
            $perfil->per_ape_materno = $datos['per_ape_materno'] ?? null;
            $perfil->per_genero = $datos['per_genero'] ?? null;
            $perfil->per_empresa = $datos['per_empresa'] ?? null;
            $perfil->ppf_id = $datos['ppf_id'] ?? null;
            $perfil->per_idioma = $datos['per_idioma'] ?? 'es';
            $perfil->per_tema = $datos['per_tema'] ?? 'claro';
            $perfil->per_titulo = $datos['per_titulo'] ?? null;
            $perfil->per_descripcion = $datos['per_descripcion'] ?? null;
            $perfil->per_imagen = $this->procesarImagenPerfil($datos, $archivoImagen, null);
            $perfil->per_remoto = $datos['per_remoto'] ?? null;
            $perfil->per_disponibilidad = $datos['per_disponibilidad'] ?? null;
            $perfil->ciu_id = $datos['ciu_id'] ?? null;
            $this->aplicarSenalesMatch($perfil, $datos);

            $perfilId = $this->perfilRepo->crear($perfil);
            $perfil->per_id = $perfilId;

            return [
                'perfil' => $perfil->toArray(),
                'accion' => 'creado'
            ];
        }
    }

    /**
     * Objetivo, sectores, horas disponibles, LinkedIn y Computrabajo: solo se modifican si vienen en la petición.
     */
    private function aplicarSenalesMatch(Perfil $perfil, array $datos): void
    {
        if (array_key_exists('per_objetivo', $datos)) {
            $perfil->per_objetivo = CatalogoMatch::valor($datos['per_objetivo'], CatalogoMatch::OBJETIVOS, 'objetivo');
        }

        if (array_key_exists('per_sectores', $datos)) {
            $perfil->per_sectores = CatalogoMatch::lista($datos['per_sectores'], CatalogoMatch::SECTORES, 'sectores', 3);
        }

        if (array_key_exists('per_horas_semana', $datos)) {
            $horas = $datos['per_horas_semana'];
            if ($horas === null || $horas === '') {
                $perfil->per_horas_semana = null;
            } else {
                $horas = (int)$horas;
                if ($horas < 1 || $horas > 80) {
                    throw new \InvalidArgumentException('Las horas por semana deben estar entre 1 y 80');
                }
                $perfil->per_horas_semana = $horas;
            }
        }

        $cambiaEnlaces = array_key_exists('per_linkedin', $datos) || array_key_exists('per_computrabajo', $datos);

        if (array_key_exists('per_linkedin', $datos)) {
            $perfil->per_linkedin = CatalogoMatch::urlLinkedin($datos['per_linkedin']);
        }

        if (array_key_exists('per_computrabajo', $datos)) {
            $perfil->per_computrabajo = CatalogoMatch::urlComputrabajo($datos['per_computrabajo']);
        }

        // Al guardar enlaces profesionales debe quedar al menos uno (LinkedIn o Computrabajo)
        if ($cambiaEnlaces && $perfil->per_linkedin === null && $perfil->per_computrabajo === null) {
            throw new \InvalidArgumentException('Agrega tu enlace de LinkedIn o de Computrabajo');
        }
    }

    private function normalizarGenero($genero): ?string
    {
        if ($genero === null || trim((string)$genero) === '') {
            return null;
        }

        // Acepta también el texto completo que envían versiones antiguas de la app
        $equivalencias = [
            'M' => 'M', 'MASCULINO' => 'M',
            'F' => 'F', 'FEMENINO' => 'F',
            'O' => 'O', 'OTRO' => 'O',
        ];

        $clave = strtoupper(trim((string)$genero));
        if (!isset($equivalencias[$clave])) {
            throw new Exception('Género no válido. Valores permitidos: M, F, O');
        }

        return $equivalencias[$clave];
    }

    private function procesarImagenPerfil(array $datos, ?array $archivoImagen, ?string $imagenActual): ?string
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
