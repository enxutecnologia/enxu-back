<?php

namespace App\Models;

class PerfilPortafolio
{
    public ?int $por_id = null;
    public int $per_id;
    public ?string $por_imagen = null;
    public string $por_empresa;
    public string $por_puesto;
    public string $por_descripcion;
    public int $por_estado = 1;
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

        if (isset($datos['por_estado'])) {
            $this->por_estado = (int)$datos['por_estado'];
        }
    }

    public function toArray(): array
    {
        return [
            'por_id' => $this->por_id,
            'per_id' => $this->per_id,
            'por_imagen' => $this->por_imagen,
            'por_empresa' => $this->por_empresa,
            'por_puesto' => $this->por_puesto,
            'por_descripcion' => $this->por_descripcion,
            'por_estado' => $this->por_estado,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha,
        ];
    }
}
