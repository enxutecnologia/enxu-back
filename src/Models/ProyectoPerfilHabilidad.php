<?php

namespace App\Models;

class ProyectoPerfilHabilidad
{
    public ?int $pph_id = null;
    public int $prp_id;
    public int $hab_id;
    public int $pph_estado = 1;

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
            'pph_id' => $this->pph_id,
            'prp_id' => $this->prp_id,
            'hab_id' => $this->hab_id,
            'pph_estado' => $this->pph_estado
        ];
    }
}
