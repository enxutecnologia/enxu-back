<?php

namespace App\Utils;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instancia = null;

    public static function obtenerConexion(): PDO
    {
        if (self::$instancia === null) {
            try {
                $host = $_ENV['DB_HOST'];
                $puerto = $_ENV['DB_PORT'];
                $nombreBD = $_ENV['DB_NAME'];
                $usuario = $_ENV['DB_USER'];
                $contrasena = $_ENV['DB_PASS'];

                $dsn = "mysql:host={$host};port={$puerto};dbname={$nombreBD};charset=utf8mb4";
                
                self::$instancia = new PDO($dsn, $usuario, $contrasena, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
            } catch (PDOException $e) {
                throw new \Exception("Error de conexión a la base de datos: " . $e->getMessage());
            }
        }

        return self::$instancia;
    }
}
