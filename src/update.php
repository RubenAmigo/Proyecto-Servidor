<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/services/SessionService.php';
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/services/ProductosService.php';
require_once __DIR__ . '/services/CategoriasService.php';

use config\Config;
use services\CategoriasService;
use services\ProductosService;
use services\SessionService;

$session = SessionService::getInstance();
if (!$session->isAdmin()) {
    echo "<script>alert('No tienes permisos para modificar un producto'); window.location.href = 'index.php';</script>";
    exit;
}

$config = Config::getInstance();
$productosService = new ProductosService($config->db);
$categorias = (new CategoriasService($config->db))->findAll();
$ids = array_map(fn($c) => $c->id, $categorias);

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$p = $id ? $productosService->findById($id) : null;
if (!$p) {
    header('Location: index.php');
    exit;
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = [
        'juego' => trim($_POST['juego'] ?? ''),
        'consola' => trim($_POST['consola'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'precio' => trim($_POST['precio'] ?? ''),
        'stock' => trim($_POST['stock'] ?? ''),
        'categoria_id' => trim($_POST['categoria_id'] ?? ''),
    ];
    $p->juego = $d['juego'];
    $p->consola = $d['consola'];
    $p->descripcion = $d['descripcion'];
    $p->precio = $d['precio'];
    $p->stock = $d['stock'];
    $p->categoriaId = $d['categoria_id'];

    $errores = ProductosService::validar($d, $ids);
    if (!$errores) {
        $p->precio = (float)$d['precio'];
        $p->stock = (int)$d['stock'];
        if ($productosService->update($p)) {
            $session->setFlash('success', 'Producto actualizado correctamente');
            header('Location: index.php');
            exit;
        }
        $errores['general'] = 'No se pudo actualizar el producto';
    }
}

require_once __DIR__ . '/header.php';
?>
<h1>Actualizar Producto</h1>
<?php if (isset($errores['general'])): ?>
    <div class="alert alert-danger"><?= e($errores['general']) ?></div>
<?php endif; ?>
<form method="post" action="update.php?id=<?= e($p->id) ?>">
    <div class="form-group">
        <label>Juego:</label>
        <input type="text" class="form-control <?= isset($errores['juego']) ? 'is-invalid' : '' ?>" name="juego" value="<?= e($p->juego) ?>">
        <div class="invalid-feedback"><?= e($errores['juego'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Consola:</label>
        <input type="text" class="form-control <?= isset($errores['consola']) ? 'is-invalid' : '' ?>" name="consola" value="<?= e($p->consola) ?>">
        <div class="invalid-feedback"><?= e($errores['consola'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Descripción:</label>
        <textarea class="form-control <?= isset($errores['descripcion']) ? 'is-invalid' : '' ?>" name="descripcion"><?= e($p->descripcion) ?></textarea>
        <div class="invalid-feedback"><?= e($errores['descripcion'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Precio:</label>
        <input type="number" step="0.01" class="form-control <?= isset($errores['precio']) ? 'is-invalid' : '' ?>" name="precio" value="<?= e($p->precio) ?>">
        <div class="invalid-feedback"><?= e($errores['precio'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Imagen:</label>
        <input type="text" class="form-control" value="<?= e($p->imagen) ?>" readonly>
    </div>
    <div class="form-group">
        <label>Stock:</label>
        <input type="number" class="form-control <?= isset($errores['stock']) ? 'is-invalid' : '' ?>" name="stock" value="<?= e($p->stock) ?>">
        <div class="invalid-feedback"><?= e($errores['stock'] ?? '') ?></div>
    </div>
    <div class="form-group">
        <label>Categoría:</label>
        <select class="form-control <?= isset($errores['categoria_id']) ? 'is-invalid' : '' ?>" name="categoria_id">
            <option value="">Seleccione una categoría</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= e($c->id) ?>" <?= $c->id === $p->categoriaId ? 'selected' : '' ?>><?= e($c->nombre) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"><?= e($errores['categoria_id'] ?? '') ?></div>
    </div>
    <button type="submit" class="btn btn-primary">Actualizar</button>
    <a href="index.php" class="btn btn-secondary">Volver</a>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>
