<?php
require __DIR__ . '/../../includes/inicio.php';

requerir_admin();

if (es_post()) {
    $pedidoId = entero(texto_post('pedido_id'));
    $consulta = $pdo->prepare("UPDATE pedidos SET estado = 'enviado' WHERE id = ? AND estado = 'pendiente'");
    $consulta->execute([$pedidoId]);

    if ($consulta->rowCount() === 1) {
        avisar("Pedido nº $pedidoId marcado como enviado.");
    } else {
        avisar('Ese pedido no existe o ya estaba enviado.', 'error');
    }
    redirigir('admin/pedidos.php');
}

$pedidos = $pdo->query(
    'SELECT p.id, p.fecha, p.total, p.estado, u.nombre, u.email, SUM(l.cantidad) AS unidades
     FROM pedidos p
     JOIN usuarios u ON u.id = p.usuario_id
     JOIN lineas_pedido l ON l.pedido_id = p.id
     GROUP BY p.id, p.fecha, p.total, p.estado, u.nombre, u.email
     ORDER BY p.fecha DESC, p.id DESC'
)->fetchAll();

$titulo = 'Administración: pedidos';
$seccion = 'admin-pedidos';
require RAIZ . '/includes/cabecera.php';
require RAIZ . '/includes/menu-admin.php';
?>
<h1>Pedidos (<?= count($pedidos) ?>)</h1>

<?php if (!$pedidos): ?>
    <p>Aún no hay pedidos.</p>
<?php else: ?>
    <div class="tabla-scroll">
        <table class="tabla">
            <thead>
            <tr>
                <th scope="col">Nº</th>
                <th scope="col">Fecha</th>
                <th scope="col">Cliente</th>
                <th scope="col" class="num">Unidades</th>
                <th scope="col" class="num">Total</th>
                <th scope="col">Estado</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pedidos as $pedido): ?>
                <tr>
                    <td><?= e($pedido['id']) ?></td>
                    <td><?= e(fecha($pedido['fecha'])) ?></td>
                    <td><?= e($pedido['nombre']) ?><br><small><?= e($pedido['email']) ?></small></td>
                    <td class="num"><?= e($pedido['unidades']) ?></td>
                    <td class="num"><?= precio($pedido['total']) ?></td>
                    <td>
                        <?php if ($pedido['estado'] === 'pendiente'): ?>
                            <form class="en-linea" method="post">
                                <?= campo_csrf() ?>
                                <input type="hidden" name="pedido_id" value="<?= e($pedido['id']) ?>">
                                <span class="estado estado--pendiente">Pendiente</span>
                                <button type="submit" class="boton boton--peque">Marcar enviado</button>
                            </form>
                        <?php else: ?>
                            <span class="estado estado--enviado">Enviado</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require RAIZ . '/includes/pie.php'; ?>
