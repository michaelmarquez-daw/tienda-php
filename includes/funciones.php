<?php

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function url(string $ruta = ''): string
{
    return URL_BASE . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

function es_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// Si alguien manda campo[]=x en vez de un texto, se trata como vacío
function texto_post(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function entero(mixed $valor): ?int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT);
    return $numero === false ? null : $numero;
}

function precio(float|string $cantidad): string
{
    return number_format((float) $cantidad, 2, ',', '.') . ' €';
}

function fecha(string $fechaSql): string
{
    return date('d/m/Y H:i', strtotime($fechaSql));
}

// Para los formularios: marca el campo como inválido y lo enlaza con su mensaje
function atributos_error(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? 'aria-invalid="true" aria-describedby="error-' . e($campo) . '"' : '';
}

function mensaje_error(array $errores, string $campo): string
{
    if (!isset($errores[$campo])) {
        return '';
    }
    return '<p class="error" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>';
}

// Para los menús: marca el enlace de la página en la que estás.
// Cada página pone $seccion antes de incluir la cabecera.
function marcar_actual(string $seccion, string $enlace): string
{
    return $seccion === $enlace ? ' aria-current="page"' : '';
}

function avisar(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'texto' => $texto];
}

function recoger_avisos(): array
{
    $avisos = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $avisos;
}

function mostrar_error(int $codigo, string $mensaje): never
{
    http_response_code($codigo);
    $titulo = $codigo === 404 ? 'No encontrado' : 'Error';
    require RAIZ . '/includes/cabecera.php';
    echo '<h1>' . e($titulo) . '</h1><p>' . e($mensaje) . '</p>';
    echo '<p><a href="' . e(url()) . '">Volver al catálogo</a></p>';
    require RAIZ . '/includes/pie.php';
    exit;
}
