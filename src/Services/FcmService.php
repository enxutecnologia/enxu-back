<?php

namespace App\Services;

use App\Repositories\DispositivoRepository;
use Google\Auth\Credentials\ServiceAccountCredentials;

class FcmService
{
    private DispositivoRepository $dispositivoRepo;
    private string $projectId;
    private string $credencialesPath;

    public function __construct()
    {
        $this->dispositivoRepo  = new DispositivoRepository();
        $this->projectId        = $_ENV['FCM_PROJECT_ID'] ?? '';
        $rutaConfigurada        = trim($_ENV['FCM_CREDENTIALS_PATH'] ?? '');
        $this->credencialesPath = $this->resolverRutaCredenciales($rutaConfigurada);
    }

    private function resolverRutaCredenciales(string $rutaConfigurada): string
    {
        $rutaPorDefecto = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
            . 'storage' . DIRECTORY_SEPARATOR . 'firebase-credentials.json';

        if ($rutaConfigurada === '') {
            return $rutaPorDefecto;
        }

        // Una ruta relativa siempre se resuelve desde la raíz del proyecto,
        // independientemente del directorio de trabajo de Apache/PHP-FPM.
        $esAbsoluta = str_starts_with($rutaConfigurada, '/')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $rutaConfigurada) === 1;

