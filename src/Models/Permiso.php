<?php

namespace App\Models;

class Permiso
{
    public ?int $per_id = null;
    public string $per_codigo;
    public ?string $per_descripcion = null;
    public int $per_estado = 1;

    public function __construct(array $datos = [])
    {
        if (!empty($datos)) {
            foreach ($datos as $campo => $valor) {
                if (property_exists($this, $campo)) {
                    $this->$campo = $valor;
                }
            }
        }
    }

    public function toArray(): array
    {
        return [
            'per_id' => $this->per_id,
            'per_codigo' => $this->per_codigo,
            'per_descripcion' => $this->per_descripcion
        ];
    }
}
