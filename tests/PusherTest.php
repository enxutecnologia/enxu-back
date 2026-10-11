<?php

use PHPUnit\Framework\TestCase;

class PusherTest extends TestCase
{
    public function test_variables_pusher_definidas(): void
    {
        $this->assertNotEmpty($_ENV['PUSHER_APP_ID'] ?? '', 'PUSHER_APP_ID no definido');
        $this->assertNotEmpty($_ENV['PUSHER_KEY'] ?? '',    'PUSHER_KEY no definido');
        $this->assertNotEmpty($_ENV['PUSHER_SECRET'] ?? '', 'PUSHER_SECRET no definido');
        $this->assertNotEmpty($_ENV['PUSHER_CLUSTER'] ?? '', 'PUSHER_CLUSTER no definido');
    }

    public function test_conexion_pusher(): void
    {
        $guzzle = new \GuzzleHttp\Client(['verify' => false]);

        $pusher = new \Pusher\Pusher(
            $_ENV['PUSHER_KEY'],
            $_ENV['PUSHER_SECRET'],
            $_ENV['PUSHER_APP_ID'],
            ['cluster' => $_ENV['PUSHER_CLUSTER'], 'useTLS' => true],
            $guzzle
        );

        $resultado = $pusher->trigger('test-channel', 'test-event', ['msg' => 'ping']);

        $this->assertNotFalse($resultado, 'Pusher no pudo enviar el evento');
    }
}
