<?php
require __DIR__ . '/../includes/inicio.php';

// Salir es un POST con token: un enlace o una imagen en otra web no puede cerrarte la sesión
if (es_post()) {
    cerrar_sesion();
}
redirigir('');
