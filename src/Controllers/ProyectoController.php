<?php

namespace App\Controllers;

use App\Core\Response;
use App\Exceptions\ProyectoException;
use App\Services\ProyectoColaboradorService;
use App\Services\ProyectoCreacionService;
use App\Services\ProyectoInversionService;
use App\Services\ProyectoPostulacionService;
use App\Services\ProyectoMatchService;
use App\Middleware\AutenticacionMiddleware;

class ProyectoController
{
    private ProyectoCreacionService $creacionService;
    private ProyectoPostulacionService $postulacionService;
    private ProyectoMatchService $matchService;
    private ProyectoColaboradorService $colaboradorService;

    public function __construct()
    {
        $this->creacionService = new ProyectoCreacionService();
        $this->postulacionService = new ProyectoPostulacionService();
        $this->matchService = new ProyectoMatchService();
        $this->colaboradorService = new ProyectoColaboradorService();
    }

    public function crear(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $datos = $this->obtenerPayload();

            if (empty($datos)) {
                Response::error('No se recibieron datos del proyecto', 400);
                return;
            }

            $archivoImagen = $_FILES['imagen'] ?? null;

            $resultado = $this->creacionService->crearProyecto(
                $datos,
                $usuarioAutenticado->usu_id,
                $archivoImagen
            );

            Response::exito('Proyecto creado exitosamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function detallePublico(int $proyectoId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $resultado = $this->creacionService->obtenerDetallePublico($proyectoId, $usuarioAutenticado->usu_id);

            Response::exito('Detalle del proyecto obtenido exitosamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function listarTodos(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $proyectos = $this->creacionService->listarTodosLosProyectos($usuarioAutenticado->usu_id);

            Response::exito('Proyectos obtenidos exitosamente', $proyectos);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function listarPorUsuario(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $proyectos = $this->creacionService->obtenerProyectosPorUsuario($usuarioAutenticado->usu_id);

            Response::exito('Proyectos obtenidos exitosamente', $proyectos);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function obtenerPorId(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $proyectoId = $_GET['id'] ?? null;

            if (!$proyectoId || !is_numeric($proyectoId)) {
                Response::error('ID de proyecto no válido', 400);
                return;
            }

            $proyecto = $this->creacionService->obtenerProyectoPorId((int) $proyectoId, $usuarioAutenticado->usu_id);

            Response::exito('Proyecto obtenido exitosamente', $proyecto);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function actualizar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $proyectoId = $_GET['id'] ?? null;

            if (!$proyectoId || !is_numeric($proyectoId)) {
                Response::error('ID de proyecto no válido', 400);
                return;
            }

            $datos = $this->obtenerPayload();

            if (empty($datos)) {
                Response::error('No se recibieron datos para actualizar', 400);
                return;
            }

            $archivoImagen = $_FILES['imagen'] ?? null;

            $resultado = $this->creacionService->actualizarProyecto(
                (int) $proyectoId,
                $datos,
                $usuarioAutenticado->usu_id,
                $archivoImagen
            );

            Response::exito('Proyecto actualizado exitosamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function eliminar(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $proyectoId = $_GET['id'] ?? null;

            if (!$proyectoId || !is_numeric($proyectoId)) {
                Response::error('ID de proyecto no válido', 400);
                return;
            }

            $resultado = $this->creacionService->eliminarProyecto((int) $proyectoId, $usuarioAutenticado->usu_id);

            Response::exito('Proyecto anulado exitosamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function postularse(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($datos) || empty($datos['proyecto_id'])) {
                Response::error('Debe enviar el identificador del proyecto', 400);
                return;
            }

            $resultado = $this->postulacionService->postularseAProyecto($datos, $usuarioAutenticado->usu_id);

            Response::exito('Postulación registrada correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function opcionesColaborador(int $proyectoId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $resultado = $this->colaboradorService->obtenerOpciones($proyectoId, $usuarioAutenticado->usu_id);

            Response::exito('Puestos para colaboradores obtenidos correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function postularColaborador(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($datos['proyecto_id'])) {
                Response::error('Debe enviar el identificador del proyecto', 400);
                return;
            }

            $resultado = $this->colaboradorService->postular($datos, $usuarioAutenticado->usu_id);

            Response::exito('Postulación como colaborador registrada correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function ofrecerInversion(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($datos['proyecto_id'])) {
                Response::error('Debe enviar el identificador del proyecto', 400);
                return;
            }

            $resultado = (new ProyectoInversionService())->ofrecer($datos, (int)$usuarioAutenticado->usu_id);

            Response::exito('Oferta de inversión enviada correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function cambiarEstadoPostulacion(int $postulacionId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($datos['estado'])) {
                Response::error('Debe enviar el campo estado', 400);
                return;
            }

            $resultado = $this->postulacionService->cambiarEstadoPostulacion(
                $postulacionId,
                strtolower(trim($datos['estado'])),
                $usuarioAutenticado->usu_id
            );

            Response::exito('Estado de postulación actualizado correctamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function postulantesDeProyecto(int $proyectoId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $resultado = $this->postulacionService->obtenerPostulantesDeProyecto($proyectoId, $usuarioAutenticado->usu_id);

            Response::exito('Postulantes obtenidos correctamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function misPostulaciones(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $resultado = $this->postulacionService->obtenerMisPostulaciones($usuarioAutenticado->usu_id);

            Response::exito('Postulaciones obtenidas correctamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function constelacion(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $resultado = $this->postulacionService->obtenerConstelacion((int)$usuarioAutenticado->usu_id);

            Response::exito('Constelación obtenida correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function listarPostulaciones(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $filtros = [
                'proyecto_id' => isset($_GET['proyecto_id']) ? (int) $_GET['proyecto_id'] : null,
                'estado' => isset($_GET['estado']) ? (int) $_GET['estado'] : null,
            ];

            $resultado = $this->postulacionService->listarPostulaciones($filtros, $usuarioAutenticado->usu_id);

            Response::exito('Postulaciones obtenidas correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function gestionarPostulacion(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($datos['postulacion_id']) || empty($datos['accion'])) {
                Response::error('Debe enviar postulacion_id y accion', 400);
                return;
            }

            $resultado = $this->postulacionService->gestionarPostulacion($datos, $usuarioAutenticado->usu_id);

            Response::exito('Postulación gestionada correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function habilidadesCompatibles(int $proyectoId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $resultado = $this->matchService->obtenerHabilidadesCompatibles($proyectoId, $usuarioAutenticado->usu_id);

            Response::exito('Habilidades compatibles obtenidas correctamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function actualizarEstadoAccion(int $proyectoId, int $accionId): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();
            $datos = json_decode(file_get_contents('php://input'), true) ?? [];

            if (!isset($datos['estado']) || !in_array((int)$datos['estado'], [0, 1], true)) {
                Response::error('El campo estado debe ser 0 o 1', 400);
                return;
            }

            $resultado = $this->creacionService->actualizarEstadoAccion(
                $proyectoId,
                $accionId,
                (int)$datos['estado'],
                $usuarioAutenticado->usu_id
            );

            Response::exito('Estado de acción actualizado correctamente', $resultado);

        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function listarCompatibles(): void
    {
        try {
            $usuarioAutenticado = AutenticacionMiddleware::validar();

            $filtros = [
                'limite' => isset($_GET['limite']) ? (int) $_GET['limite'] : null,
                'offset' => isset($_GET['offset']) ? (int) $_GET['offset'] : null,
                'pagina' => isset($_GET['pagina']) ? (int) $_GET['pagina'] : null,
            ];

            $resultado = $this->matchService->listarProyectosCompatibles($filtros, $usuarioAutenticado->usu_id);

            Response::exito('Proyectos compatibles obtenidos correctamente', $resultado);
        } catch (ProyectoException $e) {
            Response::error(Response::mensajeSeguro($e), $e->getCode() ?: 400, $e->toArray());
        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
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
        foreach (['perfiles', 'socios', 'acciones', 'puestos'] as $clave) {
            if (isset($datos[$clave]) && is_string($datos[$clave])) {
                $decodificado = json_decode($datos[$clave], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $datos[$clave] = $decodificado;
                }
            }
        }

        if (isset($datos['remoto'])) {
            $datos['remoto'] = filter_var($datos['remoto'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $datos['remoto'];
        }

        return $datos;
    }
}
