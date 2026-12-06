<?php
/**
 * CRUD de carreras.
 *   GET  carreras.php            -> listado + formulario vacío (registrar)
 *   GET  carreras.php?editar=ID  -> listado + formulario con datos (actualizar)
 *   POST accion=guardar          -> inserta o actualiza
 *   POST accion=eliminar         -> elimina
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$errores = [];
$datos = ['id' => null, 'nombre' => '', 'descripcion' => ''];

/* ----------------------------- POST ----------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = post_texto('accion');

    if ($accion === 'eliminar') {
        $id = entero($_POST['id'] ?? null);
        try {
            $st = db()->prepare('DELETE FROM carreras WHERE id = ?');
            $st->execute([$id]);
            flash($st->rowCount() ? 'exito' : 'error', $st->rowCount() ? 'Carrera eliminada correctamente.' : 'La carrera no existe.');
        } catch (PDOException $ex) {
            // 1451: la clave foránea impide borrar (tiene asignaturas)
            if (($ex->errorInfo[1] ?? 0) === 1451) {
                flash('error', 'No se puede eliminar la carrera porque tiene asignaturas registradas. Elimine o mueva primero sus asignaturas.');
            } else {
                throw $ex;
            }
        }
        redirigir('admin/carreras.php');
    }

    if ($accion === 'guardar') {
        $datos['id'] = entero($_POST['id'] ?? null);
        $datos['nombre'] = post_texto('nombre');
        $datos['descripcion'] = post_texto('descripcion');

        validar_texto($errores, 'nombre', $datos['nombre'], 'Nombre', 120, true, 3);
        validar_texto($errores, 'descripcion', $datos['descripcion'], 'Descripción', 1000, false);

        if (!$errores) {
            try {
                if ($datos['id']) {
                    $st = db()->prepare('UPDATE carreras SET nombre = ?, descripcion = ? WHERE id = ?');
                    $st->execute([$datos['nombre'], $datos['descripcion'] ?: null, $datos['id']]);
                    flash('exito', 'Carrera actualizada correctamente.');
                } else {
                    $st = db()->prepare('INSERT INTO carreras (nombre, descripcion) VALUES (?, ?)');
                    $st->execute([$datos['nombre'], $datos['descripcion'] ?: null]);
                    flash('exito', 'Carrera registrada correctamente.');
                }
                redirigir('admin/carreras.php');
            } catch (PDOException $ex) {
                // 1062: valor duplicado en una columna UNIQUE
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errores['nombre'] = 'Ya existe una carrera con ese nombre.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

/* ------------------------ GET ?editar=ID ------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['editar'])) {
    $st = db()->prepare('SELECT id, nombre, descripcion FROM carreras WHERE id = ?');
    $st->execute([entero($_GET['editar'])]);
    $fila = $st->fetch();
    if (!$fila) {
        flash('error', 'La carrera que intenta editar no existe.');
        redirigir('admin/carreras.php');
    }
    $datos = ['id' => (int) $fila['id'], 'nombre' => $fila['nombre'], 'descripcion' => $fila['descripcion'] ?? ''];
}

/* --------------------------- Listado --------------------------- */
$carreras = db()->query(
    'SELECT c.id, c.nombre, c.descripcion, COUNT(a.id) AS total_asignaturas
       FROM carreras c
       LEFT JOIN asignaturas a ON a.carrera_id = c.id
      GROUP BY c.id, c.nombre, c.descripcion
      ORDER BY c.nombre'
)->fetchAll();

$editando = $datos['id'] !== null;
$titulo = 'Carreras';
$seccion = 'carreras';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Carreras</h1>

<section class="tarjeta" aria-labelledby="titulo-form">
    <h2 id="titulo-form"><?= $editando ? 'Editar carrera' : 'Registrar carrera' ?></h2>
    <?php require __DIR__ . '/../includes/resumen_errores.php'; ?>

    <form method="post" action="<?= e(url('admin/carreras.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $datos['id'] ?>"><?php endif; ?>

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
            <button type="submit" class="boton boton--primario"><?= $editando ? 'Guardar cambios' : 'Registrar carrera' ?></button>
            <?php if ($editando): ?>
                <a class="boton" href="<?= e(url('admin/carreras.php')) ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section aria-labelledby="titulo-lista">
    <div class="encabezado-pagina">
        <h2 id="titulo-lista">Carreras registradas (<?= count($carreras) ?>)</h2>
    </div>
    <div class="campo">
        <label for="filtro-carreras">Filtrar la tabla</label>
        <input type="search" id="filtro-carreras" data-filtrar-tabla="tabla-carreras" aria-describedby="filtro-carreras-estado">
        <p id="filtro-carreras-estado" class="ayuda" aria-live="polite"></p>
    </div>

    <?php if (!$carreras): ?>
        <p class="sin-resultados">No hay carreras registradas.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table id="tabla-carreras">
                <caption class="visualmente-oculto">Listado de carreras</caption>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Asignaturas</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($carreras as $c): ?>
                        <tr>
                            <th scope="row"><?= e($c['nombre']) ?></th>
                            <td><?= e($c['descripcion']) ?></td>
                            <td><a href="<?= e(url('admin/asignaturas.php?carrera=' . (int) $c['id'])) ?>"><?= (int) $c['total_asignaturas'] ?><span class="visualmente-oculto"> asignaturas de <?= e($c['nombre']) ?></span></a></td>
                            <td>
                                <div class="celda-acciones">
                                    <a class="boton boton--pequeno" href="<?= e(url('admin/carreras.php?editar=' . (int) $c['id'])) ?>">
                                        Editar<span class="visualmente-oculto"> <?= e($c['nombre']) ?></span>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/carreras.php')) ?>"
                                          data-confirmar="¿Eliminar la carrera «<?= e($c['nombre']) ?>»?">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="boton boton--pequeno boton--peligro">
                                            Eliminar<span class="visualmente-oculto"> <?= e($c['nombre']) ?></span>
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
