<?php

namespace App\Utils;

use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;

class JWT
{
    public static function generar(array $datos): string
    {
        $payload = [
            'iat' => time(),
            'exp' => time() + (int)$_ENV['JWT_EXPIRE'],
            'data' => $datos
        ];

        return FirebaseJWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }

    public static function validar(string $token): ?object
    {
        try {
            $decoded = FirebaseJWT::decode($token, new Key($_ENV['JWT_SECRET'], 'HS256'));
            return $decoded->data;
        } catch (\Exception $e) {
            return null;
        }
    }
}
