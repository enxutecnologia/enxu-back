<?php

namespace App\Models;

class ProyectoPuesto
{
    public ?int $ppu_id = null;
    public int $pro_id;
    public string $ppu_nombre;
    public ?string $ppu_descripcion = null;
    public ?string $ppu_compromiso = null;
    public int $ppu_cupos = 1;
    public int $ppu_cupos_ocupados = 0;
    public int $ppu_estado = 1;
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
        $enteros = ['ppu_id', 'pro_id', 'ppu_cupos', 'ppu_cupos_ocupados', 'ppu_estado', 'creado_por', 'actualizado_por'];

        foreach ($datos as $campo => $valor) {
            if (property_exists($this, $campo)) {
                $this->$campo = in_array($campo, $enteros, true) && $valor !== null ? (int)$valor : $valor;
            }
        }
    }

    public function cuposDisponibles(): int
    {
        return max(0, $this->ppu_cupos - $this->ppu_cupos_ocupados);
    }

    /** Formato público que consume la app */
    public function toPublico(): array
    {
        return [
            'ppu_id'            => $this->ppu_id,
            'nombre'            => $this->ppu_nombre,
            'descripcion'       => $this->ppu_descripcion,
            'compromiso'        => $this->ppu_compromiso,
            'cupos'             => $this->ppu_cupos,
            'cupos_disponibles' => $this->cuposDisponibles(),
        ];
    }

    public function toArray(): array
    {
        return [
            'ppu_id' => $this->ppu_id,
            'pro_id' => $this->pro_id,
            'ppu_nombre' => $this->ppu_nombre,
            'ppu_descripcion' => $this->ppu_descripcion,
            'ppu_compromiso' => $this->ppu_compromiso,
            'ppu_cupos' => $this->ppu_cupos,
            'ppu_cupos_ocupados' => $this->ppu_cupos_ocupados,
            'ppu_estado' => $this->ppu_estado,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha,
        ];
    }
}
