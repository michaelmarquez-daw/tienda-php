<?php

function obtener_generos(PDO $pdo): array
{
    return $pdo->query('SELECT id, nombre FROM generos ORDER BY nombre')->fetchAll();
}

function buscar_discos(PDO $pdo, string $texto, ?int $generoId): array
{
    $sql = 'SELECT d.id, d.titulo, d.artista, d.precio, d.stock, d.portada, g.nombre AS genero
            FROM discos d JOIN generos g ON g.id = d.genero_id
            WHERE 1 = 1';
    $parametros = [];

    if ($texto !== '') {
        // % y _ son comodines de LIKE: se escapan para buscar el texto tal cual
        $patron = '%' . addcslashes($texto, '%_\\') . '%';
        $sql .= ' AND (d.titulo LIKE :titulo OR d.artista LIKE :artista)';
        $parametros['titulo'] = $patron;
        $parametros['artista'] = $patron;
    }
    if ($generoId !== null) {
        $sql .= ' AND d.genero_id = :genero';
        $parametros['genero'] = $generoId;
    }
    $sql .= ' ORDER BY d.artista, d.titulo';

    $consulta = $pdo->prepare($sql);
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function obtener_disco(PDO $pdo, int $id): ?array
{
    $consulta = $pdo->prepare(
        'SELECT d.*, g.nombre AS genero FROM discos d JOIN generos g ON g.id = d.genero_id WHERE d.id = ?'
    );
    $consulta->execute([$id]);
    return $consulta->fetch() ?: null;
}

function listar_portadas(): array
{
    $archivos = glob(RAIZ . '/public/img/portadas/*.svg');
    return array_map('basename', $archivos);
}

// Devuelve los datos limpios y la lista de errores por campo
function validar_disco(array $entrada, array $generos, array $portadas): array
{
    $disco = [
        'titulo' => $entrada['titulo'],
        'artista' => $entrada['artista'],
        'genero_id' => entero($entrada['genero_id']),
        'anio' => entero($entrada['anio']),
        'precio' => $entrada['precio'],
        'stock' => entero($entrada['stock']),
        'descripcion' => $entrada['descripcion'],
        'portada' => $entrada['portada'],
    ];
    $errores = [];

    if ($disco['titulo'] === '' || mb_strlen($disco['titulo']) > 150) {
        $errores['titulo'] = 'Escribe un título de 1 a 150 caracteres.';
    }
    if ($disco['artista'] === '' || mb_strlen($disco['artista']) > 120) {
        $errores['artista'] = 'Escribe el artista (máximo 120 caracteres).';
    }
    $idsGeneros = array_map('intval', array_column($generos, 'id'));
    if (!in_array($disco['genero_id'], $idsGeneros, true)) {
        $errores['genero_id'] = 'Elige un género de la lista.';
    }
    $anioMaximo = (int) date('Y') + 1;
    if ($disco['anio'] === null || $disco['anio'] < 1950 || $disco['anio'] > $anioMaximo) {
        $errores['anio'] = "El año tiene que estar entre 1950 y $anioMaximo.";
    }
    // El formato se mira antes de convertir: así no cuelan 1e2 ni 0.001 (que redondeado sería 0)
    $errorPrecio = 'El precio tiene que ser mayor que 0 y menor de 1000, con dos decimales como mucho.';
    if (!preg_match('/^\d{1,3}([.,]\d{1,2})?$/', $disco['precio'])) {
        $errores['precio'] = $errorPrecio;
    } else {
        $disco['precio'] = (float) str_replace(',', '.', $disco['precio']);
        if ($disco['precio'] <= 0) {
            $errores['precio'] = $errorPrecio;
        }
    }
    if ($disco['stock'] === null || $disco['stock'] < 0 || $disco['stock'] > 9999) {
        $errores['stock'] = 'El stock es un número entero entre 0 y 9999.';
    }
    if (mb_strlen($disco['descripcion']) > 1000) {
        $errores['descripcion'] = 'La descripción no puede pasar de 1000 caracteres.';
    }
    if (!in_array($disco['portada'], $portadas, true)) {
        $errores['portada'] = 'Elige una portada de la lista.';
    }

    return [$disco, $errores];
}

// $disco tiene que venir de validar_disco(): sus claves coinciden con los marcadores
function guardar_disco(PDO $pdo, array $disco, ?int $id): int
{
    if ($id === null) {
        $consulta = $pdo->prepare(
            'INSERT INTO discos (titulo, artista, genero_id, anio, precio, stock, descripcion, portada)
             VALUES (:titulo, :artista, :genero_id, :anio, :precio, :stock, :descripcion, :portada)'
        );
        $consulta->execute($disco);
        return (int) $pdo->lastInsertId();
    }

    $datos = $disco + ['id' => $id];
    $consulta = $pdo->prepare(
        'UPDATE discos SET titulo = :titulo, artista = :artista, genero_id = :genero_id, anio = :anio,
                precio = :precio, stock = :stock, descripcion = :descripcion, portada = :portada
         WHERE id = :id'
    );
    $consulta->execute($datos);
    return $id;
}
