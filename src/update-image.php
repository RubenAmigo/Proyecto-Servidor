<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/services/SessionService.php';
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/services/ProductosService.php';

use config\Config;
use services\ProductosService;
use services\SessionService;

$session = SessionService::getInstance();
if (!$session->isAdmin()) {
    echo "<script>alert('No tienes permisos para modificar un producto'); window.location.href = 'index.php';</script>";
    exit;
}

$config = Config::getInstance();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$p = $id ? (new ProductosService($config->db))->findById($id) : null;
if (!$p) {
    $session->setFlash('danger', 'El producto no existe');
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/header.php';
?>
<h1>Actualizar Imagen Producto</h1>
<dl class="row">
    <dt class="col-sm-2">ID:</dt><dd class="col-sm-10"><?= e($p->id) ?></dd>
    <dt class="col-sm-2">Juego:</dt><dd class="col-sm-10"><?= e($p->juego) ?></dd>
    <dt class="col-sm-2">Consola:</dt><dd class="col-sm-10"><?= e($p->consola) ?></dd>
    <dt class="col-sm-2">Imagen:</dt>
    <dd class="col-sm-10"><img src="<?= e($config->imageUrl($p->imagen)) ?>" alt="Producto Image" height="120"></dd>
</dl>
<form method="post" action="update_image_file.php" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= e($p->id) ?>">
    <div class="form-group">
        <label for="imagen">Imagen:</label><br>
        <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png" required>
    </div>
    <button type="submit" class="btn btn-primary">Actualizar</button>
    <a href="index.php" class="btn btn-secondary">Volver</a>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>
