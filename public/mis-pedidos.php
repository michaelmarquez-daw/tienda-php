<?php
require __DIR__ . '/../includes/inicio.php';

requerir_login();

$consulta = $pdo->prepare('SELECT id, fecha, total, estado FROM pedidos WHERE usuario_id = ? ORDER BY fecha DESC, id DESC');
$consulta->execute([usuario_actual()['id']]);
$pedidos = $consulta->fetchAll();
$lineas = lineas_de_pedidos($pdo, array_column($pedidos, 'id'));

$titulo = 'Mis pedidos';
$seccion = 'mis-pedidos';
require RAIZ . '/includes/cabecera.php';
?>
<h1>Mis pedidos</h1>

<?php if (!$pedidos): ?>
    <p>Todavía no has hecho ningún pedido.</p>
<?php endif; ?>

<?php foreach ($pedidos as $pedido): ?>
    <section class="pedido">
        <h2>
            Pedido nº <?= e($pedido['id']) ?>
            <span class="estado estado--<?= e($pedido['estado']) ?>"><?= e(ucfirst($pedido['estado'])) ?></span>
        </h2>
        <p class="nota"><?= e(fecha($pedido['fecha'])) ?></p>
        <ul class="lineas">
            <?php foreach ($lineas[$pedido['id']] ?? [] as $linea): ?>
                <li>
                    <span><?= e($linea['cantidad']) ?> × <a href="<?= e(url('disco.php?id=' . $linea['disco_id'])) ?>"><?= e($linea['titulo']) ?></a> <small>(<?= e($linea['artista']) ?>)</small></span>
                    <span><?= precio($linea['precio_unitario'] * $linea['cantidad']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="pedido__total">Total: <strong><?= precio($pedido['total']) ?></strong></p>
    </section>
<?php endforeach; ?>

<?php require RAIZ . '/includes/pie.php'; ?>
