<?php
// El carrito vive en la sesión como [disco_id => cantidad].
// Solo se guardan ids y cantidades: precios y títulos se leen siempre de la base de datos.

function carrito(): array
{
    return $_SESSION['carrito'] ?? [];
}

function carrito_cantidad(int $discoId): int
{
    return carrito()[$discoId] ?? 0;
}

function carrito_poner(int $discoId, int $cantidad): void
{
    if ($cantidad <= 0) {
        carrito_quitar($discoId);
        return;
    }
    $_SESSION['carrito'][$discoId] = $cantidad;
}

function carrito_quitar(int $discoId): void
{
    unset($_SESSION['carrito'][$discoId]);
}

function carrito_vaciar(): void
{
    unset($_SESSION['carrito']);
}

function carrito_unidades(): int
{
    return array_sum(carrito());
}

function carrito_lineas(PDO $pdo): array
{
    $carrito = carrito();
    if (!$carrito) {
        return [];
    }

    $huecos = implode(',', array_fill(0, count($carrito), '?'));
    $consulta = $pdo->prepare("SELECT id, titulo, artista, precio, stock, portada FROM discos WHERE id IN ($huecos)");
    $consulta->execute(array_keys($carrito));
    $discos = $consulta->fetchAll();

    // Si el admin ha borrado un disco que estaba en el carrito, se quita de la sesión
    $borrados = array_diff(array_keys($carrito), array_column($discos, 'id'));
    foreach ($borrados as $discoId) {
        carrito_quitar($discoId);
    }
    if ($borrados) {
        avisar('Hemos quitado del carrito un disco que ya no está a la venta.', 'error');
    }

    $lineas = [];
    foreach ($discos as $disco) {
        $disco['cantidad'] = $carrito[$disco['id']];
        $disco['subtotal'] = $disco['precio'] * $disco['cantidad'];
        $lineas[] = $disco;
    }
    return $lineas;
}
