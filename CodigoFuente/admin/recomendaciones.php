<?php
/**
 * CRUD de recomendaciones: asocia un libro con una asignatura,
 * indicando si es lectura básica o complementaria.
 * ?asignatura=ID preselecciona la asignatura en el formulario.
 * ?carrera=ID filtra el listado por carrera.
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$errores = [];
$datos = [
    'id' => null,
    'libro_id' => null,
    'asignatura_id' => entero($_GET['asignatura'] ?? null),
    'tipo' => 'basica',
    'comentario' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = post_texto('accion');

    if ($accion === 'eliminar') {
        $st = db()->prepare('DELETE FROM recomendaciones WHERE id = ?');
        $st->execute([entero($_POST['id'] ?? null)]);
        flash($st->rowCount() ? 'exito' : 'error', $st->rowCount() ? 'Recomendación eliminada correctamente.' : 'La recomendación no existe.');
        redirigir('admin/recomendaciones.php');
    }

    if ($accion === 'guardar') {
        $datos['id'] = entero($_POST['id'] ?? null);
        $datos['libro_id'] = entero($_POST['libro_id'] ?? null);
        $datos['asignatura_id'] = entero($_POST['asignatura_id'] ?? null);
        $datos['tipo'] = post_texto('tipo');
        $datos['comentario'] = post_texto('comentario');

        if (!existe_id('libros', $datos['libro_id'])) {
            $errores['libro_id'] = 'Seleccione un libro de la lista.';
        }
        if (!existe_id('asignaturas', $datos['asignatura_id'])) {
            $errores['asignatura_id'] = 'Seleccione una asignatura de la lista.';
        }
        if (!array_key_exists($datos['tipo'], TIPOS_RECOMENDACION)) {
            $errores['tipo'] = 'Seleccione si la lectura es básica o complementaria.';
        }
        validar_texto($errores, 'comentario', $datos['comentario'], 'Comentario', 500, false);

        if (!$errores) {
            $valores = [$datos['libro_id'], $datos['asignatura_id'], $datos['tipo'], $datos['comentario'] ?: null];
            try {
                if ($datos['id']) {
                    $st = db()->prepare('UPDATE recomendaciones SET libro_id = ?, asignatura_id = ?, tipo = ?, comentario = ? WHERE id = ?');
                    $st->execute([...$valores, $datos['id']]);
                    flash('exito', 'Recomendación actualizada correctamente.');
                } else {
                    $st = db()->prepare('INSERT INTO recomendaciones (libro_id, asignatura_id, tipo, comentario) VALUES (?, ?, ?, ?)');
                    $st->execute($valores);
                    flash('exito', 'Recomendación registrada correctamente.');
                }
                redirigir('admin/recomendaciones.php');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errores['libro_id'] = 'Ese libro ya está recomendado en la asignatura elegida.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['editar'])) {
    $st = db()->prepare('SELECT id, libro_id, asignatura_id, tipo, comentario FROM recomendaciones WHERE id = ?');
    $st->execute([entero($_GET['editar'])]);
    $fila = $st->fetch();
    if (!$fila) {
        flash('error', 'La recomendación que intenta editar no existe.');
        redirigir('admin/recomendaciones.php');
    }
    $datos = [
        'id' => (int) $fila['id'],
        'libro_id' => (int) $fila['libro_id'],
        'asignatura_id' => (int) $fila['asignatura_id'],
        'tipo' => $fila['tipo'],
        'comentario' => $fila['comentario'] ?? '',
    ];
}

// Datos para los menús desplegables
$libros = db()->query('SELECT id, titulo, autor FROM libros ORDER BY titulo')->fetchAll();
$carreras = db()->query('SELECT id, nombre FROM carreras ORDER BY nombre')->fetchAll();
$asignaturas = db()->query(
    'SELECT a.id, a.nombre, a.semestre, a.carrera_id, c.nombre AS carrera
       FROM asignaturas a JOIN carreras c ON c.id = a.carrera_id
      ORDER BY c.nombre, a.semestre, a.nombre'
)->fetchAll();

// Carrera de la asignatura seleccionada, para preseleccionar el filtro del formulario
$carreraSeleccionada = null;
foreach ($asignaturas as $a) {
    if ((int) $a['id'] === $datos['asignatura_id']) {
        $carreraSeleccionada = (int) $a['carrera_id'];
        break;
    }
}

// Listado con filtro opcional por carrera
$filtroCarrera = entero($_GET['carrera'] ?? null);
$sql = 'SELECT r.id, r.tipo, r.comentario, l.titulo, l.estado,
               a.nombre AS asignatura, a.semestre, c.nombre AS carrera
          FROM recomendaciones r
          JOIN libros l      ON l.id = r.libro_id
          JOIN asignaturas a ON a.id = r.asignatura_id
          JOIN carreras c    ON c.id = a.carrera_id';
$parametros = [];
if ($filtroCarrera) {
    $sql .= ' WHERE c.id = ?';
    $parametros[] = $filtroCarrera;
}
$sql .= ' ORDER BY c.nombre, a.semestre, a.nombre, l.titulo';
$st = db()->prepare($sql);
$st->execute($parametros);
$recomendaciones = $st->fetchAll();

$editando = $datos['id'] !== null;
$titulo = 'Recomendaciones';
$seccion = 'recomendaciones';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Recomendaciones</h1>

<?php if (!$libros || !$asignaturas): ?>
    <p class="aviso aviso--info"><span aria-hidden="true">ℹ</span>
        Para registrar recomendaciones necesita al menos un <a href="<?= e(url('admin/libros.php')) ?>">libro</a>
        y una <a href="<?= e(url('admin/asignaturas.php')) ?>">asignatura</a>.</p>
<?php else: ?>
<section class="tarjeta" aria-labelledby="titulo-form">
    <h2 id="titulo-form"><?= $editando ? 'Editar recomendación' : 'Registrar recomendación' ?></h2>
    <?php require __DIR__ . '/../includes/resumen_errores.php'; ?>

    <form method="post" action="<?= e(url('admin/recomendaciones.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $datos['id'] ?>"><?php endif; ?>

        <div class="campo campo--ancho">
            <label for="libro_id">Libro <span class="obligatorio">(obligatorio)</span></label>
            <select id="libro_id" name="libro_id" required <?= atributos_error($errores, 'libro_id') ?>>
                <option value="">Seleccione un libro</option>
                <?php foreach ($libros as $l): ?>
                    <option value="<?= (int) $l['id'] ?>"<?= $datos['libro_id'] === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['titulo'] . ' — ' . $l['autor']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= mensaje_error($errores, 'libro_id') ?>
        </div>
        <div class="campo">
            <label for="carrera_form">Carrera</label>
            <select id="carrera_form" data-controla="asignatura_id" aria-describedby="carrera_form-ayuda">
                <option value="">Todas las carreras</option>
                <?php foreach ($carreras as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $carreraSeleccionada === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <p id="carrera_form-ayuda" class="ayuda">Al elegir una carrera, la lista de asignaturas muestra solo las suyas.</p>
        </div>
        <div class="campo">
            <label for="asignatura_id">Asignatura <span class="obligatorio">(obligatorio)</span></label>
            <select id="asignatura_id" name="asignatura_id" required <?= atributos_error($errores, 'asignatura_id') ?>>
                <option value="">Seleccione una asignatura</option>
                <?php foreach ($asignaturas as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" data-carrera="<?= (int) $a['carrera_id'] ?>"<?= $datos['asignatura_id'] === (int) $a['id'] ? ' selected' : '' ?>>
                        <?= e($a['nombre'] . ' (S' . $a['semestre'] . ' · ' . $a['carrera'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= mensaje_error($errores, 'asignatura_id') ?>
        </div>
        <fieldset class="campo campo--ancho">
            <legend>Tipo de lectura <span class="obligatorio">(obligatorio)</span></legend>
            <?php foreach (TIPOS_RECOMENDACION as $clave => $texto): ?>
                <label class="opcion">
                    <input type="radio" name="tipo" value="<?= e($clave) ?>"<?= $datos['tipo'] === $clave ? ' checked' : '' ?>>
                    <?= e($texto) ?>
                </label>
            <?php endforeach; ?>
            <?= mensaje_error($errores, 'tipo') ?>
        </fieldset>
        <div class="campo campo--ancho">
            <label for="comentario">Comentario para los estudiantes</label>
            <textarea id="comentario" name="comentario" maxlength="500" data-contador
                      <?= atributos_error($errores, 'comentario') ?>><?= e($datos['comentario']) ?></textarea>
            <?= mensaje_error($errores, 'comentario') ?>
        </div>
        <div class="acciones-formulario">
            <button type="submit" class="boton boton--primario"><?= $editando ? 'Guardar cambios' : 'Registrar recomendación' ?></button>
            <?php if ($editando): ?>
                <a class="boton" href="<?= e(url('admin/recomendaciones.php')) ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php endif; ?>

<section aria-labelledby="titulo-lista">
    <h2 id="titulo-lista">Recomendaciones registradas (<?= count($recomendaciones) ?>)</h2>

    <form method="get" action="<?= e(url('admin/recomendaciones.php')) ?>" class="filtros">
        <div class="campo">
            <label for="filtro-recomendaciones">Filtrar la tabla</label>
            <input type="search" id="filtro-recomendaciones" data-filtrar-tabla="tabla-recomendaciones" aria-describedby="filtro-recomendaciones-estado">
            <p id="filtro-recomendaciones-estado" class="ayuda" aria-live="polite"></p>
        </div>
        <div class="campo">
            <label for="carrera">Mostrar carrera</label>
            <select id="carrera" name="carrera">
                <option value="">Todas</option>
                <?php foreach ($carreras as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $filtroCarrera === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <button type="submit" class="boton">Aplicar</button>
        </div>
    </form>

    <?php if (!$recomendaciones): ?>
        <p class="sin-resultados">No hay recomendaciones con ese criterio.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table id="tabla-recomendaciones">
                <caption class="visualmente-oculto">Listado de recomendaciones</caption>
                <thead>
                    <tr>
                        <th scope="col">Libro</th>
                        <th scope="col">Asignatura</th>
                        <th scope="col">Carrera</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Estado del libro</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recomendaciones as $r): ?>
                        <tr>
                            <th scope="row"><?= e($r['titulo']) ?></th>
                            <td><?= e($r['asignatura']) ?> <span class="texto-suave">(S<?= (int) $r['semestre'] ?>)</span></td>
                            <td><?= e($r['carrera']) ?></td>
                            <td><?= etiqueta_tipo($r['tipo']) ?></td>
                            <td><?= etiqueta_estado($r['estado']) ?></td>
                            <td>
                                <div class="celda-acciones">
                                    <a class="boton boton--pequeno" href="<?= e(url('admin/recomendaciones.php?editar=' . (int) $r['id'])) ?>">
                                        Editar<span class="visualmente-oculto"> recomendación de <?= e($r['titulo']) ?> en <?= e($r['asignatura']) ?></span>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/recomendaciones.php')) ?>"
                                          data-confirmar="¿Eliminar la recomendación de «<?= e($r['titulo']) ?>» en <?= e($r['asignatura']) ?>?">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <button type="submit" class="boton boton--pequeno boton--peligro">
                                            Eliminar<span class="visualmente-oculto"> recomendación de <?= e($r['titulo']) ?> en <?= e($r['asignatura']) ?></span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
