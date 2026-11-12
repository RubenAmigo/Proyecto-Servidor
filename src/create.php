<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/services/SessionService.php';
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/services/ProductosService.php';
require_once __DIR__ . '/services/CategoriasService.php';

use config\Config;
use models\Producto;
use services\CategoriasService;
use services\ProductosService;
use services\SessionService;

$session = SessionService::getInstance();
if (!$session->isAdmin()) {
    echo "<script>alert('No tienes permisos para crear un producto'); window.location.href = 'index.php';</script>";
    exit;
}

$config = Config::getInstance();
$productosService = new ProductosService($config->db);
$categorias = (new CategoriasService($config->db))->findAll();
$ids = array_map(fn($c) => $c->id, $categorias);

$errores = [];
$d = ['juego' => '', 'consola' => '', 'descripcion' => '', 'precio' => '0', 'stock' => '0', 'categoria_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $v) {
        $d[$k] = trim($_POST[$k] ?? '');
    }
    $errores = ProductosService::validar($d, $ids);

    if (!$errores) {
        $p = new Producto(null, null, $d['descripcion'], null, $d['juego'], $d['consola'],
            (float)$d['precio'], (int)$d['stock'], null, null, $d['categoria_id']);
        if ($productosService->save($p)) {
            $session->setFlash('success', 'Producto creado correctamente');
            header('Location: index.php');
            exit;
        }
        $errores['general'] = 'No se pudo crear el producto';
    }
}

require_once __DIR__ . '/header.php';
?>
<h1>Crear Producto</h1>
<?php if (isset($errores['general'])): ?>
    <div class="alert alert-danger"><?= e($errores['general']) ?></div>
<?php endif; ?>
<form method="post" action="create.php">
    <div class="form-group">
        <label>Juego:</label>
        <input type="text" class="form-control <?= isset($errores['juego']) ? 'is-invalid' : '' ?>" name="juego" value="<?= e($d['juego']) ?>">
        <div class="invalid-feedback"><?= e($errores['juego'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Consola:</label>
        <input type="text" class="form-control <?= isset($errores['consola']) ? 'is-invalid' : '' ?>" name="consola" value="<?= e($d['consola']) ?>">
        <div class="invalid-feedback"><?= e($errores['consola'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Descripción:</label>
        <textarea class="form-control <?= isset($errores['descripcion']) ? 'is-invalid' : '' ?>" name="descripcion"><?= e($d['descripcion']) ?></textarea>
        <div class="invalid-feedback"><?= e($errores['descripcion'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Precio:</label>
        <input type="number" step="0.01" class="form-control <?= isset($errores['precio']) ? 'is-invalid' : '' ?>" name="precio" value="<?= e($d['precio']) ?>">
        <div class="invalid-feedback"><?= e($errores['precio'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Imagen:</label>
        <input type="text" class="form-control" disabled>
    </div>
    <div class="form-group">
        <label>Stock:</label>
        <input type="number" class="form-control <?= isset($errores['stock']) ? 'is-invalid' : '' ?>" name="stock" value="<?= e($d['stock']) ?>">
        <div class="invalid-feedback"><?= e($errores['stock'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Categoría:</label>
        <select class="form-control <?= isset($errores['categoria_id']) ? 'is-invalid' : '' ?>" name="categoria_id">
            <option value="">Seleccione una categoría</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= e($c->id) ?>" <?= $c->id === $d['categoria_id'] ? 'selected' : '' ?>><?= e($c->nombre) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"><?= e($errores['categoria_id'] ?? '') ?></div>
    </div>
    <button type="submit" class="btn btn-primary">Crear</button>
    <a href="index.php" class="btn btn-secondary">Volver</a>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>
