<?php
require __DIR__ . '/../includes/inicio.php';

requerir_login();

// Paso 2: solo un POST con confirmar=1 crea el pedido.
if (es_post() && texto_post('confirmar') === '1') {
    // Si el carrito ya está vacío, lo normal es un doble clic: el primer envío ya creó
    // el pedido y vació el carrito. Se lleva a Mis pedidos, donde sale el aviso del pedido.
    if (!carrito()) {
        redirigir('mis-pedidos.php');
    }

    try {
        $pedidoId = crear_pedido($pdo, usuario_actual()['id'], carrito());
    } catch (PedidoNoValido $error) {
        // Error esperado (sin stock, disco borrado): el carrito se mantiene para que lo corrija
        avisar($error->getMessage() . ' El pedido no se ha registrado.', 'error');
        redirigir('carrito.php');
    }

    carrito_vaciar();
    avisar("Pedido nº $pedidoId registrado. ¡Gracias por tu compra!");
    redirigir('mis-pedidos.php');
}

// Paso 1 (GET, o POST sin confirmar): resumen para revisar el pedido antes de confirmarlo.
// No escribe nada en la base de datos.
$lineas = carrito_lineas($pdo);
if (!$lineas) {
    avisar('El carrito está vacío.', 'error');
    redirigir('carrito.php');
}
$total = array_sum(array_column($lineas, 'subtotal'));

// Si falta stock de algo, se dice aquí y no se deja confirmar
$sinStock = array_filter($lineas, fn($linea) => $linea['cantidad'] > $linea['stock']);

$titulo = 'Revisa tu pedido';
$seccion = 'carrito';
require RAIZ . '/includes/cabecera.php';
?>
<h1>Revisa tu pedido</h1>

<section class="resumen">
    <ul class="lineas">
        <?php foreach ($lineas as $linea): ?>
            <li>
                <span><?= e($linea['cantidad']) ?> × <?= e($linea['titulo']) ?> <small>(<?= e($linea['artista']) ?>)</small></span>
                <span><?= precio($linea['subtotal']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="pedido__total">Total: <strong><?= precio($total) ?></strong></p>

    <?php if ($sinStock): ?>
        <?php foreach ($sinStock as $linea): ?>
            <p class="aviso aviso--error" role="alert">
                Solo nos quedan <?= e($linea['stock']) ?> de «<?= e($linea['titulo']) ?>». Cambia la cantidad en el carrito.
            </p>
        <?php endforeach; ?>
        <p><a class="boton" href="<?= e(url('carrito.php')) ?>">Volver al carrito</a></p>
    <?php else: ?>
        <?php // data-un-envio: js/formularios.js desactiva el botón al pulsarlo para que no se envíe dos veces ?>
        <form class="acciones-resumen" method="post" data-un-envio>
            <?= campo_csrf() ?>
            <input type="hidden" name="confirmar" value="1">
            <button type="submit" class="boton boton--acento">Confirmar pedido</button>
            <a href="<?= e(url('carrito.php')) ?>">Volver al carrito</a>
        </form>
    <?php endif; ?>

    <p class="nota">Es un proyecto de clase: no se cobra ni se envía nada.</p>
</section>

<?php require RAIZ . '/includes/pie.php'; ?>
