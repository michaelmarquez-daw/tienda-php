<?php
require __DIR__ . '/../includes/inicio.php';

$id = entero($_GET['id'] ?? null);
$disco = $id === null ? null : obtener_disco($pdo, $id);
if (!$disco) {
    mostrar_error(404, 'Ese disco no existe o ya no está en el catálogo.');
}

$stock = (int) $disco['stock'];
$enCarrito = carrito_cantidad($disco['id']);
$disponibles = $stock - $enCarrito;

$titulo = $disco['titulo'] . ' - ' . $disco['artista'];
$seccion = 'catalogo';
require RAIZ . '/includes/cabecera.php';
?>
<p class="miga"><a href="<?= e(url('?genero=' . $disco['genero_id'])) ?>">&larr; <?= e($disco['genero']) ?></a></p>

<article class="detalle">
    <div class="detalle__portada">
        <?= portada($disco) ?>
    </div>

    <div class="detalle__info">
        <h1><?= e($disco['titulo']) ?></h1>
        <p class="detalle__artista"><?= e($disco['artista']) ?></p>

        <dl class="datos">
            <dt>Género</dt><dd><?= e($disco['genero']) ?></dd>
            <dt>Año</dt><dd><?= e($disco['anio']) ?></dd>
            <dt>Formato</dt><dd>LP 12"</dd>
        </dl>

        <?php if ($disco['descripcion']): ?>
            <p><?= nl2br(e($disco['descripcion'])) ?></p>
        <?php endif; ?>

        <p class="detalle__precio etiqueta-precio"><?= precio($disco['precio']) ?></p>

        <?php if ($stock === 0): ?>
            <p class="agotado">Agotado. Vuelve a mirar en unos días.</p>
        <?php elseif ($disponibles <= 0): ?>
            <p>Ya tienes en el carrito todas las unidades que nos quedan.
                <a href="<?= e(url('carrito.php')) ?>">Ver carrito</a></p>
        <?php else: ?>
            <form class="comprar" method="post" action="<?= e(url('carrito.php')) ?>">
                <?= campo_csrf() ?>
                <input type="hidden" name="accion" value="anadir">
                <input type="hidden" name="disco_id" value="<?= e($disco['id']) ?>">
                <div class="campo campo--corto">
                    <label for="cantidad">Cantidad</label>
                    <input type="number" id="cantidad" name="cantidad" value="1" min="1" max="<?= e($disponibles) ?>">
                </div>
                <button type="submit" class="boton boton--acento">Añadir al carrito</button>
            </form>
            <p class="nota">
                <?= $stock === 1 ? 'Queda 1 unidad.' : 'Quedan ' . e($stock) . ' unidades.' ?>
                <?php if ($enCarrito > 0): ?>Tienes <?= e($enCarrito) ?> en el carrito.<?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</article>

<?php require RAIZ . '/includes/pie.php'; ?>
