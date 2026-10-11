<?php

namespace App\Models;

class Ciudad
{
    public ?int $ciu_id = null;
    public int $dep_id;
    public string $ciu_nombre;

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
            'ciu_id' => $this->ciu_id,
            'dep_id' => $this->dep_id,
            'ciu_nombre' => $this->ciu_nombre,
        ];
    }
}
