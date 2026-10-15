<?php

namespace App\Models;

/**
 * Experiencia laboral del CV (tabla perfil_cv_experiencia).
 * Las fechas se guardan como el día 1 del mes y se exponen como "YYYY-MM".
 */
class CvExperiencia
{
    public ?int $pce_id = null;
    public int $per_id;
    public string $pce_cargo = '';
    public string $pce_empresa = '';
    public string $pce_fecha_inicio = '';
    public ?string $pce_fecha_fin = null;
    public bool $pce_actual = false;
    public ?string $pce_funciones = null;
    public ?string $pce_logros = null;

    public function __construct(array $datos = [])
    {
        foreach ($datos as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $this->$campo = $valor;
            }
        }
        if (isset($datos['pce_actual'])) {
            $this->pce_actual = (bool)$datos['pce_actual'];
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->pce_id,
            'cargo' => $this->pce_cargo,
            'empresa' => $this->pce_empresa,
            'fecha_inicio' => substr($this->pce_fecha_inicio, 0, 7),
            'fecha_fin' => $this->pce_fecha_fin ? substr($this->pce_fecha_fin, 0, 7) : null,
            'actual' => $this->pce_actual,
            'funciones' => $this->pce_funciones,
            'logros' => $this->pce_logros,
        ];
    }
}
