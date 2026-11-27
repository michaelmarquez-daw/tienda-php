<?php
require __DIR__ . '/../includes/inicio.php';

if (usuario_actual()) {
    redirigir('');
}

$email = '';
$error = '';

if (es_post()) {
    $email = mb_strtolower(texto_post('email'));
    $clave = $_POST['clave'] ?? '';
    $usuario = buscar_usuario_por_email($pdo, $email);

    // Mismo mensaje si falla el email o la contraseña, para no dar pistas de qué cuentas existen
    if ($usuario && is_string($clave) && password_verify($clave, $usuario['password_hash'])) {
        iniciar_sesion($usuario);
        if ($usuario['rol'] === 'admin') {
            // El usuario admin se llama "Administración": "Hola de nuevo, Administración" sonaba raro
            avisar('Has entrado en la administración.');
            redirigir('admin/');
        }
        avisar("Hola de nuevo, {$usuario['nombre']}.");
        redirigir(carrito() ? 'carrito.php' : '');
    }
    $error = 'Email o contraseña incorrectos.';
}

$titulo = 'Entrar';
$seccion = 'entrar';
require RAIZ . '/includes/cabecera.php';
?>
<div class="formulario-estrecho">
    <h1>Entrar</h1>

    <?php if ($error): ?>
        <p class="aviso aviso--error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <?= campo_csrf() ?>
        <div class="campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        </div>
        <div class="campo">
            <label for="clave">Contraseña</label>
            <input type="password" id="clave" name="clave" required autocomplete="current-password">
        </div>
        <button type="submit" class="boton boton--acento">Entrar</button>
    </form>
    <p>¿Es tu primera compra? <a href="<?= e(url('registro.php')) ?>">Crea una cuenta</a>.</p>
</div>
<?php require RAIZ . '/includes/pie.php'; ?>
