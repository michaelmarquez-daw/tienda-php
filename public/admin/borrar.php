<?php
require __DIR__ . '/../../includes/inicio.php';

requerir_admin();

if (!es_post()) {
    redirigir('admin/');
}

$id = entero(texto_post('id'));
$disco = $id === null ? null : obtener_disco($pdo, $id);

if (!$disco) {
    avisar('Ese disco no existe.', 'error');
    redirigir('admin/');
}

try {
    $pdo->prepare('DELETE FROM discos WHERE id = ?')->execute([$id]);
    avisar("Borrado «{$disco['titulo']}».");
} catch (PDOException $error) {
    // 1451: la clave foránea de lineas_pedido no deja borrar un disco que ya se ha vendido
    if (($error->errorInfo[1] ?? null) !== 1451) {
        throw $error;
    }
    avisar("«{$disco['titulo']}» aparece en pedidos y no se puede borrar. Si ya no lo vendes, ponle el stock a 0.", 'error');
}

redirigir('admin/');
