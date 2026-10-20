<?php

namespace App\Controllers;

use App\Core\Response;
use App\Repositories\ModeracionRepository;
use App\Services\PerfilResumenService;
use App\Services\PerfilService;
use App\Middleware\AutenticacionMiddleware;

class PerfilController
{
    private PerfilService $perfilService;
    private PerfilResumenService $perfilResumenService;

    public function __construct()
    {
        $this->perfilService = new PerfilService();
        $this->perfilResumenService = new PerfilResumenService();
    }

    public function guardar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $datos = $this->obtenerPayload();

            $archivoImagen = $_FILES['imagen'] ?? null;

            $resultado = $this->perfilService->guardarOActualizar(
                $usuarioAutenticado->usu_id,
                $datos,
                $archivoImagen
            );

            $mensaje = $resultado['accion'] === 'creado' 
                ? 'Perfil creado exitosamente' 
                : 'Perfil actualizado exitosamente';

            Response::exito($mensaje, $resultado['perfil']);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function perfilPublico(int $usuarioId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            // Si existe un bloqueo en cualquier dirección, el perfil no es visible
            if ((new ModeracionRepository())->existeBloqueoEntre((int)$usuarioAutenticado->usu_id, $usuarioId)) {
                Response::error('Perfil no disponible', 404);
                return;
            }

            $resumen = $this->perfilResumenService->obtenerResumen($usuarioId, false);

            // Solo devuelve datos públicos, sin conexiones privadas ni datos de contacto
            unset($resumen['conexiones']);
            unset($resumen['usuario']['email'], $resumen['completitud']);

            // El perfil de inversionista solo se muestra a otros si está activo
            if (empty($resumen['inversionista']['activo'])) {
                $resumen['inversionista'] = null;
            }

            Response::exito('Perfil obtenido correctamente', $resumen);

        } catch (\RuntimeException $e) {
            $httpCode = is_int($e->getCode()) && $e->getCode() >= 100 && $e->getCode() < 600
                ? $e->getCode() : 400;
            Response::error(Response::mensajeSeguro($e), $httpCode);
        } catch (\Throwable $e) {
            Response::error('Error al obtener el perfil', 500);
        }
    }

    public function resumen(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $resumen = $this->perfilResumenService->obtenerResumen($usuarioAutenticado->usu_id);

            Response::exito('Resumen de perfil obtenido correctamente', $resumen);
        } catch (\RuntimeException $e) {
            $httpCode = is_int($e->getCode()) && $e->getCode() >= 100 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error(Response::mensajeSeguro($e), $httpCode);
        } catch (\Throwable $e) {
            Response::error('Error al obtener el resumen del perfil', 500);
        }
    }

    private function obtenerPayload(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (is_string($contentType) && str_contains($contentType, 'multipart/form-data')) {
            return $this->normalizarMultipart($_POST ?? []);
        }

        $datos = json_decode(file_get_contents('php://input'), true);
        return is_array($datos) ? $datos : [];
    }

    private function normalizarMultipart(array $datos): array
    {
        $booleanos = ['per_remoto', 'per_disponibilidad', 'eliminar_imagen'];
        foreach ($booleanos as $campo) {
            if (isset($datos[$campo])) {
                $valor = filter_var($datos[$campo], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $datos[$campo] = $valor ?? $datos[$campo];
            }
        }

        $enteros = ['ppf_id', 'ciu_id'];
        foreach ($enteros as $campo) {
            if (isset($datos[$campo])) {
                $datos[$campo] = is_numeric($datos[$campo]) ? (int) $datos[$campo] : $datos[$campo];
            }
        }

        return $datos;
    }
}
