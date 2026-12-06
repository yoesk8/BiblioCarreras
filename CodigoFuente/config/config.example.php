<?php
/**
 * Archivo de configuración de ejemplo.
 *
 * 1. Copiar este archivo como config.php en esta misma carpeta.
 * 2. Ajustar los datos de conexión según el entorno.
 *
 * config.php NO se sube al repositorio (está en .gitignore) porque
 * contiene las credenciales de la base de datos.
 */
return [
    'db' => [
        // XAMPP: localhost / root / sin contraseña
        // InfinityFree: sqlXXX.infinityfree.com / if0_XXXXXXX / contraseña del panel
        'host'    => 'localhost',
        'puerto'  => 3306,
        'nombre'  => 'bibliocarreras',
        'usuario' => 'root',
        'clave'   => '',
    ],
    'app' => [
        'nombre'   => 'BiblioCarreras',
        // Ruta desde la raíz del servidor hasta la carpeta CodigoFuente, sin barra final.
        // XAMPP (htdocs/bibliocarreras/CodigoFuente): '/bibliocarreras/CodigoFuente'
        // InfinityFree (contenido de CodigoFuente subido a htdocs): ''
        'base_url' => '/bibliocarreras/CodigoFuente',
        // Mostrar detalles de errores: true solo en desarrollo local.
        'depuracion' => true,
    ],
];
