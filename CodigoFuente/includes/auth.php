<?php
/**
 * Autenticación de administradores (bibliotecarios).
 * Las contraseñas se guardan cifradas con password_hash() y se
 * comprueban con password_verify().
 */

declare(strict_types=1);

function iniciar_sesion(string $email, string $clave): bool
{
    $st = db()->prepare('SELECT id, nombre, password_hash FROM usuarios WHERE email = ?');
    $st->execute([$email]);
    $usuario = $st->fetch();

    if (!$usuario || !password_verify($clave, $usuario['password_hash'])) {
        return false;
    }

    // Nuevo id de sesión para evitar fijación de sesión
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id'],
        'nombre' => $usuario['nombre'],
    ];
    return true;
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Protege las páginas del panel: si no hay sesión, envía al login. */
function requerir_login(): void
{
    if (usuario_actual() === null) {
        flash('error', 'Inicie sesión para acceder al panel de administración.');
        redirigir('login.php');
    }
}
