<?php

namespace App\Models;

class Habilidad
{
    public ?int $hab_id = null;
    public string $hab_nombre;
    public ?string $hab_categoria = null;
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
            'hab_id' => $this->hab_id,
            'hab_nombre' => $this->hab_nombre,
            'hab_categoria' => $this->hab_categoria,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }
}
