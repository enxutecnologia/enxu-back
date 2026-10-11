<?php

namespace App\Utils;

class TokenGenerator
{
    public static function generar(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function calcularExpiracion(int $ttlSegundos): string
    {
        return date('Y-m-d H:i:s', time() + $ttlSegundos);
    }
}
