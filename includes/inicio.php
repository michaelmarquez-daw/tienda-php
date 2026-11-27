<?php
// Todas las páginas de public/ empiezan con require de este archivo.

define('RAIZ', dirname(__DIR__));

$config = require RAIZ . '/config.php';
define('URL_BASE', rtrim($config['url_base'], '/'));

require RAIZ . '/includes/funciones.php';
require RAIZ . '/includes/conexion.php';
require RAIZ . '/includes/csrf.php';
require RAIZ . '/includes/auth.php';
require RAIZ . '/includes/carrito.php';
require RAIZ . '/includes/discos.php';
require RAIZ . '/includes/pedidos.php';
require RAIZ . '/includes/portada.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Para cualquier excepción que no se capture: el detalle va al log y no a la pantalla
set_exception_handler(function (Throwable $error) {
    error_log((string) $error);
    mostrar_error(500, 'Ha habido un error inesperado. Prueba otra vez en un momento.');
});

try {
    $pdo = conectar($config);
} catch (PDOException $error) {
    error_log('Error de conexión: ' . $error->getMessage());
    mostrar_error(500, 'No se puede conectar con la base de datos. Comprueba que MySQL está arrancado en XAMPP y que has importado sql/esquema.sql.');
}

// Se comprueba aquí para que ningún formulario POST se quede sin la verificación
if (es_post()) {
    comprobar_csrf();
}
