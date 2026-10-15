<?php

namespace App\Models;

use App\Core\CatalogoMatch;

class Proyecto
{
    public ?int $pro_id = null;
    public int $usu_id;
    public string $pro_titulo;
    public string $pro_descripcion;
    public ?string $pro_imagen = null;
    public ?string $pro_inversion = null;
    public ?string $pro_inversion_retorno = null;
    public ?string $pro_inversion_uso = null;
    public ?int $pro_ciudad_id = null;
    public bool $pro_remoto = false;
    public ?string $pro_etapa = null;
    public ?string $pro_sector = null;
    public ?string $pro_busca = null;
    public ?string $pro_compromiso = null;
    public ?string $pro_pitch_url = null;
    public int $pro_estado = 1;
    public ?string $pro_fecha_inicio = null;
    public ?string $pro_fecha_cierre = null;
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
        
        // Convertir valores booleanos
        if (isset($datos['pro_remoto'])) {
            $this->pro_remoto = (bool) $datos['pro_remoto'];
        }
    }

    public function toArray(): array
    {
        return [
            'pro_id' => $this->pro_id,
            'usu_id' => $this->usu_id,
            'pro_titulo' => $this->pro_titulo,
            'pro_descripcion' => $this->pro_descripcion,
            'pro_imagen' => $this->pro_imagen,
            'pro_inversion' => $this->pro_inversion,
            'pro_inversion_retorno' => $this->pro_inversion_retorno,
            'pro_inversion_uso' => $this->pro_inversion_uso,
            'pro_ciudad_id' => $this->pro_ciudad_id,
            'pro_remoto' => $this->pro_remoto,
            'pro_etapa' => $this->pro_etapa,
            'pro_sector' => $this->pro_sector,
            'pro_busca' => CatalogoMatch::csvALista($this->pro_busca),
            'pro_compromiso' => $this->pro_compromiso,
            'pro_pitch_url' => $this->pro_pitch_url,
            'pro_estado' => $this->pro_estado,
            'pro_fecha_inicio' => $this->pro_fecha_inicio,
            'pro_fecha_cierre' => $this->pro_fecha_cierre,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha
        ];
    }

    public function validarTitulo(): bool
    {
        return !empty($this->pro_titulo) && strlen($this->pro_titulo) <= 150;
    }

    public function validarDescripcion(): bool
    {
        return !empty($this->pro_descripcion);
    }

    public function setFechaInicioActual(): void
    {
        $this->pro_fecha_inicio = date('Y-m-d H:i:s');
    }

    public function setFechaCreacionActual(): void
    {
        $this->creado_fecha = date('Y-m-d H:i:s');
    }

    public function setFechaActualizacionActual(): void
    {
        $this->actualizado_fecha = date('Y-m-d H:i:s');
    }
}
