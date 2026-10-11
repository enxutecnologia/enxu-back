<?php

namespace App\Services;

use Pusher\Pusher;
use GuzzleHttp\Client;

class PusherService
{
    private Pusher $pusher;

    public function __construct()
    {
        $esDesarrollo = ($_ENV['APP_ENV'] ?? 'production') === 'development';

        $opciones = [
            'cluster' => $_ENV['PUSHER_CLUSTER'],
            'useTLS'  => true,
        ];

        $guzzle = null;
        if ($esDesarrollo) {
            $guzzle = new Client(['verify' => false]);
        }

        $this->pusher = new Pusher(
            $_ENV['PUSHER_KEY'],
            $_ENV['PUSHER_SECRET'],
            $_ENV['PUSHER_APP_ID'],
            $opciones,
            $guzzle
        );
    }

    /**
     * Canal privado: solo los participantes autorizados por /pusher/auth pueden suscribirse.
     */
    public static function canalConversacion(int $conversacionId): string
    {
        return 'private-chat.' . $conversacionId;
    }

    /**
     * Firma la suscripción de un socket a un canal privado.
     */
    public function autorizarCanal(string $canal, string $socketId): string
    {
        return $this->pusher->authorizeChannel($canal, $socketId);
    }

    public function notificarNuevoMensaje(int $conversacionId, array $mensaje): void
    {
        try {
            $resultado = $this->pusher->trigger(
                self::canalConversacion($conversacionId),
                'nuevo-mensaje',
                $mensaje
            );

            if ($resultado === false) {
                error_log('[Pusher] trigger() devolvió false — credenciales incorrectas o canal inválido');
            } else {
                error_log('[Pusher] OK — evento enviado a ' . self::canalConversacion($conversacionId));
            }
        } catch (\Throwable $e) {
            error_log('[Pusher] Error: ' . $e->getMessage());
        }
    }
}
