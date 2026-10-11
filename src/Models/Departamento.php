<?php

namespace App\Models;

class Departamento
{
    public ?int $dep_id = null;
    public int $pai_id;
    public string $dep_nombre;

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
            'dep_id' => $this->dep_id,
            'pai_id' => $this->pai_id,
            'dep_nombre' => $this->dep_nombre,
        ];
    }
}