        return $esAbsoluta
            ? $rutaConfigurada
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . ltrim($rutaConfigurada, '/\\');
    }

    public function notificarSolicitudConexion(int $receptorId, string $remitenteNombre, int $solicitudId): void
    {
        $tokens = $this->dispositivoRepo->obtenerTokensPorUsuario($receptorId);

        if (empty($tokens) || empty($this->projectId) || empty($this->credencialesPath)) {
            return;
        }

        foreach ($tokens as $token) {
            $payload = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => 'Nueva solicitud de conexión',
                        'body'  => "$remitenteNombre quiere conectar contigo",
                    ],
                    'data' => [
                        'tipo'   => 'solicitud_conexion',
                        'sol_id' => (string)$solicitudId,
                    ],
                    'android' => [
                        'notification' => ['sound' => 'default'],
                    ],
                    'apns' => [
                        'payload' => ['aps' => ['sound' => 'default']],
                    ],
                ],
            ];

            $this->enviar($payload);
        }
    }

    public function notificarNuevaPostulacion(
        int $receptorId,
        string $postulanteName,
        string $proyectoTitulo,
        int $postulacionId,
        string $tipoPostulacion = 'socio',
        ?string $detalle = null
    ): void {
        $tokens = $this->dispositivoRepo->obtenerTokensPorUsuario($receptorId);

        if (empty($tokens) || empty($this->projectId) || empty($this->credencialesPath)) {
            return;
        }

        // $detalle: nombre del puesto (colaborador) o monto ya formateado (inversionista)
        if ($tipoPostulacion === 'colaborador') {
            $titulo = 'Nuevo colaborador';
            $cuerpo = "$postulanteName quiere colaborar" . ($detalle ? " como \"$detalle\"" : '') . " en \"$proyectoTitulo\"";
        } elseif ($tipoPostulacion === 'inversionista') {
            $titulo = 'Nueva oferta de inversión';
            $cuerpo = "$postulanteName quiere invertir" . ($detalle ? " $detalle" : '') . " en tu proyecto \"$proyectoTitulo\"";
        } else {
            $titulo = 'Nueva postulación';
            $cuerpo = "$postulanteName se postuló a tu proyecto \"$proyectoTitulo\"";
        }

        foreach ($tokens as $token) {
            $payload = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => $titulo,
                        'body'  => $cuerpo,
                    ],
                    'data' => [
                        'tipo'             => 'nueva_postulacion',
                        'postulacion_id'   => (string)$postulacionId,
                        'tipo_postulacion' => $tipoPostulacion,
                    ],
                    'android' => [
                        'notification' => ['sound' => 'default'],
                    ],
                    'apns' => [
                        'payload' => ['aps' => ['sound' => 'default']],
                    ],
                ],
            ];

            $this->enviar($payload);
        }
    }

    public function notificarPostulacionAceptada(int $receptorId, string $titulo, string $mensaje, int $postulacionId): void
    {
        $tokens = $this->dispositivoRepo->obtenerTokensPorUsuario($receptorId);

        if (empty($tokens) || empty($this->projectId) || empty($this->credencialesPath)) {
            return;
        }

        foreach ($tokens as $token) {
            $payload = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => $titulo,
                        'body'  => $mensaje,
                    ],
                    'data' => [
                        'tipo'           => 'postulacion_aceptada',
                        'postulacion_id' => (string)$postulacionId,
                    ],
                    'android' => [
                        'notification' => ['sound' => 'default'],
                    ],
                    'apns' => [
                        'payload' => ['aps' => ['sound' => 'default']],
                    ],
                ],
            ];

            $this->enviar($payload);
        }
    }

    public function notificarNuevoMensaje(int $receptorId, string $remitenteNombre, string $contenido, int $conversacionId): void
    {
        $tokens = $this->dispositivoRepo->obtenerTokensPorUsuario($receptorId);

        if (empty($tokens) || empty($this->projectId) || empty($this->credencialesPath)) {
            return;
        }

        foreach ($tokens as $token) {
            $payload = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => $remitenteNombre,
                        'body'  => $contenido,
                    ],
                    'data' => [
                        'tipo'            => 'nuevo_mensaje',
                        'conversacion_id' => (string)$conversacionId,
                    ],
                    'android' => [
                        'notification' => ['sound' => 'default'],
                    ],
                    'apns' => [
                        'payload' => ['aps' => ['sound' => 'default']],
                    ],
                ],
            ];

            $this->enviar($payload);
        }
    }

    public function notificarRecomendaciones(int $receptorId, int $cantidad): void
    {
        $tokens = $this->dispositivoRepo->obtenerTokensPorUsuario($receptorId);

        if (empty($tokens) || empty($this->projectId) || empty($this->credencialesPath) || $cantidad <= 0) {
            return;
        }

        $cuerpo = $cantidad === 1
            ? 'Se publicó 1 proyecto nuevo que encaja con tu perfil. ¡Échale un vistazo!'
            : "Se publicaron {$cantidad} proyectos nuevos que encajan con tu perfil. ¡Échales un vistazo!";

        foreach ($tokens as $token) {
            $this->enviar([
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => 'Nuevos proyectos para ti',
                        'body'  => $cuerpo,
                    ],
                    'data' => [
                        'tipo'     => 'recomendaciones',
                        'cantidad' => (string)$cantidad,
                    ],
                    'android' => [
                        'notification' => ['sound' => 'default'],
                    ],
                ],
            ]);
        }
    }

    private function obtenerAccessToken(): ?string
    {
        try {
            if (!is_file($this->credencialesPath) || !is_readable($this->credencialesPath)) {
                error_log(sprintf(
                    '[FCM] Credenciales no disponibles. path=%s exists=%s readable=%s open_basedir=%s',
                    json_encode($this->credencialesPath, JSON_UNESCAPED_SLASHES),
                    file_exists($this->credencialesPath) ? 'yes' : 'no',
                    is_readable($this->credencialesPath) ? 'yes' : 'no',
                    ini_get('open_basedir') ?: '(none)'
                ));
                return null;
            }

            $scopes      = ['https://www.googleapis.com/auth/firebase.messaging'];
            $credentials = new ServiceAccountCredentials($scopes, $this->credencialesPath);

            $httpHandler = null;

            $esDesarrollo = ($_ENV['APP_ENV'] ?? 'production') === 'development';
            if ($esDesarrollo) {
                $guzzle      = new \GuzzleHttp\Client(['verify' => false]);
                $httpHandler = \Google\Auth\HttpHandler\HttpHandlerFactory::build($guzzle);
            }

            $token = $credentials->fetchAuthToken($httpHandler);

            return $token['access_token'] ?? null;
        } catch (\Throwable $e) {
            error_log('FCM token error: ' . $e->getMessage());
            return null;
        }
    }

    private function enviar(array $payload): void
    {
        try {
            $accessToken = $this->obtenerAccessToken();
            if (!$accessToken) {
                error_log('[FCM] No se pudo obtener access token');
                return;
            }

            $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

            if (($_ENV['APP_ENV'] ?? 'production') === 'development') {
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            }

            $respuesta  = curl_exec($ch);
            $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 404) {
                $tokenInvalido = $payload['message']['token'] ?? null;
                if ($tokenInvalido) {
                    $this->dispositivoRepo->invalidarFcmToken($tokenInvalido);
                    error_log("[FCM] Token inválido eliminado: " . substr($tokenInvalido, 0, 20) . '...');
                }
            } elseif ($httpCode !== 200) {
                error_log("[FCM] Error HTTP $httpCode: $respuesta");
            }
        } catch (\Throwable $e) {
            error_log('[FCM] Excepción: ' . $e->getMessage());
        }
    }
}
