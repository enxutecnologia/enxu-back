<?php

namespace App\Core;

class Router
{
    private array $rutas = [];

    public function get(string $ruta, callable $manejador): void
    {
        $this->agregarRuta('GET', $ruta, $manejador);
    }

    public function post(string $ruta, callable $manejador): void
    {
        $this->agregarRuta('POST', $ruta, $manejador);
    }

    public function put(string $ruta, callable $manejador): void
    {
        $this->agregarRuta('PUT', $ruta, $manejador);
    }

    public function delete(string $ruta, callable $manejador): void
    {
        $this->agregarRuta('DELETE', $ruta, $manejador);
    }

    private function agregarRuta(string $metodo, string $ruta, callable $manejador): void
    {
        $this->rutas[] = [
            'metodo' => $metodo,
            'ruta' => $ruta,
            'manejador' => $manejador
        ];
    }

    public function despachar(): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        foreach ($this->rutas as $ruta) {
            $patron = $this->convertirARegex($ruta['ruta']);
            
            if ($ruta['metodo'] === $metodo && preg_match($patron, $uri, $coincidencias)) {
                array_shift($coincidencias);
                call_user_func_array($ruta['manejador'], $coincidencias);
                return;
            }
        }

        Response::error('Endpoint no encontrado', 404);
    }

    private function convertirARegex(string $ruta): string
    {
        $patron = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $ruta);
        return '#^' . $patron . '$#';
    }
}
