<?php
/**
 * CRUD de libros del catálogo.
 * El listado se puede filtrar por estado (?estado=) y por texto (?q=).
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$anioActual = (int) date('Y');
$errores = [];
$datos = [
    'id' => null, 'titulo' => '', 'autor' => '', 'editorial' => '', 'anio' => '',
    'isbn' => '', 'area_id' => null, 'ubicacion' => '', 'estado' => 'disponible',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = post_texto('accion');

    if ($accion === 'eliminar') {
        $st = db()->prepare('DELETE FROM libros WHERE id = ?');
        $st->execute([entero($_POST['id'] ?? null)]);
        flash($st->rowCount() ? 'exito' : 'error', $st->rowCount() ? 'Libro eliminado junto con sus recomendaciones.' : 'El libro no existe.');
        redirigir('admin/libros.php');
    }

    if ($accion === 'guardar') {
        foreach (['titulo', 'autor', 'editorial', 'anio', 'isbn', 'ubicacion', 'estado'] as $campo) {
            $datos[$campo] = post_texto($campo);
        }
        $datos['id'] = entero($_POST['id'] ?? null);
        $datos['area_id'] = entero($_POST['area_id'] ?? null);
        $anio = $datos['anio'] === '' ? null : entero($datos['anio']);

        validar_texto($errores, 'titulo', $datos['titulo'], 'Título', 200, true, 2);
        validar_texto($errores, 'autor', $datos['autor'], 'Autor', 150, true, 3);
        validar_texto($errores, 'editorial', $datos['editorial'], 'Editorial', 120, false);
        validar_texto($errores, 'ubicacion', $datos['ubicacion'], 'Ubicación', 50, false);

        if ($datos['anio'] !== '') {
            validar_rango($errores, 'anio', $anio, 'Año', 1900, $anioActual);
        }
        // ISBN-10 o ISBN-13: dígitos y guiones, termina en dígito o X
        if ($datos['isbn'] !== '' && !preg_match('/^(?:\d[\d-]{8,15}[\dXx])$/', $datos['isbn'])) {
            $errores['isbn'] = 'El ISBN solo admite números y guiones, por ejemplo 978-8441540583.';
        }
        if ($datos['area_id'] !== null && !existe_id('areas_conocimiento', $datos['area_id'])) {
            $errores['area_id'] = 'Seleccione un área de la lista.';
        }
        if (!array_key_exists($datos['estado'], ESTADOS_LIBRO)) {
            $errores['estado'] = 'Seleccione un estado válido.';
        }

        if (!$errores) {
            $valores = [
                $datos['titulo'], $datos['autor'], $datos['editorial'] ?: null, $anio,
                $datos['isbn'] ?: null, $datos['area_id'], $datos['ubicacion'] ?: null, $datos['estado'],
            ];
            try {
                if ($datos['id']) {
                    $st = db()->prepare(
                        'UPDATE libros SET titulo = ?, autor = ?, editorial = ?, anio = ?, isbn = ?,
                                area_id = ?, ubicacion = ?, estado = ?
                          WHERE id = ?'
                    );
                    $st->execute([...$valores, $datos['id']]);
                    flash('exito', 'Libro actualizado correctamente.');
                } else {
                    $st = db()->prepare(
                        'INSERT INTO libros (titulo, autor, editorial, anio, isbn, area_id, ubicacion, estado)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $st->execute($valores);
                    flash('exito', 'Libro registrado correctamente.');
                }
                redirigir('admin/libros.php');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errores['isbn'] = 'Ya existe un libro con ese ISBN.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['editar'])) {
    $st = db()->prepare('SELECT * FROM libros WHERE id = ?');
    $st->execute([entero($_GET['editar'])]);
    $fila = $st->fetch();
    if (!$fila) {
        flash('error', 'El libro que intenta editar no existe.');
        redirigir('admin/libros.php');
    }
    $datos = [
        'id' => (int) $fila['id'],
        'titulo' => $fila['titulo'],
        'autor' => $fila['autor'],
        'editorial' => $fila['editorial'] ?? '',
        'anio' => $fila['anio'] !== null ? (string) $fila['anio'] : '',
        'isbn' => $fila['isbn'] ?? '',
        'area_id' => $fila['area_id'] !== null ? (int) $fila['area_id'] : null,
        'ubicacion' => $fila['ubicacion'] ?? '',
        'estado' => $fila['estado'],
    ];
}

$areas = db()->query('SELECT id, nombre FROM areas_conocimiento ORDER BY nombre')->fetchAll();

// Listado con filtros opcionales
$filtroEstado = is_string($_GET['estado'] ?? null) && array_key_exists($_GET['estado'], ESTADOS_LIBRO) ? $_GET['estado'] : '';
$sql = 'SELECT l.id, l.titulo, l.autor, l.anio, l.estado, l.ubicacion, ar.nombre AS area,
               COUNT(r.id) AS total_recomendaciones
          FROM libros l
          LEFT JOIN areas_conocimiento ar ON ar.id = l.area_id
          LEFT JOIN recomendaciones r ON r.libro_id = l.id';
$parametros = [];
if ($filtroEstado !== '') {
    $sql .= ' WHERE l.estado = ?';
    $parametros[] = $filtroEstado;
}
$sql .= ' GROUP BY l.id, l.titulo, l.autor, l.anio, l.estado, l.ubicacion, ar.nombre ORDER BY l.titulo';
$st = db()->prepare($sql);
$st->execute($parametros);
$libros = $st->fetchAll();

$editando = $datos['id'] !== null;
$titulo = 'Libros';
$seccion = 'libros';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Libros</h1>

<section class="tarjeta" aria-labelledby="titulo-form">
    <h2 id="titulo-form"><?= $editando ? 'Editar libro' : 'Registrar libro' ?></h2>
    <?php require __DIR__ . '/../includes/resumen_errores.php'; ?>

    <form method="post" action="<?= e(url('admin/libros.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $datos['id'] ?>"><?php endif; ?>

        <div class="campo campo--ancho">
            <label for="titulo">Título <span class="obligatorio">(obligatorio)</span></label>
            <input type="text" id="titulo" name="titulo" value="<?= e($datos['titulo']) ?>"
                   required minlength="2" maxlength="200" <?= atributos_error($errores, 'titulo') ?>>
            <?= mensaje_error($errores, 'titulo') ?>
        </div>
        <div class="campo">
            <label for="autor">Autor o autores <span class="obligatorio">(obligatorio)</span></label>
            <input type="text" id="autor" name="autor" value="<?= e($datos['autor']) ?>"
                   required minlength="3" maxlength="150" <?= atributos_error($errores, 'autor') ?>>
            <?= mensaje_error($errores, 'autor') ?>
        </div>
        <div class="campo">
            <label for="editorial">Editorial</label>
            <input type="text" id="editorial" name="editorial" value="<?= e($datos['editorial']) ?>"
                   maxlength="120" <?= atributos_error($errores, 'editorial') ?>>
            <?= mensaje_error($errores, 'editorial') ?>
        </div>
        <div class="campo">
            <label for="anio">Año de publicación</label>
            <input type="number" id="anio" name="anio" value="<?= e($datos['anio']) ?>"
                   min="1900" max="<?= $anioActual ?>" step="1" inputmode="numeric" <?= atributos_error($errores, 'anio') ?>>
            <?= mensaje_error($errores, 'anio') ?>
        </div>
        <div class="campo">
            <label for="isbn">ISBN</label>
            <input type="text" id="isbn" name="isbn" value="<?= e($datos['isbn']) ?>" maxlength="17"
                   pattern="\d[\d\-]{8,15}[\dXx]" data-mensaje-patron="El ISBN solo admite números y guiones, por ejemplo 978-8441540583."
                   <?= atributos_error($errores, 'isbn') ?>>
            <?= mensaje_error($errores, 'isbn') ?>
        </div>
        <div class="campo">
            <label for="area_id">Área de conocimiento</label>
            <select id="area_id" name="area_id" <?= atributos_error($errores, 'area_id') ?>>
                <option value="">Sin área</option>
                <?php foreach ($areas as $ar): ?>
                    <option value="<?= (int) $ar['id'] ?>"<?= $datos['area_id'] === (int) $ar['id'] ? ' selected' : '' ?>><?= e($ar['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= mensaje_error($errores, 'area_id') ?>
        </div>
        <div class="campo">
            <label for="ubicacion">Ubicación (estante)</label>
            <input type="text" id="ubicacion" name="ubicacion" value="<?= e($datos['ubicacion']) ?>"
                   maxlength="50" placeholder="Ejemplo: A-01" <?= atributos_error($errores, 'ubicacion') ?>>
            <?= mensaje_error($errores, 'ubicacion') ?>
        </div>
        <div class="campo">
            <label for="estado">Estado <span class="obligatorio">(obligatorio)</span></label>
            <select id="estado" name="estado" required <?= atributos_error($errores, 'estado') ?>>
                <?php foreach (ESTADOS_LIBRO as $clave => $info): ?>
                    <option value="<?= e($clave) ?>"<?= $datos['estado'] === $clave ? ' selected' : '' ?>><?= e($info['texto']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= mensaje_error($errores, 'estado') ?>
        </div>
        <div class="acciones-formulario">
            <button type="submit" class="boton boton--primario"><?= $editando ? 'Guardar cambios' : 'Registrar libro' ?></button>
            <?php if ($editando): ?>
                <a class="boton" href="<?= e(url('admin/libros.php')) ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section aria-labelledby="titulo-lista">
    <h2 id="titulo-lista">Libros registrados (<?= count($libros) ?>)</h2>

    <form method="get" action="<?= e(url('admin/libros.php')) ?>" class="filtros">
        <div class="campo">
            <label for="filtro-libros">Filtrar la tabla</label>
            <input type="search" id="filtro-libros" data-filtrar-tabla="tabla-libros" aria-describedby="filtro-libros-estado">
            <p id="filtro-libros-estado" class="ayuda" aria-live="polite"></p>
        </div>
        <div class="campo">
            <label for="filtro-estado">Mostrar estado</label>
            <select id="filtro-estado" name="estado">
                <option value="">Todos</option>
                <?php foreach (ESTADOS_LIBRO as $clave => $info): ?>
                    <option value="<?= e($clave) ?>"<?= $filtroEstado === $clave ? ' selected' : '' ?>><?= e($info['texto']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <button type="submit" class="boton">Aplicar</button>
        </div>
    </form>

    <?php if (!$libros): ?>
        <p class="sin-resultados">No hay libros con ese criterio.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table id="tabla-libros">
                <caption class="visualmente-oculto">Listado de libros</caption>
                <thead>
                    <tr>
                        <th scope="col">Título</th>
                        <th scope="col">Autor</th>
                        <th scope="col">Área</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Recom.</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($libros as $l): ?>
                        <tr>
                            <th scope="row"><?= e($l['titulo']) ?><?= $l['anio'] ? ' <span class="texto-suave">(' . (int) $l['anio'] . ')</span>' : '' ?></th>
                            <td><?= e($l['autor']) ?></td>
                            <td><?= e($l['area'] ?? 'Sin área') ?></td>
                            <td><?= etiqueta_estado($l['estado']) ?></td>
                            <td><?= (int) $l['total_recomendaciones'] ?></td>
                            <td>
                                <div class="celda-acciones">
                                    <a class="boton boton--pequeno" href="<?= e(url('admin/libros.php?editar=' . (int) $l['id'])) ?>">
                                        Editar<span class="visualmente-oculto"> <?= e($l['titulo']) ?></span>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/libros.php')) ?>"
                                          data-confirmar="¿Eliminar el libro «<?= e($l['titulo']) ?>»? También se eliminarán sus recomendaciones.">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                                        <button type="submit" class="boton boton--pequeno boton--peligro">
                                            Eliminar<span class="visualmente-oculto"> <?= e($l['titulo']) ?></span>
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
