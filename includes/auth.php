<?php

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function es_admin(): bool
{
    return (usuario_actual()['rol'] ?? '') === 'admin';
}

function iniciar_sesion(array $usuario): void
{
    // Id de sesión nuevo al cambiar de privilegios (evita la fijación de sesión)
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int) $usuario['id'],
        'nombre' => $usuario['nombre'],
        'rol' => $usuario['rol'],
    ];
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function requerir_login(): void
{
    if (usuario_actual() === null) {
        avisar('Inicia sesión para continuar.', 'error');
        redirigir('login.php');
    }
}

function requerir_admin(): void
{
    requerir_login();
    if (!es_admin()) {
        mostrar_error(403, 'Esta página es solo para la administración de la tienda.');
    }
}

function buscar_usuario_por_email(PDO $pdo, string $email): ?array
{
    $consulta = $pdo->prepare('SELECT id, nombre, email, password_hash, rol FROM usuarios WHERE email = ?');
    $consulta->execute([$email]);
    return $consulta->fetch() ?: null;
}
