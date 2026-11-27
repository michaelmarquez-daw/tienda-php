<?php
$usuario = usuario_actual();
// Las páginas de error no ponen $seccion: entonces no se marca ningún enlace
$seccion = $seccion ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Surco Discos</title>
    <link rel="stylesheet" href="<?= e(url('css/estilos.css')) ?>">
    <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
    <script src="<?= e(url('js/formularios.js')) ?>" defer></script>
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
    <div class="contenedor cabecera__fila">
        <a class="marca" href="<?= e(url()) ?>">Surco Discos</a>
        <nav aria-label="Principal">
            <ul class="menu">
                <li><a href="<?= e(url()) ?>"<?= marcar_actual($seccion, 'catalogo') ?>>Catálogo</a></li>
                <?php if (es_admin()): ?>
                    <?php // El admin no compra: en vez de Carrito y Mis pedidos ve el panel ?>
                    <li><a href="<?= e(url('admin/')) ?>"<?= marcar_actual($seccion, 'admin-discos') ?>>Administración</a></li>
                <?php else: ?>
                    <li><a href="<?= e(url('carrito.php')) ?>"<?= marcar_actual($seccion, 'carrito') ?>>Carrito (<?= carrito_unidades() ?>)</a></li>
                <?php endif; ?>
                <?php if ($usuario): ?>
                    <?php if (!es_admin()): ?>
                        <li><a href="<?= e(url('mis-pedidos.php')) ?>"<?= marcar_actual($seccion, 'mis-pedidos') ?>>Mis pedidos</a></li>
                    <?php endif; ?>
                    <li>
                        <form class="en-linea" method="post" action="<?= e(url('logout.php')) ?>">
                            <?= campo_csrf() ?>
                            <?php // Para el admin solo "Salir": su nombre de usuario es "Administración" y se repetía ?>
                            <button type="submit" class="boton-enlace"><?= es_admin() ? 'Salir' : 'Salir (' . e($usuario['nombre']) . ')' ?></button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?= e(url('login.php')) ?>"<?= marcar_actual($seccion, 'entrar') ?>>Entrar</a></li>
                    <li><a href="<?= e(url('registro.php')) ?>"<?= marcar_actual($seccion, 'registro') ?>>Crear cuenta</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="contenido" class="contenedor">
<?php foreach (recoger_avisos() as $aviso): ?>
    <?php // Los errores con role="alert" para que el lector de pantalla los lea nada más cargar ?>
    <p class="aviso aviso--<?= e($aviso['tipo']) ?>" role="<?= $aviso['tipo'] === 'error' ? 'alert' : 'status' ?>"><?= e($aviso['texto']) ?></p>
<?php endforeach; ?>
