<?php

namespace App\Models;

class ProyectoMensaje
{
    public const TIPO_TEXTO = 1;
    public const TIPO_IMAGEN = 2;

    public const ESTADO_VISIBLE = 1;
    public const ESTADO_ELIMINADO = 0;

    public ?int $pmj_id = null;
    public int $pc_id;
    public int $remitente_id;
    public int $pmj_tipo = self::TIPO_TEXTO;
    public ?string $pmj_contenido = null;
    public ?string $pmj_metadata = null;
    public int $pmj_estado = self::ESTADO_VISIBLE;
    public ?string $pmj_fecha = null;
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
                if (in_array($campo, ['pmj_contenido', 'pmj_metadata', 'pmj_fecha', 'creado_fecha', 'actualizado_fecha'], true)) {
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
            'pmj_id' => $this->pmj_id,
            'pc_id' => $this->pc_id,
            'remitente_id' => $this->remitente_id,
            'pmj_tipo' => $this->pmj_tipo,
            'pmj_contenido' => $this->pmj_contenido,
            'pmj_metadata' => $this->pmj_metadata,
            'pmj_estado' => $this->pmj_estado,
            'pmj_fecha' => $this->pmj_fecha,
            'creado_por' => $this->creado_por,
            'creado_fecha' => $this->creado_fecha,
            'actualizado_por' => $this->actualizado_por,
            'actualizado_fecha' => $this->actualizado_fecha,
        ];
    }
}
