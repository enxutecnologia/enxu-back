<?php

namespace App\Core;

/**
 * Trabajo que se hace DESPUÉS de enviar la respuesta a la app
 * (por ejemplo, mandar un correo), para que el usuario no tenga que esperarlo.
 *
 * Response::json() envía la respuesta completa, cierra la conexión con la app
 * y recién entonces ejecuta estas tareas.
 */
class TareasPosteriores
{
    /** @var callable[] */
    private static array $tareas = [];

    public static function agregar(callable $tarea): void
    {
        self::$tareas[] = $tarea;
    }

    public static function hayPendientes(): bool
    {
        return self::$tareas !== [];
    }

    /** Ejecuta las tareas una por una; si una falla, se anota y siguen las demás. */
    public static function ejecutar(): void
    {
        $tareas = self::$tareas;
        self::$tareas = [];

        foreach ($tareas as $tarea) {
            try {
                $tarea();
            } catch (\Throwable $e) {
                error_log('[TareasPosteriores] ' . $e->getMessage());
            }
        }
    }
}
