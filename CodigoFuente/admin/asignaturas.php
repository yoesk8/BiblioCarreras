<?php
/**
 * CRUD de asignaturas. Cada asignatura pertenece a una carrera.
 * El listado se puede filtrar por carrera con ?carrera=ID.
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$errores = [];
$datos = ['id' => null, 'carrera_id' => entero($_GET['carrera'] ?? null), 'nombre' => '', 'semestre' => '', 'descripcion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = post_texto('accion');

    if ($accion === 'eliminar') {
        // Sus recomendaciones se eliminan en cascada (ON DELETE CASCADE)
        $st = db()->prepare('DELETE FROM asignaturas WHERE id = ?');
        $st->execute([entero($_POST['id'] ?? null)]);
        flash($st->rowCount() ? 'exito' : 'error', $st->rowCount() ? 'Asignatura eliminada junto con sus recomendaciones.' : 'La asignatura no existe.');
        redirigir('admin/asignaturas.php');
    }

    if ($accion === 'guardar') {
        $datos['id'] = entero($_POST['id'] ?? null);
        $datos['carrera_id'] = entero($_POST['carrera_id'] ?? null);
        $datos['nombre'] = post_texto('nombre');
        $datos['semestre'] = post_texto('semestre');
        $datos['descripcion'] = post_texto('descripcion');
        $semestre = entero($datos['semestre']);

        if (!existe_id('carreras', $datos['carrera_id'])) {
            $errores['carrera_id'] = 'Seleccione una carrera de la lista.';
        }
        validar_texto($errores, 'nombre', $datos['nombre'], 'Nombre', 120, true, 3);
        validar_rango($errores, 'semestre', $semestre, 'Semestre', 1, 10);
        validar_texto($errores, 'descripcion', $datos['descripcion'], 'Descripción', 1000, false);

        if (!$errores) {
            try {
                $valores = [$datos['carrera_id'], $datos['nombre'], $semestre, $datos['descripcion'] ?: null];
                if ($datos['id']) {
                    $st = db()->prepare('UPDATE asignaturas SET carrera_id = ?, nombre = ?, semestre = ?, descripcion = ? WHERE id = ?');
                    $st->execute([...$valores, $datos['id']]);
                    flash('exito', 'Asignatura actualizada correctamente.');
                } else {
                    $st = db()->prepare('INSERT INTO asignaturas (carrera_id, nombre, semestre, descripcion) VALUES (?, ?, ?, ?)');
                    $st->execute($valores);
                    flash('exito', 'Asignatura registrada correctamente.');
                }
                redirigir('admin/asignaturas.php?carrera=' . $datos['carrera_id']);
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errores['nombre'] = 'Esa carrera ya tiene una asignatura con ese nombre.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['editar'])) {
    $st = db()->prepare('SELECT id, carrera_id, nombre, semestre, descripcion FROM asignaturas WHERE id = ?');
    $st->execute([entero($_GET['editar'])]);
    $fila = $st->fetch();
    if (!$fila) {
        flash('error', 'La asignatura que intenta editar no existe.');
        redirigir('admin/asignaturas.php');
    }
    $datos = [
        'id' => (int) $fila['id'],
        'carrera_id' => (int) $fila['carrera_id'],
        'nombre' => $fila['nombre'],
        'semestre' => (string) $fila['semestre'],
        'descripcion' => $fila['descripcion'] ?? '',
    ];
}

$carreras = db()->query('SELECT id, nombre FROM carreras ORDER BY nombre')->fetchAll();

// Listado, filtrado opcionalmente por carrera
$filtroCarrera = entero($_GET['carrera'] ?? null);
$sql = 'SELECT a.id, a.nombre, a.semestre, c.nombre AS carrera, COUNT(r.id) AS total_recomendaciones
          FROM asignaturas a
          JOIN carreras c ON c.id = a.carrera_id
          LEFT JOIN recomendaciones r ON r.asignatura_id = a.id';
$parametros = [];
if ($filtroCarrera) {
    $sql .= ' WHERE a.carrera_id = ?';
    $parametros[] = $filtroCarrera;
}
$sql .= ' GROUP BY a.id, a.nombre, a.semestre, c.nombre ORDER BY c.nombre, a.semestre, a.nombre';
$st = db()->prepare($sql);
$st->execute($parametros);
$asignaturas = $st->fetchAll();

$editando = $datos['id'] !== null;
$titulo = 'Asignaturas';
$seccion = 'asignaturas';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Asignaturas</h1>

<?php if (!$carreras): ?>
    <p class="aviso aviso--info"><span aria-hidden="true">ℹ</span> Primero registre al menos una <a href="<?= e(url('admin/carreras.php')) ?>">carrera</a>.</p>
<?php else: ?>
<section class="tarjeta" aria-labelledby="titulo-form">
    <h2 id="titulo-form"><?= $editando ? 'Editar asignatura' : 'Registrar asignatura' ?></h2>
    <?php require __DIR__ . '/../includes/resumen_errores.php'; ?>

    <form method="post" action="<?= e(url('admin/asignaturas.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $datos['id'] ?>"><?php endif; ?>

        <div class="campo">
            <label for="carrera_id">Carrera <span class="obligatorio">(obligatorio)</span></label>
            <select id="carrera_id" name="carrera_id" required <?= atributos_error($errores, 'carrera_id') ?>>
                <option value="">Seleccione una carrera</option>
                <?php foreach ($carreras as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $datos['carrera_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= mensaje_error($errores, 'carrera_id') ?>
        </div>
        <div class="campo">
            <label for="semestre">Semestre <span class="obligatorio">(obligatorio, 1 a 10)</span></label>
            <input type="number" id="semestre" name="semestre" value="<?= e($datos['semestre']) ?>"
                   required min="1" max="10" step="1" inputmode="numeric" <?= atributos_error($errores, 'semestre') ?>>
            <?= mensaje_error($errores, 'semestre') ?>
        </div>
        <div class="campo campo--ancho">
            <label for="nombre">Nombre <span class="obligatorio">(obligatorio)</span></label>
            <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>"
                   required minlength="3" maxlength="120" <?= atributos_error($errores, 'nombre') ?>>
            <?= mensaje_error($errores, 'nombre') ?>
        </div>
        <div class="campo campo--ancho">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" maxlength="1000" data-contador
                      <?= atributos_error($errores, 'descripcion') ?>><?= e($datos['descripcion']) ?></textarea>
            <?= mensaje_error($errores, 'descripcion') ?>
        </div>
        <div class="acciones-formulario">
            <button type="submit" class="boton boton--primario"><?= $editando ? 'Guardar cambios' : 'Registrar asignatura' ?></button>
            <?php if ($editando): ?>
                <a class="boton" href="<?= e(url('admin/asignaturas.php')) ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php endif; ?>

<section aria-labelledby="titulo-lista">
    <h2 id="titulo-lista">Asignaturas registradas (<?= count($asignaturas) ?>)</h2>

    <form method="get" action="<?= e(url('admin/asignaturas.php')) ?>" class="filtros">
        <div class="campo">
            <label for="filtro-asignaturas">Filtrar la tabla</label>
            <input type="search" id="filtro-asignaturas" data-filtrar-tabla="tabla-asignaturas" aria-describedby="filtro-asignaturas-estado">
            <p id="filtro-asignaturas-estado" class="ayuda" aria-live="polite"></p>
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

    <?php if (!$asignaturas): ?>
        <p class="sin-resultados">No hay asignaturas registradas.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table id="tabla-asignaturas">
                <caption class="visualmente-oculto">Listado de asignaturas</caption>
                <thead>
                    <tr>
                        <th scope="col">Asignatura</th>
                        <th scope="col">Carrera</th>
                        <th scope="col">Semestre</th>
                        <th scope="col">Recomendaciones</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($asignaturas as $a): ?>
                        <tr>
                            <th scope="row"><?= e($a['nombre']) ?></th>
                            <td><?= e($a['carrera']) ?></td>
                            <td><?= (int) $a['semestre'] ?></td>
                            <td><?= (int) $a['total_recomendaciones'] ?></td>
                            <td>
                                <div class="celda-acciones">
                                    <a class="boton boton--pequeno" href="<?= e(url('admin/asignaturas.php?editar=' . (int) $a['id'])) ?>">
                                        Editar<span class="visualmente-oculto"> <?= e($a['nombre']) ?></span>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/asignaturas.php')) ?>"
                                          data-confirmar="¿Eliminar la asignatura «<?= e($a['nombre']) ?>»? También se eliminarán sus recomendaciones.">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button type="submit" class="boton boton--pequeno boton--peligro">
                                            Eliminar<span class="visualmente-oculto"> <?= e($a['nombre']) ?></span>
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
