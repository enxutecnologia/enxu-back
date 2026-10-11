<?php

namespace App\Models;

class Pais
{
    public ?int $pai_id = null;
    public string $pai_nombre;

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
            'pai_id' => $this->pai_id,
            'pai_nombre' => $this->pai_nombre,
        ];
    }
}
