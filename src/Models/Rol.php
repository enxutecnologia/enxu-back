<?php

namespace App\Models;

class Rol
{
    public ?int $rol_id = null;
    public string $rol_nombre;
    public ?string $rol_descripcion = null;
    public int $rol_estado = 1;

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
            'rol_id' => $this->rol_id,
            'rol_nombre' => $this->rol_nombre,
            'rol_descripcion' => $this->rol_descripcion
        ];
    }
}
