<?php
require __DIR__ . '/../includes/inicio.php';

requerir_login();

if (!es_post()) {
    redirigir('carrito.php');
}

try {
    $pedidoId = crear_pedido($pdo, usuario_actual()['id'], carrito());
} catch (PedidoNoValido $error) {
    // Error esperado (sin stock, carrito vacío): el carrito se mantiene para que lo corrija
    avisar($error->getMessage() . ' El pedido no se ha registrado.', 'error');
    redirigir('carrito.php');
}

carrito_vaciar();
avisar("Pedido nº $pedidoId registrado. ¡Gracias por tu compra!");
redirigir('mis-pedidos.php');
