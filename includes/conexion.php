<?php

function conectar(array $config): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_puerto'],
        $config['db_nombre']
    );

    return new PDO($dsn, $config['db_usuario'], $config['db_clave'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Prepares reales en el servidor, no simulados por PDO
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
