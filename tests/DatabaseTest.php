<?php

use PHPUnit\Framework\TestCase;
use App\Utils\Database;

class DatabaseTest extends TestCase
{
    public function test_conexion_base_de_datos(): void
    {
        $pdo = Database::obtenerConexion();
        $this->assertInstanceOf(PDO::class, $pdo, 'No se pudo conectar a la base de datos');
    }

    public function test_tablas_requeridas_existen(): void
    {
        $pdo = Database::obtenerConexion();

        $tablas = [
            'usuario',
            'perfil',
            'perfil_profesional',
            'perfil_habilidad',
            'perfil_portafolio',
            'proyecto',
            'proyecto_conversacion',
            'proyecto_postulacion',
            'conexion_solicitud',
            'dispositivo',
        ];

        foreach ($tablas as $tabla) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$tabla'");
            $this->assertNotFalse($stmt->fetch(), "La tabla '$tabla' no existe en la base de datos");
        }
    }

    public function test_columna_per_id_en_perfil_habilidad(): void
    {
        $pdo  = Database::obtenerConexion();
        $stmt = $pdo->query("SHOW COLUMNS FROM perfil_habilidad LIKE 'per_id'");
        $this->assertNotFalse($stmt->fetch(), "Falta la columna per_id en perfil_habilidad — ejecuta el ALTER TABLE");
    }

    public function test_columna_fcm_token_en_dispositivo(): void
    {
        $pdo  = Database::obtenerConexion();
        $stmt = $pdo->query("SHOW COLUMNS FROM dispositivo LIKE 'fcm_token'");
        $this->assertNotFalse($stmt->fetch(), "Falta la columna fcm_token en dispositivo — ejecuta el ALTER TABLE");
    }

    public function test_columna_pro_id_nullable_en_conversacion(): void
    {
        $pdo  = Database::obtenerConexion();
        $stmt = $pdo->query("SHOW COLUMNS FROM proyecto_conversacion LIKE 'pro_id'");
        $col  = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($col, "Falta la columna pro_id en proyecto_conversacion");
        $this->assertEquals('YES', $col['Null'], "pro_id debe ser NULL — ejecuta: ALTER TABLE proyecto_conversacion MODIFY pro_id INT NULL");
    }
}
