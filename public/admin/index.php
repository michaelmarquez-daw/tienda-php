<?php
require __DIR__ . '/../../includes/inicio.php';

requerir_admin();

$discos = $pdo->query(
    'SELECT d.id, d.titulo, d.artista, d.precio, d.stock, g.nombre AS genero
     FROM discos d JOIN generos g ON g.id = d.genero_id
     ORDER BY d.artista, d.titulo'
)->fetchAll();

$titulo = 'Administración: discos';
$seccion = 'admin-discos';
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
                <?php // "agotado" escrito, no solo el 0 en rojo: el color solo no basta para todo el mundo ?>
                <?php if ((int) $disco['stock'] === 0): ?>
                    <td class="num agotado">0 (agotado)</td>
                <?php else: ?>
                    <td class="num"><?= e($disco['stock']) ?></td>
                <?php endif; ?>
                <td class="acciones">
                    <a href="<?= e(url('admin/disco.php?id=' . $disco['id'])) ?>">Editar</a>
                    <?php // La pregunta la hace js/formularios.js con el texto de data-confirmar ?>
                    <form class="en-linea" method="post" action="<?= e(url('admin/borrar.php')) ?>"
                          data-confirmar="¿Seguro que quieres borrar «<?= e($disco['titulo']) ?>»?">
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
