<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../services/ProductosService.php';
require_once __DIR__ . '/../services/UsersService.php';

use config\Config;
use models\Producto;
use models\User;
use services\ProductosService;
use services\UsersService;

header('Content-Type: application/json; charset=utf-8');

function responder(int $codigo, $datos = null): void
{
    http_response_code($codigo);
    if($datos !== null){
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
    exit;
}

function productoToArray(Producto $p): array
{
    return [
        'id'                => (int) $p -> id,
        'uuid'              => $p -> uuid,
        'descripcion'       => $p -> descripcion,
        'imagen'            => $p -> imagen,
        'juego'             => $p -> juego,
        'consola'           => $p -> consola,
        'precio'            => (float) $p -> precio,
        'stock'             => (int) $p -> stock,
        'createdAt'         => $p -> createdAt,
        'updatedAt'         => $p -> updatedAt,
        'categoriaId'       => $p -> categoriaId,
        'categoriaNombre'   => $p -> categoriaNombre,
        'isDeleted'         => $p -> isDeleted,
    ];
}








?>
