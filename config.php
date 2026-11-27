<?php
// Valores por defecto pensados para XAMPP. Se pueden cambiar con variables de entorno
// sin tocar el código (por ejemplo DB_CLAVE si tu root tiene contraseña).

return [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_puerto' => getenv('DB_PUERTO') ?: '3306',
    'db_nombre' => getenv('DB_NOMBRE') ?: 'tienda_vinilos',
    'db_usuario' => getenv('DB_USUARIO') ?: 'root',
    'db_clave' => getenv('DB_CLAVE') ?: '',

    // Carpeta desde la que se sirve public/. Vacío con "php -S ... -t public".
    // Con XAMPP en htdocs/tienda-php sería '/tienda-php/public'.
    'url_base' => getenv('URL_BASE') ?: '',
];
