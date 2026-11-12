<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/services/SessionService.php';
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/services/ProductosService.php';
require_once __DIR__ . '/services/CategoriasService.php';

use config\Config;
use services\ProductosService;
use services\SessionService;

SessionService::getInstance();
$config = Config::getInstance();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$p = $id ? (new ProductosService($config->db))->findById($id) : null;
if (!$p) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/header.php';
?>
<h1>Detalles del Producto</h1>
<dl class="row">
    <dt class="col-sm-2">ID:</dt><dd class="col-sm-10"><?= e($p->id) ?></dd>
    <dt class="col-sm-2">Juego:</dt><dd class="col-sm-10"><?= e($p->juego) ?></dd>
    <dt class="col-sm-2">Consola:</dt><dd class="col-sm-10"><?= e($p->consola) ?></dd>
    <dt class="col-sm-2">Descripción:</dt><dd class="col-sm-10"><?= e($p->descripcion) ?></dd>
    <dt class="col-sm-2">Precio:</dt><dd class="col-sm-10"><?= e($p->precio) ?></dd>
    <dt class="col-sm-2">Imagen:</dt>
    <dd class="col-sm-10"><img src="<?= e($config->imageUrl($p->imagen)) ?>" alt="Producto Image" height="150"></dd>
    <dt class="col-sm-2">Stock:</dt><dd class="col-sm-10"><?= e($p->stock) ?></dd>
    <dt class="col-sm-2">Categoría:</dt><dd class="col-sm-10"><?= e($p->categoriaNombre) ?></dd>
</dl>
<a href="index.php" class="btn btn-primary">Volver</a>
<?php require_once __DIR__ . '/footer.php'; ?>
