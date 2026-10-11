<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Services\PerfilPortafolioService;

class PerfilPortafolioController
{
    private PerfilPortafolioService $portafolioService;

    public function __construct()
    {
        $this->portafolioService = new PerfilPortafolioService();
    }

    public function listar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $incluirInactivos = isset($_GET['incluir_inactivos'])
                ? filter_var($_GET['incluir_inactivos'], FILTER_VALIDATE_BOOLEAN)
                : false;

            $portafolios = $this->portafolioService->listar($usuarioAutenticado->usu_id, !$incluirInactivos);

            Response::exito('Portafolios obtenidos correctamente', $portafolios);
        } catch (\Throwable $e) {
            $codigo = $e->getCode();
            if (!is_int($codigo) || $codigo < 100 || $codigo >= 600) {
                $codigo = 400;
            }
            Response::error(Response::mensajeSeguro($e), $codigo);
        }
    }

    public function crear(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = $this->obtenerPayload();
            $archivoImagen = $_FILES['imagen'] ?? null;

            $portafolio = $this->portafolioService->crear($datos, $usuarioAutenticado->usu_id, $archivoImagen);

            Response::exito('Portafolio creado exitosamente', $portafolio, 201);
        } catch (\Throwable $e) {
            $codigo = $e->getCode();
            if (!is_int($codigo) || $codigo < 100 || $codigo >= 600) {
                $codigo = 400;
            }
            Response::error(Response::mensajeSeguro($e), $codigo);
        }
    }

    public function detallePublico(int $usuarioId, int $portafolioId): void
    {
        try {
            $resultado = $this->portafolioService->obtenerPublico($usuarioId, $portafolioId);
            Response::exito('Portafolio obtenido correctamente', $resultado);
        } catch (\Throwable $e) {
            $codigo = $e->getCode();
            if (!is_int($codigo) || $codigo < 100 || $codigo >= 600) {
                $codigo = 400;
            }
            Response::error(Response::mensajeSeguro($e), $codigo);
        }
    }

    public function detalle(int $portafolioId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $resultado = $this->portafolioService->obtener($portafolioId, $usuarioAutenticado->usu_id);

            Response::exito('Portafolio obtenido correctamente', $resultado);
        } catch (\Throwable $e) {
            $codigo = $e->getCode();
            if (!is_int($codigo) || $codigo < 100 || $codigo >= 600) {
                $codigo = 400;
            }
            Response::error(Response::mensajeSeguro($e), $codigo);
        }
    }

    public function actualizar(int $portafolioId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = $this->obtenerPayload();
            $archivoImagen = $_FILES['imagen'] ?? null;

            $resultado = $this->portafolioService->actualizar($portafolioId, $datos, $usuarioAutenticado->usu_id, $archivoImagen);

            Response::exito('Portafolio actualizado exitosamente', $resultado);
        } catch (\Throwable $e) {
            $codigo = $e->getCode();
            if (!is_int($codigo) || $codigo < 100 || $codigo >= 600) {
                $codigo = 400;
            }
            Response::error(Response::mensajeSeguro($e), $codigo);
        }
    }

    public function eliminar(int $portafolioId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $this->portafolioService->eliminar($portafolioId, $usuarioAutenticado->usu_id);

            Response::exito('Portafolio eliminado correctamente');
        } catch (\Throwable $e) {
            $codigo = $e->getCode();
            if (!is_int($codigo) || $codigo < 100 || $codigo >= 600) {
                $codigo = 400;
            }
            Response::error(Response::mensajeSeguro($e), $codigo);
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
        if (isset($datos['estado'])) {
            $datos['estado'] = filter_var($datos['estado'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $datos['estado'];
        }

        return $datos;
    }
}
