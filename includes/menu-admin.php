<nav class="menu-admin" aria-label="Administración">
    <a href="<?= e(url('admin/')) ?>"<?= marcar_actual($seccion, 'admin-discos') ?>>Discos</a>
    <a href="<?= e(url('admin/disco.php')) ?>"<?= marcar_actual($seccion, 'admin-nuevo') ?>>Nuevo disco</a>
    <a href="<?= e(url('admin/pedidos.php')) ?>"<?= marcar_actual($seccion, 'admin-pedidos') ?>>Pedidos</a>
</nav>
