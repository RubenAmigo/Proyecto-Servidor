<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/services/SessionService.php';
require_once __DIR__ . '/../src/config/Config.php';
require_once __DIR__ . '/../src/services/ProductosService.php';
require_once __DIR__ . '/../src/services/CategoriasService.php';

use config\Config;
use services\ProductosService;
use services\SessionService;

$session = SessionService::getInstance();
$session->countVisit();
$config = Config::getInstance();

$search = trim($_GET['search'] ?? '');
$productos = (new ProductosService($config->db))->findAllWithCategoryName($search);

require_once __DIR__ . '/../src/header.php';
?>
<h1>Listado de Productos</h1>
<p class="lead">Bienvenido/a, <strong><?= e($session->getUsername()) ?></strong></p>

<form method="get" action="index.php" class="mb-3">
    <div class="input-group">
        <input type="text" class="form-control" name="search" placeholder="Juego o Consola" value="<?= e($search) ?>">
        <div class="input-group-append">
            <button class="btn btn-primary" type="submit">Buscar</button>
        </div>
    </div>
</form>

<div class="table-responsive">
<table class="table">
    <thead>
    <tr>
        <th>ID</th><th>Juego</th><th>Consola</th><th>Precio</th><th>Stock</th><th>Imagen</th><th>Acciones</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($productos as $p): ?>
        <tr>
            <td><?= e($p->id) ?></td>
            <td><?= e($p->juego) ?></td>
            <td><?= e($p->consola) ?></td>
            <td><?= e($p->precio) ?></td>
            <td><?= e($p->stock) ?></td>
            <td><img src="<?= e($config->imageUrl($p->imagen)) ?>" alt="Imagen del producto" height="60"></td>
            <td class="text-nowrap">
                <a href="details.php?id=<?= e($p->id) ?>" class="btn btn-primary btn-sm">Detalles</a>
                <a href="update.php?id=<?= e($p->id) ?>" class="btn btn-secondary btn-sm">Editar</a>
                <a href="update-image.php?id=<?= e($p->id) ?>" class="btn btn-info btn-sm">Imagen</a>
                <a href="delete.php?id=<?= e($p->id) ?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('¿Estás seguro de que deseas eliminar este producto?');">Eliminar</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$productos): ?>
        <tr><td colspan="7" class="text-center">No hay productos</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<a href="create.php" class="btn btn-success">Nuevo Producto</a>

<?php if ($session->isLoggedIn()): ?>
    <p class="text-center small mt-4">
        Nº de visitas: <?= e($session->getVisitas()) ?>, desde el último login en: <?= e($session->getUltimoLogin()) ?>
    </p>
<?php endif; ?>
<?php require_once __DIR__ . '/../src/footer.php'; ?>
