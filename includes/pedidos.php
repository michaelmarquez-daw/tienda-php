<?php

// Errores "normales" que se le pueden enseñar al cliente. Un PDOException no entra aquí.
class PedidoNoValido extends Exception
{
}

// Crea el pedido con sus líneas y descuenta el stock, todo o nada.
// Lanza PedidoNoValido con un mensaje para el cliente si algo no cuadra.
function crear_pedido(PDO $pdo, int $usuarioId, array $carrito): int
{
    if (!$carrito) {
        throw new PedidoNoValido('El carrito está vacío.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO pedidos (usuario_id) VALUES (?)')->execute([$usuarioId]);
        $pedidoId = (int) $pdo->lastInsertId();

        $leerDisco = $pdo->prepare('SELECT titulo, precio FROM discos WHERE id = ?');
        // La condición stock >= ? hace que nunca baje de 0 aunque compren dos a la vez
        $descontar = $pdo->prepare('UPDATE discos SET stock = stock - ? WHERE id = ? AND stock >= ?');
        $insertarLinea = $pdo->prepare(
            'INSERT INTO lineas_pedido (pedido_id, disco_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)'
        );

        $totalCentimos = 0;
        foreach ($carrito as $discoId => $cantidad) {
            $leerDisco->execute([$discoId]);
            $disco = $leerDisco->fetch();
            if (!$disco) {
                throw new PedidoNoValido('Uno de los discos del carrito ya no está a la venta.');
            }

            $descontar->execute([$cantidad, $discoId, $cantidad]);
            if ($descontar->rowCount() === 0) {
                throw new PedidoNoValido("No queda stock suficiente de «{$disco['titulo']}».");
            }

            $insertarLinea->execute([$pedidoId, $discoId, $cantidad, $disco['precio']]);
            // En céntimos para no ir sumando errores de coma flotante
            $totalCentimos += (int) round($disco['precio'] * 100) * $cantidad;
        }

        $pdo->prepare('UPDATE pedidos SET total = ? WHERE id = ?')->execute([$totalCentimos / 100, $pedidoId]);
        $pdo->commit();
        return $pedidoId;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// Agrupa las líneas por pedido: [pedido_id => [línea, línea...]]
function lineas_de_pedidos(PDO $pdo, array $idsPedidos): array
{
    if (!$idsPedidos) {
        return [];
    }

    $huecos = implode(',', array_fill(0, count($idsPedidos), '?'));
    $consulta = $pdo->prepare(
        "SELECT l.pedido_id, l.disco_id, l.cantidad, l.precio_unitario, d.titulo, d.artista
         FROM lineas_pedido l JOIN discos d ON d.id = l.disco_id
         WHERE l.pedido_id IN ($huecos)
         ORDER BY l.id"
    );
    $consulta->execute($idsPedidos);

    $agrupadas = [];
    foreach ($consulta->fetchAll() as $linea) {
        $agrupadas[$linea['pedido_id']][] = $linea;
    }
    return $agrupadas;
}
