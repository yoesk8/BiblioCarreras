<?php
require __DIR__ . '/includes/bootstrap.php';

// Solo se cierra sesión con POST + token CSRF (un enlace externo no puede cerrarla)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}
verificar_csrf();
cerrar_sesion();

session_start();
flash('exito', 'Sesión cerrada correctamente.');
redirigir('index.php');
