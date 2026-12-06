<?php
/**
 * Cambio de contraseña del administrador que inició sesión.
 */
require __DIR__ . '/../includes/bootstrap.php';
requerir_login();

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $actual    = is_string($_POST['clave_actual'] ?? null) ? $_POST['clave_actual'] : '';
    $nueva     = is_string($_POST['clave_nueva'] ?? null) ? $_POST['clave_nueva'] : '';
    $confirmar = is_string($_POST['clave_confirmar'] ?? null) ? $_POST['clave_confirmar'] : '';

    $st = db()->prepare('SELECT password_hash FROM usuarios WHERE id = ?');
    $st->execute([usuario_actual()['id']]);
    $hash = (string) $st->fetchColumn();

    if (!password_verify($actual, $hash)) {
        $errores['clave_actual'] = 'La contraseña actual no es correcta.';
    }
    if (mb_strlen($nueva) < 8 || !preg_match('/\d/', $nueva) || !preg_match('/[A-Za-z]/', $nueva)) {
        $errores['clave_nueva'] = 'La nueva contraseña debe tener al menos 8 caracteres, con letras y números.';
    }
    if ($nueva !== $confirmar) {
        $errores['clave_confirmar'] = 'La confirmación no coincide con la nueva contraseña.';
    }

    if (!$errores) {
        $st = db()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
        $st->execute([password_hash($nueva, PASSWORD_DEFAULT), usuario_actual()['id']]);
        flash('exito', 'Contraseña actualizada correctamente.');
        redirigir('admin/cuenta.php');
    }
}

$titulo = 'Mi cuenta';
$seccion = 'cuenta';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<h1>Mi cuenta</h1>

<section class="tarjeta formulario-angosto" aria-labelledby="titulo-clave">
    <h2 id="titulo-clave">Cambiar contraseña</h2>
    <?php require __DIR__ . '/../includes/resumen_errores.php'; ?>

    <form method="post" action="<?= e(url('admin/cuenta.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <div class="campo campo--ancho">
            <label for="clave_actual">Contraseña actual <span class="obligatorio">(obligatorio)</span></label>
            <input type="password" id="clave_actual" name="clave_actual" required autocomplete="current-password"
                   <?= atributos_error($errores, 'clave_actual') ?>>
            <?= mensaje_error($errores, 'clave_actual') ?>
        </div>
        <div class="campo campo--ancho">
            <label for="clave_nueva">Nueva contraseña <span class="obligatorio">(obligatorio)</span></label>
            <input type="password" id="clave_nueva" name="clave_nueva" required minlength="8" autocomplete="new-password"
                   pattern="(?=.*\d)(?=.*[A-Za-z]).{8,}" data-mensaje-patron="Use al menos 8 caracteres, con letras y números."
                   <?= atributos_error($errores, 'clave_nueva') ?>>
            <p class="ayuda">Mínimo 8 caracteres, con letras y números.</p>
            <?= mensaje_error($errores, 'clave_nueva') ?>
        </div>
        <div class="campo campo--ancho">
            <label for="clave_confirmar">Confirmar nueva contraseña <span class="obligatorio">(obligatorio)</span></label>
            <input type="password" id="clave_confirmar" name="clave_confirmar" required autocomplete="new-password"
                   <?= atributos_error($errores, 'clave_confirmar') ?>>
            <?= mensaje_error($errores, 'clave_confirmar') ?>
        </div>
        <div class="acciones-formulario">
            <button type="submit" class="boton boton--primario">Cambiar contraseña</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
