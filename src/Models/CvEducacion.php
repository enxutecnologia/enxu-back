<?php

namespace App\Models;

/**
 * Educación complementaria del CV (tabla perfil_cv_educacion).
 */
class CvEducacion
{
    public ?int $pcd_id = null;
    public int $per_id;
    public string $pcd_nombre = '';
    public string $pcd_institucion = '';
    public ?int $pcd_anio_inicio = null;
    public int $pcd_anio_fin = 0;
    public ?string $pcd_descripcion = null;

    public function __construct(array $datos = [])
    {
        foreach ($datos as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $esAnio = in_array($campo, ['pcd_id', 'per_id', 'pcd_anio_inicio', 'pcd_anio_fin'], true);
                $this->$campo = $esAnio && $valor !== null ? (int)$valor : $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->pcd_id,
            'nombre' => $this->pcd_nombre,
            'institucion' => $this->pcd_institucion,
            'anio_inicio' => $this->pcd_anio_inicio,
            'anio_fin' => $this->pcd_anio_fin,
            'descripcion' => $this->pcd_descripcion,
        ];
    }
}
