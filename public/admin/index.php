<?php
require __DIR__ . '/../../includes/inicio.php';

requerir_admin();

$discos = $pdo->query(
    'SELECT d.id, d.titulo, d.artista, d.precio, d.stock, g.nombre AS genero
     FROM discos d JOIN generos g ON g.id = d.genero_id
     ORDER BY d.artista, d.titulo'
)->fetchAll();

$titulo = 'Administración: discos';
require RAIZ . '/includes/cabecera.php';
require RAIZ . '/includes/menu-admin.php';
?>
<h1>Discos (<?= count($discos) ?>)</h1>

<div class="tabla-scroll">
    <table class="tabla">
        <thead>
        <tr>
            <th scope="col">Artista</th>
            <th scope="col">Título</th>
            <th scope="col">Género</th>
            <th scope="col" class="num">Precio</th>
            <th scope="col" class="num">Stock</th>
            <th scope="col">Acciones</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($discos as $disco): ?>
            <tr>
                <td><?= e($disco['artista']) ?></td>
                <td><?= e($disco['titulo']) ?></td>
                <td><?= e($disco['genero']) ?></td>
                <td class="num"><?= precio($disco['precio']) ?></td>
                <td class="num <?= $disco['stock'] == 0 ? 'agotado' : '' ?>"><?= e($disco['stock']) ?></td>
                <td class="acciones">
                    <a href="<?= e(url('admin/disco.php?id=' . $disco['id'])) ?>">Editar</a>
                    <form class="en-linea" method="post" action="<?= e(url('admin/borrar.php')) ?>"
                          onsubmit="return confirm('¿Seguro que quieres borrar este disco?');">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="id" value="<?= e($disco['id']) ?>">
                        <button type="submit" class="boton-enlace boton-enlace--peligro">Borrar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require RAIZ . '/includes/pie.php'; ?>
