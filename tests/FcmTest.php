<?php

use PHPUnit\Framework\TestCase;

class FcmTest extends TestCase
{
    public function test_credenciales_path_existe(): void
    {
        $path = $_ENV['FCM_CREDENTIALS_PATH'] ?? '';
        $this->assertNotEmpty($path, 'FCM_CREDENTIALS_PATH no está definido en .env');
        $this->assertFileExists($path, "El archivo de credenciales no existe en: $path");
    }

    public function test_project_id_definido(): void
    {
        $projectId = $_ENV['FCM_PROJECT_ID'] ?? '';
        $this->assertNotEmpty($projectId, 'FCM_PROJECT_ID no está definido en .env');
    }

    public function test_credenciales_son_json_valido(): void
    {
        $path = $_ENV['FCM_CREDENTIALS_PATH'] ?? '';
        if (!file_exists($path)) {
            $this->markTestSkipped('Archivo de credenciales no encontrado');
        }

        $contenido = file_get_contents($path);
        $json = json_decode($contenido, true);

        $this->assertNotNull($json, 'El archivo de credenciales no es JSON válido');
        $this->assertArrayHasKey('type', $json, 'Falta el campo type en las credenciales');
        $this->assertArrayHasKey('project_id', $json, 'Falta el campo project_id en las credenciales');
        $this->assertArrayHasKey('private_key', $json, 'Falta el campo private_key en las credenciales');
        $this->assertEquals('service_account', $json['type'], 'El tipo de credencial debe ser service_account');
    }

    public function test_obtener_access_token(): void
    {
        $path = $_ENV['FCM_CREDENTIALS_PATH'] ?? '';
        if (!file_exists($path)) {
            $this->markTestSkipped('Archivo de credenciales no encontrado');
        }

        $scopes      = ['https://www.googleapis.com/auth/firebase.messaging'];
        $credentials = new \Google\Auth\Credentials\ServiceAccountCredentials($scopes, $path);

        $guzzle      = new \GuzzleHttp\Client(['verify' => false]);
        $httpHandler = \Google\Auth\HttpHandler\HttpHandlerFactory::build($guzzle);

        $token = $credentials->fetchAuthToken($httpHandler);

        $this->assertArrayHasKey('access_token', $token, 'No se pudo obtener el access token de FCM');
        $this->assertNotEmpty($token['access_token'], 'El access token está vacío');
    }
}
