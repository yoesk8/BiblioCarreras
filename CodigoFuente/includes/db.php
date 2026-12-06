<?php
/**
 * Conexión a MySQL mediante PDO.
 *
 * Se crea una sola conexión por petición (patrón singleton sencillo).
 * Todas las consultas de la aplicación usan consultas preparadas
 * (prepare + execute) para evitar inyección SQL.
 */

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        global $CONFIG;
        $c = $CONFIG['db'];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'],
            (int) $c['puerto'],
            $c['nombre']
        );

        try {
            $pdo = new PDO($dsn, $c['usuario'], $c['clave'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            $detalle = !empty($CONFIG['app']['depuracion']) ? ' Detalle: ' . $ex->getMessage() : '';
            exit('No se pudo conectar con la base de datos.' . htmlspecialchars($detalle));
        }
    }

    return $pdo;
}
