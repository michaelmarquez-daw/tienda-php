<?php
require __DIR__ . '/../../includes/inicio.php';

requerir_admin();

$id = entero($_GET['id'] ?? null);
$generos = obtener_generos($pdo);
$portadas = listar_portadas();
$errores = [];

if ($id !== null) {
    $disco = obtener_disco($pdo, $id);
    if (!$disco) {
        mostrar_error(404, 'Ese disco no existe.');
    }
    // Para el h1: el título guardado, aunque luego el formulario vuelva con otro escrito
    $tituloGuardado = $disco['titulo'];
} else {
    $disco = [
        'titulo' => '', 'artista' => '', 'genero_id' => null, 'anio' => '',
        'precio' => '', 'stock' => '0', 'descripcion' => '', 'portada' => 'sin-portada.svg',
    ];
}

if (es_post()) {
    $entrada = [];
    foreach (['titulo', 'artista', 'genero_id', 'anio', 'precio', 'stock', 'descripcion', 'portada'] as $campo) {
        $entrada[$campo] = texto_post($campo);
    }
    [$disco, $errores] = validar_disco($entrada, $generos, $portadas);

    if (!$errores) {
        try {
            guardar_disco($pdo, $disco, $id);
            avisar($id === null ? "Añadido «{$disco['titulo']}»." : "Guardados los cambios de «{$disco['titulo']}».");
            redirigir('admin/');
        } catch (PDOException $error) {
            // 1062: clave duplicada, aquí solo puede ser la pareja artista + título
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            $errores['titulo'] = 'Ya existe un disco con ese título y ese artista.';
        }
    }
}

$titulo = $id === null ? 'Nuevo disco' : "Editar «{$tituloGuardado}»";
$seccion = $id === null ? 'admin-nuevo' : 'admin-editar';

// El precio se enseña con coma, como en el resto de la tienda (el validador acepta coma o punto).
// De la base de datos llega como texto "21.00"; si el formulario vuelve con errores puede ser un float.
$precioCampo = is_float($disco['precio'])
    ? number_format($disco['precio'], 2, ',', '')
    : str_replace('.', ',', $disco['precio']);

require RAIZ . '/includes/cabecera.php';
require RAIZ . '/includes/menu-admin.php';
?>
<h1><?= e($titulo) ?></h1>

<?php if ($errores): ?>
    <p class="aviso aviso--error" role="alert">Revisa los campos marcados.</p>
<?php endif; ?>

<form class="formulario-disco" method="post" novalidate>
    <?= campo_csrf() ?>
    <div class="campo">
        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" value="<?= e($disco['titulo']) ?>" required maxlength="150"
            <?= atributos_error($errores, 'titulo') ?>>
        <?= mensaje_error($errores, 'titulo') ?>
    </div>
    <div class="campo">
        <label for="artista">Artista</label>
        <input type="text" id="artista" name="artista" value="<?= e($disco['artista']) ?>" required maxlength="120"
            <?= atributos_error($errores, 'artista') ?>>
        <?= mensaje_error($errores, 'artista') ?>
    </div>
    <div class="campo">
        <label for="genero_id">Género</label>
        <select id="genero_id" name="genero_id" required <?= atributos_error($errores, 'genero_id') ?>>
            <option value="">Elige uno</option>
            <?php foreach ($generos as $genero): ?>
                <option value="<?= e($genero['id']) ?>" <?= (int) $disco['genero_id'] === (int) $genero['id'] ? 'selected' : '' ?>>
                    <?= e($genero['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= mensaje_error($errores, 'genero_id') ?>
    </div>
    <div class="fila-campos">
        <div class="campo">
            <label for="anio">Año</label>
            <input type="number" id="anio" name="anio" value="<?= e($disco['anio']) ?>" required min="1950"
                <?= atributos_error($errores, 'anio') ?>>
            <?= mensaje_error($errores, 'anio') ?>
        </div>
        <div class="campo">
            <label for="precio">Precio (€)</label>
            <input type="text" id="precio" name="precio" value="<?= e($precioCampo) ?>" required inputmode="decimal"
                <?= atributos_error($errores, 'precio') ?>>
            <?= mensaje_error($errores, 'precio') ?>
        </div>
        <div class="campo">
            <label for="stock">Stock</label>
            <input type="number" id="stock" name="stock" value="<?= e($disco['stock']) ?>" required min="0"
                <?= atributos_error($errores, 'stock') ?>>
            <?= mensaje_error($errores, 'stock') ?>
        </div>
    </div>
    <div class="campo">
        <label for="portada">Portada</label>
        <select id="portada" name="portada" <?= atributos_error($errores, 'portada') ?>>
            <?php foreach ($portadas as $portada): ?>
                <?php // La genérica se enseña con un nombre que se entiende, no con el nombre del archivo ?>
                <option value="<?= e($portada) ?>" <?= $disco['portada'] === $portada ? 'selected' : '' ?>>
                    <?= $portada === 'sin-portada.svg' ? 'Genérica (con el título del disco)' : e($portada) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= mensaje_error($errores, 'portada') ?>
    </div>
    <div class="campo">
        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="5" maxlength="1000"
            <?= atributos_error($errores, 'descripcion') ?>><?= e($disco['descripcion']) ?></textarea>
        <?= mensaje_error($errores, 'descripcion') ?>
    </div>

    <div class="acciones-form">
        <button type="submit" class="boton boton--acento">Guardar</button>
        <a href="<?= e(url('admin/')) ?>">Cancelar</a>
    </div>
</form>

<?php require RAIZ . '/includes/pie.php'; ?>
