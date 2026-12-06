<?php
/**
 * Panel de administración: resumen con totales y accesos rápidos.
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$totales = db()->query(
    'SELECT
        (SELECT COUNT(*) FROM carreras)        AS carreras,
        (SELECT COUNT(*) FROM asignaturas)     AS asignaturas,
        (SELECT COUNT(*) FROM libros)          AS libros,
        (SELECT COUNT(*) FROM recomendaciones) AS recomendaciones,
        (SELECT COUNT(*) FROM libros WHERE estado = \'disponible\') AS disponibles'
)->fetch();

// Asignaturas que todavía no tienen ningún libro recomendado
$sinRecomendaciones = db()->query(
    'SELECT a.id, a.nombre, a.semestre, c.nombre AS carrera
       FROM asignaturas a
       JOIN carreras c ON c.id = a.carrera_id
       LEFT JOIN recomendaciones r ON r.asignatura_id = a.id
      WHERE r.id IS NULL
      ORDER BY c.nombre, a.semestre, a.nombre'
)->fetchAll();

$tarjetas = [
    ['carreras', 'Carreras', 'carreras.php'],
    ['asignaturas', 'Asignaturas', 'asignaturas.php'],
    ['libros', 'Libros', 'libros.php'],
    ['disponibles', 'Libros disponibles', 'libros.php?estado=disponible'],
    ['recomendaciones', 'Recomendaciones', 'recomendaciones.php'],
];

$titulo = 'Panel de administración';
$seccion = 'panel';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Panel de administración</h1>
<p class="texto-suave">Bienvenido, <?= e(usuario_actual()['nombre']) ?>. Desde aquí puede gestionar la bibliografía recomendada.</p>

<section aria-labelledby="titulo-resumen">
    <h2 id="titulo-resumen">Resumen</h2>
    <ul class="rejilla rejilla--estadisticas">
        <?php foreach ($tarjetas as [$clave, $texto, $ruta]): ?>
            <li class="estadistica">
                <span class="estadistica__valor"><?= (int) $totales[$clave] ?></span>
                <a href="<?= e(url('admin/' . $ruta)) ?>"><?= e($texto) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section aria-labelledby="titulo-pendientes">
    <h2 id="titulo-pendientes">Asignaturas sin libros recomendados</h2>
    <?php if (!$sinRecomendaciones): ?>
        <p class="aviso aviso--exito"><span aria-hidden="true">✔</span> Todas las asignaturas tienen al menos una recomendación.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table>
                <caption class="visualmente-oculto">Asignaturas pendientes de recomendación</caption>
                <thead>
                    <tr>
                        <th scope="col">Carrera</th>
                        <th scope="col">Asignatura</th>
                        <th scope="col">Semestre</th>
                        <th scope="col">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sinRecomendaciones as $a): ?>
                        <tr>
                            <td><?= e($a['carrera']) ?></td>
                            <td><?= e($a['nombre']) ?></td>
                            <td><?= (int) $a['semestre'] ?></td>
                            <td>
                                <a href="<?= e(url('admin/recomendaciones.php?asignatura=' . (int) $a['id'])) ?>">
                                    Recomendar libro<span class="visualmente-oculto"> para <?= e($a['nombre']) ?></span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
