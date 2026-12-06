<?php
/**
 * CRUD de áreas de conocimiento (clasificación de los libros).
 * Misma estructura que carreras.php.
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$errores = [];
$datos = ['id' => null, 'nombre' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = post_texto('accion');

    if ($accion === 'eliminar') {
        // Los libros del área quedan sin área (ON DELETE SET NULL)
        $st = db()->prepare('DELETE FROM areas_conocimiento WHERE id = ?');
        $st->execute([entero($_POST['id'] ?? null)]);
        flash($st->rowCount() ? 'exito' : 'error', $st->rowCount() ? 'Área eliminada. Sus libros quedaron sin área asignada.' : 'El área no existe.');
        redirigir('admin/areas.php');
    }

    if ($accion === 'guardar') {
        $datos['id'] = entero($_POST['id'] ?? null);
        $datos['nombre'] = post_texto('nombre');
        validar_texto($errores, 'nombre', $datos['nombre'], 'Nombre', 100, true, 3);

        if (!$errores) {
            try {
                if ($datos['id']) {
                    $st = db()->prepare('UPDATE areas_conocimiento SET nombre = ? WHERE id = ?');
                    $st->execute([$datos['nombre'], $datos['id']]);
                    flash('exito', 'Área actualizada correctamente.');
                } else {
                    $st = db()->prepare('INSERT INTO areas_conocimiento (nombre) VALUES (?)');
                    $st->execute([$datos['nombre']]);
                    flash('exito', 'Área registrada correctamente.');
                }
                redirigir('admin/areas.php');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errores['nombre'] = 'Ya existe un área con ese nombre.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['editar'])) {
    $st = db()->prepare('SELECT id, nombre FROM areas_conocimiento WHERE id = ?');
    $st->execute([entero($_GET['editar'])]);
    $fila = $st->fetch();
    if (!$fila) {
        flash('error', 'El área que intenta editar no existe.');
        redirigir('admin/areas.php');
    }
    $datos = ['id' => (int) $fila['id'], 'nombre' => $fila['nombre']];
}

$areas = db()->query(
    'SELECT ar.id, ar.nombre, COUNT(l.id) AS total_libros
       FROM areas_conocimiento ar
       LEFT JOIN libros l ON l.area_id = ar.id
      GROUP BY ar.id, ar.nombre
      ORDER BY ar.nombre'
)->fetchAll();

$editando = $datos['id'] !== null;
$titulo = 'Áreas de conocimiento';
$seccion = 'areas';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Áreas de conocimiento</h1>

<section class="tarjeta" aria-labelledby="titulo-form">
    <h2 id="titulo-form"><?= $editando ? 'Editar área' : 'Registrar área' ?></h2>
    <?php require __DIR__ . '/../includes/resumen_errores.php'; ?>

    <form method="post" action="<?= e(url('admin/areas.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $datos['id'] ?>"><?php endif; ?>

        <div class="campo campo--ancho">
            <label for="nombre">Nombre <span class="obligatorio">(obligatorio)</span></label>
            <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>"
                   required minlength="3" maxlength="100" <?= atributos_error($errores, 'nombre') ?>>
            <?= mensaje_error($errores, 'nombre') ?>
        </div>
        <div class="acciones-formulario">
            <button type="submit" class="boton boton--primario"><?= $editando ? 'Guardar cambios' : 'Registrar área' ?></button>
            <?php if ($editando): ?>
                <a class="boton" href="<?= e(url('admin/areas.php')) ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section aria-labelledby="titulo-lista">
    <h2 id="titulo-lista">Áreas registradas (<?= count($areas) ?>)</h2>
    <?php if (!$areas): ?>
        <p class="sin-resultados">No hay áreas registradas.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table id="tabla-areas">
                <caption class="visualmente-oculto">Listado de áreas de conocimiento</caption>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Libros</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($areas as $ar): ?>
                        <tr>
                            <th scope="row"><?= e($ar['nombre']) ?></th>
                            <td><?= (int) $ar['total_libros'] ?></td>
                            <td>
                                <div class="celda-acciones">
                                    <a class="boton boton--pequeno" href="<?= e(url('admin/areas.php?editar=' . (int) $ar['id'])) ?>">
                                        Editar<span class="visualmente-oculto"> <?= e($ar['nombre']) ?></span>
                                    </a>
                                    <form method="post" action="<?= e(url('admin/areas.php')) ?>"
                                          data-confirmar="¿Eliminar el área «<?= e($ar['nombre']) ?>»? Sus libros quedarán sin área.">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $ar['id'] ?>">
                                        <button type="submit" class="boton boton--pequeno boton--peligro">
                                            Eliminar<span class="visualmente-oculto"> <?= e($ar['nombre']) ?></span>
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
