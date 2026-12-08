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

try {
    $config             = Config::getInstance();
    $productosService   = new ProductosService($config->db);
    $usersService       = new UsersService($config->db);
}catch (Throwable $e){
    responder(500, ['error' => 'No se ha podido conectar con la base de datos']);
}

$metodo = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

if ($id === false) {
    responder(400, ['error' => 'El id debe ser un número entero']);
}

try {
    switch($metodo){
        case 'GET':
            if ($id !== null) {
                // GET ?id=3 -> un producto
                $producto = $productosService->findById($id);
                if (!$producto) {
                    responder(404, ['error' => "No existe el producto con id $id"]);
                }
                responder(200, productoToArray($producto));
            }

            //GET sin id -> listado, con búsqueda opcional
            $buscar     = $_GET['buscar'] ?? null;
            $productos  = $productosService->findAllWithCategoryName($buscar);
            responder(200, array_map('productoToArray', $productos));
            break;

        default:
            header('Allow: GET, POST, PUT, DELETE');
            responder(405, ['error' => "Método $metodo no permitido"]);
    }
}catch (Throwable $e){
    //Nunca enseñamos el error interno al cliente (seguridad)
    responder(500, ['error' => 'Error interno del servidor']);
}

?>
