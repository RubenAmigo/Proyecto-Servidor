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
    echo "<script>alert('No tienes permisos para eliminar un producto'); window.location.href = 'index.php';</script>";
    exit;
}

$config = Config::getInstance();
$productosService = new ProductosService($config->db);

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$p = $id ? $productosService->findById($id) : null;
if (!$p) {
    header('Location: index.php');
    exit;
}

// Primero la imagen física (si es una subida propia), después el registro
$config->deleteImageFile($p->imagen);
if ($productosService->deleteById($id)) {
    $session->setFlash('success', 'Producto eliminado correctamente');
} else {
    $session->setFlash('danger', 'No se pudo eliminar el producto');
}
header('Location: index.php');
exit;
