<?php
/**
 * Página de inicio pública: búsqueda rápida, listado de carreras
 * con sus cifras y últimas recomendaciones registradas.
 */
require __DIR__ . '/includes/bootstrap.php';

// Carreras con el número de asignaturas y de recomendaciones de cada una
$carreras = db()->query(
    'SELECT c.id, c.nombre, c.descripcion,
            COUNT(DISTINCT a.id) AS total_asignaturas,
            COUNT(DISTINCT r.id) AS total_recomendaciones
       FROM carreras c
       LEFT JOIN asignaturas a ON a.carrera_id = c.id
       LEFT JOIN recomendaciones r ON r.asignatura_id = a.id
      GROUP BY c.id, c.nombre, c.descripcion
      ORDER BY c.nombre'
)->fetchAll();

// Últimas 6 recomendaciones registradas
$recientes = db()->query(
    'SELECT l.id AS libro_id, l.titulo, l.autor, l.estado, r.tipo,
            a.nombre AS asignatura, c.nombre AS carrera
       FROM recomendaciones r
       JOIN libros l      ON l.id = r.libro_id
       JOIN asignaturas a ON a.id = r.asignatura_id
       JOIN carreras c    ON c.id = a.carrera_id
      ORDER BY r.creado_en DESC, r.id DESC
      LIMIT 6'
)->fetchAll();

$titulo = 'Inicio';
$seccion = 'inicio';
require __DIR__ . '/includes/header.php';
?>
<section class="portada" aria-labelledby="titulo-portada">
    <h1 id="titulo-portada">Encuentra los libros recomendados para tu carrera</h1>
    <p>La biblioteca reúne aquí la bibliografía recomendada para cada asignatura. Consulta qué leer, si el libro está disponible y en qué estante encontrarlo.</p>

    <form class="busqueda-rapida" action="<?= e(url('buscar.php')) ?>" method="get" role="search">
        <label for="q" class="visualmente-oculto">Buscar por título, autor o asignatura</label>
        <input type="search" id="q" name="q" placeholder="Título, autor o asignatura" maxlength="100">
        <button type="submit" class="boton boton--primario">Buscar</button>
    </form>
</section>

<section aria-labelledby="titulo-carreras">
    <h2 id="titulo-carreras">Carreras</h2>
    <?php if (!$carreras): ?>
        <p class="sin-resultados">Todavía no hay carreras registradas.</p>
    <?php else: ?>
        <ul class="rejilla">
            <?php foreach ($carreras as $c): ?>
                <li>
                    <article class="tarjeta-carrera">
                        <h3><?= e($c['nombre']) ?></h3>
                        <ul class="cifras">
                            <li><strong><?= (int) $c['total_asignaturas'] ?></strong> asignaturas</li>
                            <li><strong><?= (int) $c['total_recomendaciones'] ?></strong> recomendaciones</li>
                        </ul>
                        <p><?= e($c['descripcion']) ?></p>
                        <a class="boton" href="<?= e(url('carrera.php?id=' . (int) $c['id'])) ?>">
                            Ver bibliografía<span class="visualmente-oculto"> de <?= e($c['nombre']) ?></span>
                        </a>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section aria-labelledby="titulo-recientes">
    <h2 id="titulo-recientes">Recomendaciones recientes</h2>
    <?php if (!$recientes): ?>
        <p class="sin-resultados">Aún no hay recomendaciones registradas.</p>
    <?php else: ?>
        <ul class="rejilla">
            <?php foreach ($recientes as $r): ?>
                <li>
                    <article class="tarjeta-libro">
                        <h3><a href="<?= e(url('libro.php?id=' . (int) $r['libro_id'])) ?>"><?= e($r['titulo']) ?></a></h3>
                        <p class="meta"><?= e($r['autor']) ?></p>
                        <p><?= e($r['asignatura']) ?> · <?= e($r['carrera']) ?></p>
                        <p class="etiquetas"><?= etiqueta_tipo($r['tipo']) ?> <?= etiqueta_estado($r['estado']) ?></p>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
