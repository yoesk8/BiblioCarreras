<?php
/**
 * Punto de arranque común: todas las páginas lo incluyen en la primera línea.
 * Carga la configuración, inicia la sesión y deja disponibles las funciones
 * de base de datos, utilidades y autenticación.
 */

declare(strict_types=1);

$rutaConfig = __DIR__ . '/../config/config.php';
if (!file_exists($rutaConfig)) {
    http_response_code(500);
    exit('Falta config/config.php. Copie config/config.example.php como config.php y ajuste la conexión.');
}

$CONFIG = require $rutaConfig;

if (!empty($CONFIG['app']['depuracion'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Sesión con cookies más seguras
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/auth.php';
