<?php

use PHPUnit\Framework\TestCase;

class EnvTest extends TestCase
{
    public function test_variables_requeridas_definidas(): void
    {
        $requeridas = [
            'DB_HOST', 'DB_NAME', 'DB_USER',
            'JWT_SECRET',
            'PUSHER_APP_ID', 'PUSHER_KEY', 'PUSHER_SECRET', 'PUSHER_CLUSTER',
            'FCM_PROJECT_ID', 'FCM_CREDENTIALS_PATH',
            'SMTP_HOST', 'SMTP_USERNAME', 'SMTP_PASSWORD',
            'FRONTEND_URL',
        ];

        foreach ($requeridas as $var) {
            $this->assertNotEmpty($_ENV[$var] ?? '', "Variable de entorno '$var' no está definida en .env");
        }
    }

    public function test_frontend_url_no_apunta_al_backend(): void
    {
        $url = $_ENV['FRONTEND_URL'] ?? '';
        $this->assertStringNotContainsString('enxu_back', $url, 'FRONTEND_URL apunta al backend — debe apuntar al frontend');
        $this->assertStringNotContainsString('/public', $url, 'FRONTEND_URL no debe incluir /public');
    }

    public function test_app_env_valido(): void
    {
        $env = $_ENV['APP_ENV'] ?? '';
        $this->assertContains($env, ['development', 'production'], "APP_ENV debe ser 'development' o 'production'");
    }
}
