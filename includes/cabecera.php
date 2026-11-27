<?php $usuario = usuario_actual(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Surco Discos</title>
    <link rel="stylesheet" href="<?= e(url('css/estilos.css')) ?>">
    <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
    <div class="contenedor cabecera__fila">
        <a class="marca" href="<?= e(url()) ?>">Surco <span>discos</span></a>
        <nav aria-label="Principal">
            <ul class="menu">
                <li><a href="<?= e(url()) ?>">Catálogo</a></li>
                <li><a href="<?= e(url('carrito.php')) ?>">Carrito (<?= carrito_unidades() ?>)</a></li>
                <?php if ($usuario): ?>
                    <li><a href="<?= e(url('mis-pedidos.php')) ?>">Mis pedidos</a></li>
                    <?php if (es_admin()): ?>
                        <li><a href="<?= e(url('admin/')) ?>">Administración</a></li>
                    <?php endif; ?>
                    <li>
                        <form class="en-linea" method="post" action="<?= e(url('logout.php')) ?>">
                            <?= campo_csrf() ?>
                            <button type="submit" class="boton-enlace">Salir (<?= e($usuario['nombre']) ?>)</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?= e(url('login.php')) ?>">Entrar</a></li>
                    <li><a href="<?= e(url('registro.php')) ?>">Crear cuenta</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="contenido" class="contenedor">
<?php foreach (recoger_avisos() as $aviso): ?>
    <p class="aviso aviso--<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
<?php endforeach; ?>
