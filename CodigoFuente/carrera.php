<?php
/**
 * Bibliografía recomendada de una carrera, organizada por semestre
 * y asignatura. Recibe el id de la carrera por GET.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = entero($_GET['id'] ?? null);

$st = db()->prepare('SELECT id, nombre, descripcion FROM carreras WHERE id = ?');
$st->execute([$id]);
$carrera = $st->fetch();

if (!$carrera) {
    flash('error', 'La carrera solicitada no existe.');
    redirigir('index.php');
}

// Asignaturas de la carrera
$st = db()->prepare(
    'SELECT id, nombre, semestre, descripcion
       FROM asignaturas
      WHERE carrera_id = ?
      ORDER BY semestre, nombre'
);
$st->execute([$id]);
$asignaturas = $st->fetchAll();

// Recomendaciones de todas las asignaturas de la carrera en una sola consulta
$st = db()->prepare(
    'SELECT r.asignatura_id, r.tipo, r.comentario,
            l.id AS libro_id, l.titulo, l.autor, l.anio, l.estado, l.ubicacion
       FROM recomendaciones r
       JOIN libros l      ON l.id = r.libro_id
       JOIN asignaturas a ON a.id = r.asignatura_id
      WHERE a.carrera_id = ?
      ORDER BY r.tipo, l.titulo'
);
$st->execute([$id]);

// Se agrupan las recomendaciones por asignatura (ciclo + arreglo asociativo)
$recomendacionesPorAsignatura = [];
foreach ($st->fetchAll() as $fila) {
    $recomendacionesPorAsignatura[$fila['asignatura_id']][] = $fila;
}

// Se agrupan las asignaturas por semestre
$semestres = [];
foreach ($asignaturas as $a) {
    $semestres[(int) $a['semestre']][] = $a;
}

$titulo = $carrera['nombre'];
$seccion = 'inicio';
require __DIR__ . '/includes/header.php';
?>
<nav class="migas" aria-label="Ruta de navegación">
    <ol>
        <li><a href="<?= e(url('index.php')) ?>">Inicio</a></li>
        <li><span aria-current="page"><?= e($carrera['nombre']) ?></span></li>
    </ol>
</nav>

<h1><?= e($carrera['nombre']) ?></h1>
<p class="texto-suave"><?= e($carrera['descripcion']) ?></p>

<?php if (!$semestres): ?>
    <p class="sin-resultados">Esta carrera todavía no tiene asignaturas registradas.</p>
<?php endif; ?>

<?php foreach ($semestres as $numero => $lista): ?>
    <section class="semestre" aria-labelledby="semestre-<?= $numero ?>">
        <h2 id="semestre-<?= $numero ?>">Semestre <?= $numero ?></h2>

        <?php foreach ($lista as $asig): ?>
            <?php $libros = $recomendacionesPorAsignatura[$asig['id']] ?? []; ?>
            <article class="asignatura" aria-labelledby="asig-<?= (int) $asig['id'] ?>">
                <h3 id="asig-<?= (int) $asig['id'] ?>"><?= e($asig['nombre']) ?></h3>
                <?php if ($asig['descripcion']): ?>
                    <p class="texto-suave"><?= e($asig['descripcion']) ?></p>
                <?php endif; ?>

                <?php if (!$libros): ?>
                    <p>Sin libros recomendados por ahora.</p>
                <?php else: ?>
                    <ul class="lista-libros">
                        <?php foreach ($libros as $l): ?>
                            <li>
                                <div>
                                    <a href="<?= e(url('libro.php?id=' . (int) $l['libro_id'])) ?>"><strong><?= e($l['titulo']) ?></strong></a><br>
                                    <span class="texto-suave"><?= e($l['autor']) ?><?= $l['anio'] ? ' (' . (int) $l['anio'] . ')' : '' ?></span>
                                    <?php if ($l['comentario']): ?>
                                        <br><span><?= e($l['comentario']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="etiquetas">
                                    <?= etiqueta_tipo($l['tipo']) ?>
                                    <?= etiqueta_estado($l['estado']) ?>
                                    <?php if ($l['ubicacion']): ?>
                                        <span class="texto-suave">Estante <?= e($l['ubicacion']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
