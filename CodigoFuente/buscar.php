<?php
/**
 * Búsqueda pública de libros recomendados con filtros:
 * texto libre (título, autor, asignatura), carrera, asignatura,
 * área de conocimiento y estado de disponibilidad.
 * El formulario usa GET para que la búsqueda se pueda compartir por enlace.
 */
require __DIR__ . '/includes/bootstrap.php';

// Lectura de filtros recibidos por GET
$q          = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$carreraId  = entero($_GET['carrera'] ?? null);
$asigId     = entero($_GET['asignatura'] ?? null);
$areaId     = entero($_GET['area'] ?? null);
$estado     = is_string($_GET['estado'] ?? null) ? $_GET['estado'] : '';
if (!array_key_exists($estado, ESTADOS_LIBRO)) {
    $estado = '';
}
$q = mb_substr($q, 0, 100);

// Datos para los menús desplegables
$carreras    = db()->query('SELECT id, nombre FROM carreras ORDER BY nombre')->fetchAll();
$asignaturas = db()->query('SELECT id, carrera_id, nombre FROM asignaturas ORDER BY nombre')->fetchAll();
$areas       = db()->query('SELECT id, nombre FROM areas_conocimiento ORDER BY nombre')->fetchAll();

// Construcción de la consulta con condiciones opcionales y parámetros preparados
$condiciones = [];
$parametros  = [];

if ($q !== '') {
    // Se escapan los comodines de LIKE para buscar el texto literal
    $patron = '%' . addcslashes($q, '%_\\') . '%';
    $condiciones[] = '(l.titulo LIKE ? OR l.autor LIKE ? OR a.nombre LIKE ?)';
    array_push($parametros, $patron, $patron, $patron);
}
if ($carreraId !== null) {
    $condiciones[] = 'a.carrera_id = ?';
    $parametros[] = $carreraId;
}
if ($asigId !== null) {
    $condiciones[] = 'a.id = ?';
    $parametros[] = $asigId;
}
if ($areaId !== null) {
    $condiciones[] = 'l.area_id = ?';
    $parametros[] = $areaId;
}
if ($estado !== '') {
    $condiciones[] = 'l.estado = ?';
    $parametros[] = $estado;
}

$sql = 'SELECT l.id, l.titulo, l.autor, l.anio, l.estado, l.ubicacion,
               ar.nombre AS area,
               GROUP_CONCAT(DISTINCT CONCAT(a.nombre, \' (\', c.nombre, \')\')
                            ORDER BY c.nombre, a.nombre SEPARATOR \'; \') AS asignaturas
          FROM libros l
          JOIN recomendaciones r  ON r.libro_id = l.id
          JOIN asignaturas a      ON a.id = r.asignatura_id
          JOIN carreras c         ON c.id = a.carrera_id
          LEFT JOIN areas_conocimiento ar ON ar.id = l.area_id';
if ($condiciones) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sql .= ' GROUP BY l.id, l.titulo, l.autor, l.anio, l.estado, l.ubicacion, ar.nombre
          ORDER BY l.titulo';

$st = db()->prepare($sql);
$st->execute($parametros);
$resultados = $st->fetchAll();

$hayFiltros = $q !== '' || $carreraId || $asigId || $areaId || $estado !== '';

$titulo = $hayFiltros ? 'Resultados de búsqueda' : 'Buscar libros';
$seccion = 'buscar';
require __DIR__ . '/includes/header.php';
?>
<h1>Buscar libros recomendados</h1>

<form class="tarjeta filtros" action="<?= e(url('buscar.php')) ?>" method="get" role="search" aria-label="Filtros de búsqueda">
    <div class="campo">
        <label for="q">Título, autor o asignatura</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100">
    </div>
    <div class="campo">
        <label for="carrera">Carrera</label>
        <select id="carrera" name="carrera" data-controla="asignatura">
            <option value="">Todas</option>
            <?php foreach ($carreras as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $carreraId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="asignatura">Asignatura</label>
        <select id="asignatura" name="asignatura">
            <option value="">Todas</option>
            <?php foreach ($asignaturas as $a): ?>
                <option value="<?= (int) $a['id'] ?>" data-carrera="<?= (int) $a['carrera_id'] ?>"<?= $asigId === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="area">Área de conocimiento</label>
        <select id="area" name="area">
            <option value="">Todas</option>
            <?php foreach ($areas as $ar): ?>
                <option value="<?= (int) $ar['id'] ?>"<?= $areaId === (int) $ar['id'] ? ' selected' : '' ?>><?= e($ar['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="estado">Disponibilidad</label>
        <select id="estado" name="estado">
            <option value="">Cualquiera</option>
            <?php foreach (ESTADOS_LIBRO as $clave => $info): ?>
                <option value="<?= e($clave) ?>"<?= $estado === $clave ? ' selected' : '' ?>><?= e($info['texto']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="acciones-formulario">
        <button type="submit" class="boton boton--primario">Buscar</button>
        <?php if ($hayFiltros): ?>
            <a class="boton" href="<?= e(url('buscar.php')) ?>">Limpiar filtros</a>
        <?php endif; ?>
    </div>
</form>

<section aria-labelledby="titulo-resultados">
    <h2 id="titulo-resultados">
        <?= count($resultados) === 1 ? '1 libro encontrado' : count($resultados) . ' libros encontrados' ?>
    </h2>

    <?php if (!$resultados): ?>
        <p class="sin-resultados">No se encontraron libros con esos criterios. Pruebe con otras palabras o quite algún filtro.</p>
    <?php else: ?>
        <ul class="rejilla">
            <?php foreach ($resultados as $l): ?>
                <li>
                    <article class="tarjeta-libro">
                        <h3><a href="<?= e(url('libro.php?id=' . (int) $l['id'])) ?>"><?= e($l['titulo']) ?></a></h3>
                        <p class="meta"><?= e($l['autor']) ?><?= $l['anio'] ? ' · ' . (int) $l['anio'] : '' ?><?= $l['area'] ? ' · ' . e($l['area']) : '' ?></p>
                        <p><strong>Recomendado en:</strong> <?= e($l['asignaturas']) ?></p>
                        <p class="etiquetas">
                            <?= etiqueta_estado($l['estado']) ?>
                            <?php if ($l['ubicacion']): ?><span class="texto-suave">Estante <?= e($l['ubicacion']) ?></span><?php endif; ?>
                        </p>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
