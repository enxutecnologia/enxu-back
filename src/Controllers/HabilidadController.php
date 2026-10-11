<?php

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\AutenticacionMiddleware;
use App\Models\Habilidad;
use App\Repositories\HabilidadRepository;

class HabilidadController
{
    private HabilidadRepository $habilidadRepo;

    public function __construct()
    {
        $this->habilidadRepo = new HabilidadRepository();
    }

    public function listarTodas(): void
    {
        try {
            AutenticacionMiddleware::validar();

            $habilidades = $this->habilidadRepo->listarTodas();

            // Agrupar por categoría
            $agrupadas = [];
            foreach ($habilidades as $hab) {
                $categoria = $hab['hab_categoria'] ?? 'General';
                $agrupadas[$categoria][] = [
                    'hab_id'     => (int)$hab['hab_id'],
                    'hab_nombre' => $hab['hab_nombre'],
                ];
            }

            Response::exito('Habilidades obtenidas correctamente', [
                'total'      => count($habilidades),
                'habilidades' => $agrupadas,
            ]);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }

    public function crear(): void
    {
        try {
            $usuario = AutenticacionMiddleware::validar();
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];

            $nombre    = trim($payload['hab_nombre'] ?? '');
            $categoria = trim($payload['hab_categoria'] ?? '');

            if ($nombre === '') {
                Response::error('El campo hab_nombre es requerido', 400);
                return;
            }

            $habilidad              = new Habilidad();
            $habilidad->hab_nombre  = $nombre;
            $habilidad->hab_categoria = $categoria !== '' ? $categoria : null;
            $habilidad->creado_por  = $usuario->usu_id;

            $id = $this->habilidadRepo->crear($habilidad);

            Response::exito('Habilidad creada correctamente', [
                'hab_id'       => $id,
                'hab_nombre'   => $habilidad->hab_nombre,
                'hab_categoria' => $habilidad->hab_categoria,
            ], 201);

        } catch (\Exception $e) {
            Response::error(Response::mensajeSeguro($e), 400);
        }
    }
}
