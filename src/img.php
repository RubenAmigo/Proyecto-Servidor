<?php
// Sirve los archivos de src/uploads (imágenes de productos y favicon), que no son accesibles directamente desde la web.
$tipos = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'ico' => 'image/x-icon',
];

$nombre = basename($_GET['f'] ?? '');
$ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
$ruta = __DIR__ . '/uploads/' . $nombre;

if ($nombre === '' || !isset($tipos[$ext]) || !is_file($ruta)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $tipos[$ext]);
header('Content-Length: ' . filesize($ruta));
header('Cache-Control: public, max-age=86400');
readfile($ruta);
