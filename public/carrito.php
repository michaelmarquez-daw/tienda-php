<?php
require __DIR__ . '/../includes/inicio.php';

if (es_post()) {
    $accion = texto_post('accion');
    $discoId = entero(texto_post('disco_id'));
    $cantidad = entero(texto_post('cantidad')) ?? 1;

    // Quitar va antes de buscar el disco: tiene que funcionar aunque ya no exista
    if ($accion === 'quitar' && $discoId !== null) {
        carrito_quitar($discoId);
        avisar('Disco quitado del carrito.');
        redirigir('carrito.php');
    }

    $disco = $discoId === null ? null : obtener_disco($pdo, $discoId);

    if (!$disco) {
        avisar('Ese disco no existe.', 'error');
        redirigir('carrito.php');
    }

    $stock = (int) $disco['stock'];

    switch ($accion) {
        case 'anadir':
            $nuevaCantidad = carrito_cantidad($disco['id']) + max(1, $cantidad);
            if ($stock === 0) {
                avisar("«{$disco['titulo']}» está agotado.", 'error');
                redirigir('disco.php?id=' . $disco['id']);
            }
            if ($nuevaCantidad > $stock) {
                $nuevaCantidad = $stock;
                avisar("Solo nos quedan $stock unidades de «{$disco['titulo']}». Te hemos puesto el máximo.", 'error');
            } else {
                avisar("Añadido «{$disco['titulo']}» al carrito.");
            }
            carrito_poner($disco['id'], $nuevaCantidad);
            break;

        case 'cambiar':
            // Poner 0 y pulsar Actualizar es otra forma de quitarlo: se dice para que no sorprenda
            if ($cantidad <= 0) {
                carrito_quitar($disco['id']);
                avisar("Quitado «{$disco['titulo']}» del carrito.");
                break;
            }
            if ($stock === 0) {
                carrito_quitar($disco['id']);
                avisar("«{$disco['titulo']}» se ha agotado y lo hemos quitado del carrito.", 'error');
                break;
            }
            if ($cantidad > $stock) {
                $cantidad = $stock;
                avisar("Solo nos quedan $stock unidades de «{$disco['titulo']}».", 'error');
            }
            carrito_poner($disco['id'], $cantidad);
            break;
    }

    // PRG: después de un POST siempre se redirige, así recargar no repite la acción
    redirigir('carrito.php');
}

$lineas = carrito_lineas($pdo);
$total = array_sum(array_column($lineas, 'subtotal'));

$titulo = 'Carrito';
$seccion = 'carrito';
require RAIZ . '/includes/cabecera.php';
?>
<h1>Carrito</h1>

<?php if (!$lineas): ?>
    <p>El carrito está vacío. <a href="<?= e(url()) ?>">Echa un vistazo al catálogo</a>.</p>
<?php else: ?>
    <div class="tabla-scroll">
        <?php // tabla--carrito: en el móvil cada fila se apila (ver estilos.css) ?>
        <table class="tabla tabla--carrito">
            <thead>
            <tr>
                <th scope="col">Disco</th>
                <th scope="col" class="num">Precio</th>
                <th scope="col">Cantidad</th>
                <th scope="col" class="num">Subtotal</th>
                <th scope="col"><span class="oculto">Quitar</span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($lineas as $linea): ?>
                <tr>
                    <td>
                        <div class="celda-disco">
                            <img src="<?= e(url('img/portadas/' . $linea['portada'])) ?>" alt="" width="48" height="48">
                            <span>
                                <a href="<?= e(url('disco.php?id=' . $linea['id'])) ?>"><?= e($linea['titulo']) ?></a><br>
                                <small><?= e($linea['artista']) ?></small>
                            </span>
                        </div>
                    </td>
                    <?php // data-etiqueta: en el móvil la cabecera de la tabla no se ve y se escribe al lado del número ?>
                    <td class="num" data-etiqueta="Precio"><?= precio($linea['precio']) ?></td>
                    <td>
                        <form class="en-linea" method="post">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="accion" value="cambiar">
                            <input type="hidden" name="disco_id" value="<?= e($linea['id']) ?>">
                            <label class="oculto" for="cantidad-<?= e($linea['id']) ?>">Cantidad de <?= e($linea['titulo']) ?></label>
                            <input class="cantidad" type="number" id="cantidad-<?= e($linea['id']) ?>" name="cantidad"
                                   value="<?= e($linea['cantidad']) ?>" min="0" max="<?= e(max($linea['stock'], $linea['cantidad'])) ?>">
                            <button type="submit" class="boton boton--peque">Actualizar</button>
                        </form>
                        <?php if ($linea['cantidad'] > $linea['stock']): ?>
                            <p class="error">Solo quedan <?= e($linea['stock']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="num" data-etiqueta="Subtotal"><?= precio($linea['subtotal']) ?></td>
                    <td>
                        <form class="en-linea" method="post">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="accion" value="quitar">
                            <input type="hidden" name="disco_id" value="<?= e($linea['id']) ?>">
                            <button type="submit" class="boton-enlace">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <th scope="row" colspan="3">Total</th>
                <td class="num total"><?= precio($total) ?></td>
                <td></td>
            </tr>
            </tfoot>
        </table>
    </div>

    <div class="acciones-carrito">
        <a href="<?= e(url()) ?>">Seguir comprando</a>
        <?php if (usuario_actual()): ?>
            <?php // Es un enlace (GET): finalizar.php enseña primero un resumen y el pedido se crea al confirmar ?>
            <a class="boton boton--acento" href="<?= e(url('finalizar.php')) ?>">Finalizar pedido</a>
        <?php else: ?>
            <p class="acciones-carrito__entrar">
                <a class="boton boton--acento" href="<?= e(url('login.php')) ?>">Entra para finalizar el pedido</a>
                <span>o <a href="<?= e(url('registro.php')) ?>">crea una cuenta</a></span>
            </p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require RAIZ . '/includes/pie.php'; ?>
