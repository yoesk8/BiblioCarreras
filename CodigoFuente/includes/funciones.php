<?php
/**
 * Funciones de utilidad usadas en toda la aplicación:
 * escape de HTML, rutas, redirecciones, mensajes flash, protección CSRF
 * y validación de datos recibidos desde los formularios.
 */

declare(strict_types=1);

/** Escapa texto para mostrarlo de forma segura dentro de HTML. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construye una URL a partir de la ruta base configurada. */
function url(string $ruta = ''): string
{
    global $CONFIG;
    return rtrim($CONFIG['app']['base_url'], '/') . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

/* ---------------------------------------------------------------
 * Mensajes flash: se guardan en la sesión y se muestran una vez
 * en la siguiente página (patrón Post/Redirect/Get).
 * ------------------------------------------------------------- */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtener_flash(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

/* ---------------------------------------------------------------
 * Protección CSRF para los formularios que envían datos por POST.
 * ------------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        exit('La sesión del formulario expiró. Vuelva atrás y recargue la página.');
    }
}

/* ---------------------------------------------------------------
 * Lectura y validación de datos de entrada.
 * ------------------------------------------------------------- */

/** Devuelve un texto recortado de $_POST (o cadena vacía). */
function post_texto(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

/** Devuelve un entero de $_GET o $_POST, o null si no es válido. */
function entero(mixed $valor): ?int
{
    if (is_int($valor)) {
        return $valor;
    }
    if (is_string($valor) && preg_match('/^\d+$/', trim($valor))) {
        return (int) $valor;
    }
    return null;
}

/**
 * Valida un texto obligatorio con longitud máxima.
 * Agrega el mensaje de error al arreglo $errores si no es válido.
 */
function validar_texto(array &$errores, string $campo, string $valor, string $etiqueta, int $max, bool $obligatorio = true, int $min = 0): void
{
    $largo = mb_strlen($valor);
    if ($obligatorio && $valor === '') {
        $errores[$campo] = "El campo «{$etiqueta}» es obligatorio.";
    } elseif ($valor !== '' && $largo < $min) {
        $errores[$campo] = "El campo «{$etiqueta}» debe tener al menos {$min} caracteres.";
    } elseif ($largo > $max) {
        $errores[$campo] = "El campo «{$etiqueta}» admite como máximo {$max} caracteres.";
    }
}

/** Valida que un entero esté dentro de un rango. */
function validar_rango(array &$errores, string $campo, ?int $valor, string $etiqueta, int $min, int $max, bool $obligatorio = true): void
{
    if ($valor === null) {
        if ($obligatorio) {
            $errores[$campo] = "Seleccione o ingrese un valor válido en «{$etiqueta}».";
        }
    } elseif ($valor < $min || $valor > $max) {
        $errores[$campo] = "«{$etiqueta}» debe estar entre {$min} y {$max}.";
    }
}

/** Comprueba si existe un registro con ese id en la tabla indicada (lista blanca). */
function existe_id(string $tabla, ?int $id): bool
{
    $permitidas = ['carreras', 'asignaturas', 'libros', 'areas_conocimiento', 'recomendaciones'];
    if ($id === null || !in_array($tabla, $permitidas, true)) {
        return false;
    }
    $st = db()->prepare("SELECT 1 FROM {$tabla} WHERE id = ?");
    $st->execute([$id]);
    return (bool) $st->fetchColumn();
}

/* ---------------------------------------------------------------
 * Ayudas para formularios accesibles.
 * Muestran el mensaje de error de un campo y los atributos ARIA.
 * ------------------------------------------------------------- */
function atributos_error(array $errores, string $campo): string
{
    if (!isset($errores[$campo])) {
        return 'aria-describedby="' . e($campo) . '-error"';
    }
    return 'aria-invalid="true" aria-describedby="' . e($campo) . '-error"';
}

function mensaje_error(array $errores, string $campo): string
{
    $texto = $errores[$campo] ?? '';
    return '<p class="error-campo" id="' . e($campo) . '-error" aria-live="polite">' . e($texto) . '</p>';
}

/* ---------------------------------------------------------------
 * Presentación del estado de un libro: texto + icono + clase.
 * La información nunca depende solo del color (WCAG 1.4.1).
 * ------------------------------------------------------------- */
const ESTADOS_LIBRO = [
    'disponible'    => ['texto' => 'Disponible',    'icono' => '✔'],
    'prestado'      => ['texto' => 'Prestado',      'icono' => '⏳'],
    'en_reparacion' => ['texto' => 'En reparación', 'icono' => '🛠'],
];

function etiqueta_estado(string $estado): string
{
    $info = ESTADOS_LIBRO[$estado] ?? ['texto' => $estado, 'icono' => '•'];
    return '<span class="estado estado--' . e($estado) . '">'
        . '<span aria-hidden="true">' . $info['icono'] . '</span> '
        . e($info['texto']) . '</span>';
}

const TIPOS_RECOMENDACION = [
    'basica'         => 'Básica',
    'complementaria' => 'Complementaria',
];

function etiqueta_tipo(string $tipo): string
{
    return '<span class="tipo tipo--' . e($tipo) . '">' . e(TIPOS_RECOMENDACION[$tipo] ?? $tipo) . '</span>';
}
