<?php

namespace App\Models;

use App\Core\CatalogoMatch;

class PerfilInversionista
{
    public ?int $pin_id = null;
    public int $per_id;
    public bool $pin_activo = false;
    public ?string $pin_rango = null;
    public ?string $pin_tipo = null;
    public ?string $pin_etapas = null;
    public ?string $pin_nota = null;
    public int $pin_estado = 1;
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

        if (isset($datos['pin_activo'])) {
            $this->pin_activo = (bool)$datos['pin_activo'];
        }
        if (isset($datos['pin_estado'])) {
            $this->pin_estado = (int)$datos['pin_estado'];
        }
    }

    /**
     * Datos que ve la app (propios o en el perfil público).
     */
    public function toArray(): array
    {
        return [
            'activo' => $this->pin_activo,
            'rango' => $this->pin_rango,
            'rango_etiqueta' => $this->pin_rango ? (CatalogoMatch::RANGOS_INVERSION[$this->pin_rango] ?? null) : null,
            'tipo' => $this->pin_tipo,
            'tipo_etiqueta' => $this->pin_tipo ? (CatalogoMatch::TIPOS_INVERSION[$this->pin_tipo] ?? null) : null,
            'etapas' => CatalogoMatch::csvALista($this->pin_etapas),
            'nota' => $this->pin_nota,
        ];
    }

    /**
     * Respuesta cuando el usuario aún no se registró como inversionista.
     */
    public static function vacio(): array
    {
        return [
            'activo' => false,
            'rango' => null,
            'rango_etiqueta' => null,
            'tipo' => null,
            'tipo_etiqueta' => null,
            'etapas' => [],
            'nota' => null,
        ];
    }
}
