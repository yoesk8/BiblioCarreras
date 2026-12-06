<?php
/**
 * Encabezado común de todas las páginas.
 * Variables que la página define antes de incluirlo:
 *   $titulo  (string) título de la página
 *   $seccion (string) clave del menú activo, para aria-current
 *   $esAdmin (bool)   true en las páginas del panel
 */
$titulo  = $titulo  ?? 'Inicio';
$seccion = $seccion ?? '';
$esAdmin = $esAdmin ?? false;
$usuario = usuario_actual();

$menuPublico = [
    'inicio' => ['Inicio', 'index.php'],
    'buscar' => ['Buscar libros', 'buscar.php'],
];
$menuAdmin = [
    'panel'           => ['Panel', 'admin/index.php'],
    'carreras'        => ['Carreras', 'admin/carreras.php'],
    'asignaturas'     => ['Asignaturas', 'admin/asignaturas.php'],
    'libros'          => ['Libros', 'admin/libros.php'],
    'areas'           => ['Áreas', 'admin/areas.php'],
    'recomendaciones' => ['Recomendaciones', 'admin/recomendaciones.php'],
    'cuenta'          => ['Mi cuenta', 'admin/cuenta.php'],
];
$menu = $esAdmin ? $menuAdmin : $menuPublico;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="BiblioCarreras: libros recomendados por la biblioteca para cada carrera y asignatura.">
    <title><?= e($titulo) ?> | BiblioCarreras</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/estilos.css')) ?>">
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/validacion.js')) ?>" defer></script>
</head>
<body class="<?= $esAdmin ? 'modo-admin' : 'modo-publico' ?>">
<a class="saltar-enlace" href="#contenido">Saltar al contenido principal</a>

<header class="cabecera">
    <div class="contenedor cabecera__fila">
        <a class="marca" href="<?= e(url($esAdmin ? 'admin/index.php' : 'index.php')) ?>">
            <span class="marca__icono" aria-hidden="true">📚</span>
            <span class="marca__texto">BiblioCarreras<?php if ($esAdmin): ?> <small>Panel</small><?php endif; ?></span>
        </a>

        <button type="button" class="menu-boton" aria-expanded="false" aria-controls="menu-principal">
            <span aria-hidden="true">☰</span> Menú
        </button>

        <nav id="menu-principal" class="menu" aria-label="Menú principal">
            <ul class="menu__lista">
                <?php foreach ($menu as $clave => [$texto, $ruta]): ?>
                    <li>
                        <a href="<?= e(url($ruta)) ?>"<?= $clave === $seccion ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
                    </li>
                <?php endforeach; ?>

                <?php if ($esAdmin): ?>
                    <li><a href="<?= e(url('index.php')) ?>">Ver sitio público</a></li>
                <?php elseif ($usuario): ?>
                    <li><a href="<?= e(url('admin/index.php')) ?>">Panel</a></li>
                <?php else: ?>
                    <li><a href="<?= e(url('login.php')) ?>"<?= $seccion === 'login' ? ' aria-current="page"' : '' ?>>Acceso bibliotecario</a></li>
                <?php endif; ?>

                <?php if ($usuario): ?>
                    <li>
                        <form action="<?= e(url('logout.php')) ?>" method="post" class="menu__salir">
                            <?= campo_csrf() ?>
                            <button type="submit" class="enlace-boton">Cerrar sesión (<?= e($usuario['nombre']) ?>)</button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="contenido" class="contenedor principal" tabindex="-1">
<?php foreach (obtener_flash() as $f): ?>
    <div class="aviso aviso--<?= e($f['tipo']) ?>" role="<?= $f['tipo'] === 'error' ? 'alert' : 'status' ?>">
        <span aria-hidden="true"><?= $f['tipo'] === 'error' ? '✖' : '✔' ?></span>
        <?= e($f['mensaje']) ?>
    </div>
<?php endforeach; ?>
