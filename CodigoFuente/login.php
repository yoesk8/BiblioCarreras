<?php
require __DIR__ . '/includes/bootstrap.php';

if (usuario_actual()) {
    redirigir('admin/index.php');
}

$errores = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $email = post_texto('email');
    $clave = $_POST['clave'] ?? '';
    $clave = is_string($clave) ? $clave : '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Ingrese un correo electrónico válido.';
    }
    if ($clave === '') {
        $errores['clave'] = 'Ingrese su contraseña.';
    }

    if (!$errores) {
        if (iniciar_sesion($email, $clave)) {
            flash('exito', 'Bienvenido al panel de administración.');
            redirigir('admin/index.php');
        }
        // Mensaje genérico: no revela si el correo existe
        $errores['general'] = 'Correo o contraseña incorrectos.';
    }
}

$titulo = 'Acceso bibliotecario';
$seccion = 'login';
require __DIR__ . '/includes/header.php';
?>
<section class="tarjeta formulario-angosto" aria-labelledby="titulo-login">
    <h1 id="titulo-login">Acceso bibliotecario</h1>
    <p>Ingrese con su cuenta para administrar carreras, asignaturas, libros y recomendaciones.</p>

    <?php if (isset($errores['general'])): ?>
        <div class="aviso aviso--error" role="alert"><span aria-hidden="true">✖</span> <?= e($errores['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="formulario" data-validar novalidate>
        <?= campo_csrf() ?>
        <div class="campo">
            <label for="email">Correo electrónico <span class="obligatorio">(obligatorio)</span></label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required
                   autocomplete="username" maxlength="150" <?= atributos_error($errores, 'email') ?>>
            <?= mensaje_error($errores, 'email') ?>
        </div>
        <div class="campo">
            <label for="clave">Contraseña <span class="obligatorio">(obligatorio)</span></label>
            <input type="password" id="clave" name="clave" required autocomplete="current-password"
                   <?= atributos_error($errores, 'clave') ?>>
            <?= mensaje_error($errores, 'clave') ?>
        </div>
        <button type="submit" class="boton boton--primario">Ingresar</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
