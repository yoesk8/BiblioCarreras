<?php
/**
 * Ficha pública de un libro: datos, disponibilidad y asignaturas
 * en las que está recomendado.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = entero($_GET['id'] ?? null);

$st = db()->prepare(
    'SELECT l.*, ar.nombre AS area
       FROM libros l
       LEFT JOIN areas_conocimiento ar ON ar.id = l.area_id
      WHERE l.id = ?'
);
$st->execute([$id]);
$libro = $st->fetch();

if (!$libro) {
    flash('error', 'El libro solicitado no existe.');
    redirigir('buscar.php');
}

$st = db()->prepare(
    'SELECT r.tipo, r.comentario, a.nombre AS asignatura, a.semestre,
            c.id AS carrera_id, c.nombre AS carrera
       FROM recomendaciones r
       JOIN asignaturas a ON a.id = r.asignatura_id
       JOIN carreras c    ON c.id = a.carrera_id
      WHERE r.libro_id = ?
      ORDER BY c.nombre, a.semestre, a.nombre'
);
$st->execute([$id]);
$recomendaciones = $st->fetchAll();

$titulo = $libro['titulo'];
$seccion = 'buscar';
require __DIR__ . '/includes/header.php';
?>
<nav class="migas" aria-label="Ruta de navegación">
    <ol>
        <li><a href="<?= e(url('index.php')) ?>">Inicio</a></li>
        <li><a href="<?= e(url('buscar.php')) ?>">Buscar libros</a></li>
        <li><span aria-current="page"><?= e($libro['titulo']) ?></span></li>
    </ol>
</nav>

<article class="tarjeta ficha" aria-labelledby="titulo-libro">
    <h1 id="titulo-libro"><?= e($libro['titulo']) ?></h1>
    <p><?= etiqueta_estado($libro['estado']) ?></p>
    <dl>
        <dt>Autor</dt>
        <dd><?= e($libro['autor']) ?></dd>
        <dt>Editorial</dt>
        <dd><?= e($libro['editorial'] ?: 'No registrada') ?></dd>
        <dt>Año</dt>
        <dd><?= $libro['anio'] ? (int) $libro['anio'] : 'No registrado' ?></dd>
        <dt>ISBN</dt>
        <dd><?= e($libro['isbn'] ?: 'No registrado') ?></dd>
        <dt>Área de conocimiento</dt>
        <dd><?= e($libro['area'] ?: 'Sin área') ?></dd>
        <dt>Ubicación en la biblioteca</dt>
        <dd><?= e($libro['ubicacion'] ? 'Estante ' . $libro['ubicacion'] : 'Consultar en el mostrador') ?></dd>
    </dl>
</article>

<section aria-labelledby="titulo-recomendado">
    <h2 id="titulo-recomendado">Recomendado en</h2>
    <?php if (!$recomendaciones): ?>
        <p class="sin-resultados">Este libro aún no está recomendado en ninguna asignatura.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table>
                <caption class="visualmente-oculto">Asignaturas que recomiendan este libro</caption>
                <thead>
                    <tr>
                        <th scope="col">Carrera</th>
                        <th scope="col">Asignatura</th>
                        <th scope="col">Semestre</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Comentario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recomendaciones as $r): ?>
                        <tr>
                            <td><a href="<?= e(url('carrera.php?id=' . (int) $r['carrera_id'])) ?>"><?= e($r['carrera']) ?></a></td>
                            <td><?= e($r['asignatura']) ?></td>
                            <td><?= (int) $r['semestre'] ?></td>
                            <td><?= etiqueta_tipo($r['tipo']) ?></td>
                            <td><?= e($r['comentario']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
