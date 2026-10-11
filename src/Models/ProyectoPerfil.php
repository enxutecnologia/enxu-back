<?php

namespace App\Models;

class ProyectoPerfil
{
    public ?int $prp_id = null;
    public int $pro_id;
    public int $ppf_id;
    public int $prp_cupos = 1;
    public int $prp_cupos_ocupados = 0;
    public int $prp_estado = 1;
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
            'prp_id' => $this->prp_id,
            'pro_id' => $this->pro_id,
            'ppf_id' => $this->ppf_id,
            'prp_cupos' => $this->prp_cupos,
            'prp_cupos_ocupados' => $this->prp_cupos_ocupados,
            'prp_estado' => $this->prp_estado,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }
}
