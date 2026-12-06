<?php
/**
 * Resumen de errores de validación del servidor.
 * Se muestra arriba del formulario con enlaces a cada campo con error
 * (WCAG 3.3.1 Identificación de errores). Usa la variable $errores.
 */
if (!empty($errores)): ?>
    <div class="resumen-errores" role="alert" tabindex="-1" id="resumen-errores">
        <h2>No se pudo guardar. Revise <?= count($errores) === 1 ? 'el siguiente campo' : 'los siguientes campos' ?>:</h2>
        <ul>
            <?php foreach ($errores as $campo => $mensaje): ?>
                <li><a href="#<?= e($campo) ?>"><?= e($mensaje) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
