<?php
require __DIR__ . '/../includes/inicio.php';

if (usuario_actual()) {
    redirigir('');
}

$nombre = '';
$email = '';
$errores = [];

if (es_post()) {
    $nombre = texto_post('nombre');
    $email = mb_strtolower(texto_post('email'));
    $clave = $_POST['clave'] ?? '';
    $repetida = $_POST['clave2'] ?? '';

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80) {
        $errores['nombre'] = 'El nombre tiene que tener entre 2 y 80 caracteres.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $errores['email'] = 'Escribe un email válido.';
    } elseif (buscar_usuario_por_email($pdo, $email)) {
        $errores['email'] = 'Ya hay una cuenta con ese email.';
    }
    if (!is_string($clave) || strlen($clave) < 8) {
        $errores['clave'] = 'La contraseña tiene que tener al menos 8 caracteres.';
    } elseif ($clave !== $repetida) {
        $errores['clave2'] = 'Las contraseñas no coinciden.';
    }

    if (!$errores) {
        try {
            $consulta = $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
            $consulta->execute([$nombre, $email, password_hash($clave, PASSWORD_DEFAULT)]);

            iniciar_sesion(['id' => $pdo->lastInsertId(), 'nombre' => $nombre, 'rol' => 'cliente']);
            avisar("Cuenta creada. Hola, $nombre.");
            redirigir(carrito() ? 'carrito.php' : '');
        } catch (PDOException $error) {
            // Por si se envía el formulario dos veces seguidas: el UNIQUE del email salta aquí
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            $errores['email'] = 'Ya hay una cuenta con ese email.';
        }
    }
}

$titulo = 'Crear cuenta';
require RAIZ . '/includes/cabecera.php';
?>
<div class="formulario-estrecho">
    <h1>Crear cuenta</h1>
    <p class="nota">Solo pedimos lo necesario para gestionar tus pedidos.</p>

    <form method="post" novalidate>
        <?= campo_csrf() ?>
        <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" required maxlength="80"
                   autocomplete="name" <?= atributos_error($errores, 'nombre') ?>>
            <?= mensaje_error($errores, 'nombre') ?>
        </div>
        <div class="campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="120"
                   autocomplete="email" <?= atributos_error($errores, 'email') ?>>
            <?= mensaje_error($errores, 'email') ?>
        </div>
        <div class="campo">
            <label for="clave">Contraseña (mínimo 8 caracteres)</label>
            <input type="password" id="clave" name="clave" required minlength="8"
                   autocomplete="new-password" <?= atributos_error($errores, 'clave') ?>>
            <?= mensaje_error($errores, 'clave') ?>
        </div>
        <div class="campo">
            <label for="clave2">Repite la contraseña</label>
            <input type="password" id="clave2" name="clave2" required
                   autocomplete="new-password" <?= atributos_error($errores, 'clave2') ?>>
            <?= mensaje_error($errores, 'clave2') ?>
        </div>
        <button type="submit" class="boton boton--acento">Crear cuenta</button>
    </form>
    <p>¿Ya tienes cuenta? <a href="<?= e(url('login.php')) ?>">Entra</a>.</p>
</div>
<?php require RAIZ . '/includes/pie.php'; ?>
