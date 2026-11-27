<?php
require __DIR__ . '/../includes/inicio.php';

$busqueda = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$generoId = entero($_GET['genero'] ?? null);

$generos = obtener_generos($pdo);
$discos = buscar_discos($pdo, $busqueda, $generoId);
$hayFiltros = $busqueda !== '' || $generoId !== null;

$titulo = 'Catálogo';
require RAIZ . '/includes/cabecera.php';
?>
<div class="cabeza-catalogo">
    <h1>Catálogo</h1>
    <p class="nota">Vinilos nuevos y reediciones. Envío en 48 h a toda la península.</p>
</div>

<form class="filtros" method="get" action="<?= e(url()) ?>" role="search">
    <div class="campo">
        <label for="q">Buscar por título o artista</label>
        <input type="search" id="q" name="q" value="<?= e($busqueda) ?>" maxlength="100">
    </div>
    <div class="campo">
        <label for="genero">Género</label>
        <select id="genero" name="genero">
            <option value="">Todos</option>
            <?php foreach ($generos as $genero): ?>
                <option value="<?= e($genero['id']) ?>" <?= $generoId === (int) $genero['id'] ? 'selected' : '' ?>>
                    <?= e($genero['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="boton">Filtrar</button>
    <?php if ($hayFiltros): ?>
        <a class="quitar-filtros" href="<?= e(url()) ?>">Quitar filtros</a>
    <?php endif; ?>
</form>

<p class="recuento">
    <?= count($discos) ?> <?= count($discos) === 1 ? 'disco' : 'discos' ?>
    <?php if ($busqueda !== ''): ?>para «<?= e($busqueda) ?>»<?php endif; ?>
</p>

<?php if (!$discos): ?>
    <p>No hay discos que coincidan con la búsqueda.</p>
<?php else: ?>
    <ul class="rejilla">
        <?php foreach ($discos as $disco): ?>
            <li class="ficha-mini">
                <a href="<?= e(url('disco.php?id=' . $disco['id'])) ?>">
                    <img src="<?= e(url('img/portadas/' . $disco['portada'])) ?>" alt="" width="300" height="300" loading="lazy">
                    <span class="ficha-mini__artista"><?= e($disco['artista']) ?></span>
                    <span class="ficha-mini__titulo"><?= e($disco['titulo']) ?></span>
                </a>
                <p class="ficha-mini__pie">
                    <span class="etiqueta-precio"><?= precio($disco['precio']) ?></span>
                    <?php if ($disco['stock'] == 0): ?>
                        <span class="agotado">Agotado</span>
                    <?php else: ?>
                        <span class="genero"><?= e($disco['genero']) ?></span>
                    <?php endif; ?>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require RAIZ . '/includes/pie.php'; ?>
