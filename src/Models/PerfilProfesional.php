<?php

namespace App\Models;

class PerfilProfesional
{
    public ?int $ppf_id = null;
    public string $ppf_nombre;
    public ?string $ppf_descripcion = null;
    public ?string $ppf_categoria = null;
    public int $ppf_estado = 1;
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
            'ppf_id' => $this->ppf_id,
            'ppf_nombre' => $this->ppf_nombre,
            'ppf_descripcion' => $this->ppf_descripcion,
            'ppf_categoria' => $this->ppf_categoria,
            'ppf_estado' => $this->ppf_estado,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }
}
