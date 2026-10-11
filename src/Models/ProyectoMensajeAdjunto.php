<?php

namespace App\Models;

class ProyectoMensajeAdjunto
{
    public ?int $pma_id = null;
    public int $pmj_id;
    public string $pma_ruta;
    public ?string $pma_nombre_original = null;
    public ?string $pma_mime = null;
    public ?int $pma_peso = null;
    public ?int $pma_ancho = null;
    public ?int $pma_alto = null;
    public ?int $creado_por = null;
    public ?string $creado_fecha = null;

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
                if (in_array($campo, ['pma_ruta', 'pma_nombre_original', 'pma_mime', 'creado_fecha'], true)) {
                    $this->$campo = $valor;
                    continue;
                }

                $this->$campo = is_numeric($valor) ? (int)$valor : $valor;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'pma_id' => $this->pma_id,
            'pmj_id' => $this->pmj_id,
            'pma_ruta' => $this->pma_ruta,
            'pma_nombre_original' => $this->pma_nombre_original,
            'pma_mime' => $this->pma_mime,
            'pma_peso' => $this->pma_peso,
            'pma_ancho' => $this->pma_ancho,
            'pma_alto' => $this->pma_alto,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
        ];
    }
}
