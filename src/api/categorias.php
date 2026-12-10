<?php
// Ampliación 3: API de categorías (solo lectura)
//   GET categorias.php               -> 200, listado
//   GET categorias.php?nombre=PUZZLES -> 200 la categoría, o 404
//   Otros métodos                    -> 405

//1. Dependencias
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../services/CategoriasService.php';

use config\Config;
use models\Categoria;
use services\CategoriasService;

//2. Cabecera JSON
header('Content-Type: application/json; charset=utf-8');

//3. Funciones auxiliares
function responder(int $codigo, $datos = null): never
{
    http_response_code($codigo);
    if ($datos !== null) {
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
    exit;
}

function categoriaToArray(Categoria $c): array
{
    return [
        'id'        => $c->id,
        'nombre'    => $c->nombre,
        'createdAt' => $c->createdAt,
        'updatedAt' => $c->updatedAt,
        'isDeleted' => $c->isDeleted,
    ];
}

//4. Programa principal
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo !== 'GET') {
    header('Allow: GET');
    responder(405, ['error' => "Método $metodo no permitido"]);
}

try {
    $config            = Config::getInstance();
    $categoriasService = new CategoriasService($config->db);

    $nombre = $_GET['nombre'] ?? null;

    if ($nombre !== null) {
        $categoria = $categoriasService->findByName($nombre);
        if (!$categoria) {
            responder(404, ['error' => "No existe la categoría $nombre"]);
        }
        responder(200, categoriaToArray($categoria));
    }

    responder(200, array_map('categoriaToArray', $categoriasService->findAll()));
} catch (Throwable $e) {
    responder(500, ['error' => 'Error interno del servidor']);
}
