<?php

use PHPUnit\Framework\TestCase;

class GoogleLoginTest extends TestCase
{
    private string $baseUrl;

    protected function setUp(): void
    {
        $this->baseUrl = 'http://localhost/enxu_back/public';
    }

    public function test_google_tokeninfo_alcanzable(): void
    {
        $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=test');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertNotFalse($response, 'No se pudo alcanzar oauth2.googleapis.com — verifica tu conexión a internet');
        // 400 es esperado con token inválido — confirma que el servicio responde
        $this->assertContains($httpCode, [400, 200], "Google tokeninfo devolvió HTTP $httpCode inesperado");
    }

    public function test_endpoint_login_google_rechaza_sin_body(): void
    {
        $ch = curl_init($this->baseUrl . '/auth/login-google');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertNotFalse($response, 'El endpoint no respondió');
        $this->assertEquals(400, $httpCode, 'Sin body debe responder 400');

        $data = json_decode($response, true);
        $this->assertNotNull($data, 'La respuesta no es JSON válido');
        $this->assertFalse($data['exito'] ?? $data['success'] ?? true, 'Debe indicar error');
    }

    public function test_endpoint_login_google_rechaza_token_invalido(): void
    {
        $body = json_encode([
            'id_token' => 'token_invalido_123',
            'email'    => 'test@gmail.com',
        ]);

        $ch = curl_init($this->baseUrl . '/auth/login-google');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertNotFalse($response, 'El endpoint no respondió');
        $this->assertContains($httpCode, [400, 401, 500], "Con token inválido se esperaba error, recibió $httpCode");

        $data = json_decode($response, true);
        $this->assertNotNull($data, 'La respuesta no es JSON válido');
    }

    public function test_endpoint_login_google_valida_campos_requeridos(): void
    {
        // Solo email, sin id_token
        $body = json_encode(['email' => 'test@gmail.com']);

        $ch = curl_init($this->baseUrl . '/auth/login-google');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $this->assertEquals(400, $httpCode, 'Sin id_token debe responder 400');
    }
}
