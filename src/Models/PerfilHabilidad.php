<?php

namespace App\Models;

class PerfilHabilidad
{
    public ?int $phb_id = null;
    public int $per_id;
    public int $ppf_id;
    public int $hab_id;
    public int $phb_estado = 1;
    public ?int $creado_por = null;
    public ?string $creado_fecha = null;
    public ?int $actualizado_por = null;
    public ?string $actualizado_fecha = null;

    public function __construct(array $datos = [])
    {
        if (!empty($datos)) {
            $this->cargarDatos($datos);
        }
    }

    private function cargarDatos(array $datos): void
    {
        foreach ($datos as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $this->$campo = $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'phb_id' => $this->phb_id,
            'per_id' => $this->per_id,
            'ppf_id' => $this->ppf_id,
            'hab_id' => $this->hab_id,
            'phb_estado' => $this->phb_estado,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }
}
