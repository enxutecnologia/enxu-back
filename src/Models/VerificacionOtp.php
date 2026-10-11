<?php

namespace App\Models;

class VerificacionOtp
{
    public int $vot_id;
    public int $usu_id;
    public string $vot_codigo;
    public string $vot_tipo;
    public int $vot_intentos;
    public bool $vot_usado;
    public string $vot_expira;
    public string $creado_fecha;

    public function __construct(array $datos = [])
    {
        if (!empty($datos)) {
            $this->vot_id = $datos['vot_id'] ?? 0;
            $this->usu_id = $datos['usu_id'] ?? 0;
            $this->vot_codigo = $datos['vot_codigo'] ?? '';
            $this->vot_tipo = $datos['vot_tipo'] ?? 'REGISTRO';
            $this->vot_intentos = $datos['vot_intentos'] ?? 0;
            $this->vot_usado = (bool)($datos['vot_usado'] ?? false);
            $this->vot_expira = $datos['vot_expira'] ?? '';
            $this->creado_fecha = $datos['creado_fecha'] ?? '';
        }
    }

    public function toArray(): array
    {
        return [
            'vot_id' => $this->vot_id,
            'usu_id' => $this->usu_id,
            'vot_codigo' => $this->vot_codigo,
            'vot_tipo' => $this->vot_tipo,
            'vot_intentos' => $this->vot_intentos,
            'vot_usado' => $this->vot_usado,
            'vot_expira' => $this->vot_expira,
            'creado_fecha' => $this->creado_fecha
        ];
    }

    public function estaExpirado(): bool
    {
        return strtotime($this->vot_expira) < time();
    }

    public function estaUsado(): bool
    {
        return $this->vot_usado;
    }

    public function puedeIntentar(): bool
    {
        return $this->vot_intentos < 3;
    }
}
