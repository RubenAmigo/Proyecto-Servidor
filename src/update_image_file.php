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

function fallar(SessionService $s, string $msg): void
{
    $s->setFlash('danger', $msg);
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['imagen'])) {
    fallar($session, 'Petición no válida');
}

$config = Config::getInstance();
$productosService = new ProductosService($config->db);

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$p = $id ? $productosService->findById($id) : null;
if (!$p) {
    fallar($session, 'El producto no existe');
}

$file = $_FILES['imagen'];
if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
    fallar($session, 'No se pudo subir la imagen (máximo 2 MB)');
}

// Solo JPEG o PNG: se comprueban tanto el MIME real como la extensión
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$extOriginal = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$porMime = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
if (!isset($porMime[$mime]) || !in_array($extOriginal, ['jpg', 'jpeg', 'png'], true)) {
    fallar($session, 'Formato no permitido: solo JPEG o PNG');
}

$ext = $porMime[$mime];
$nombre = $p->uuid . '.' . $ext;   // el nombre se genera a partir del uuid del producto
if (!is_dir($config->uploadPath)) {
    mkdir($config->uploadPath, 0775, true);
}
if (!move_uploaded_file($file['tmp_name'], $config->uploadPath . $nombre)) {
    fallar($session, 'No se pudo guardar el archivo en el servidor');
}

// Si tenía otra imagen propia con distinta extensión, se elimina
$anterior = $p->imagen;
$nuevaRuta = $config->uploadUrl . $nombre;
if ($anterior !== $nuevaRuta) {
    $config->deleteImageFile($anterior);
}

$p->imagen = $nuevaRuta;
if ($productosService->update($p)) {
    $session->setFlash('success', 'Imagen actualizada correctamente');
    header('Location: update-image.php?id=' . $p->id);
    exit;
}
fallar($session, 'No se pudo actualizar la imagen en la base de datos');
