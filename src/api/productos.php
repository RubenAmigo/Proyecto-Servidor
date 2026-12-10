<?php
//1. Dependencias
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../services/ProductosService.php';
require_once __DIR__ . '/../services/UsersService.php';

use config\Config;
use models\Producto;
use models\User;
use services\ProductosService;
use services\UsersService;

//2. Cabecera JSON
header('Content-Type: application/json; charset=utf-8');

//3. Funciones auxiliares
//  3.1 responder()
function responder(int $codigo, $datos = null): never
{
    http_response_code($codigo);
    if($datos !== null){
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
    exit;
}

//  3.2 prodcutoToArray()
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

//  3.3 autenticar()
function autenticar(UsersService $usersService): User
{
    $usuario    = $_SERVER['PHP_AUTH_USER'] ?? null;
    $password   = $_SERVER['PHP_AUTH_PW'] ?? null;

    if ($usuario === null || $password === null) {
        header('WWW-Authenticate: Basic realm="API Productos"');
        responder(401, ['error' => 'Debes autenticarte']);
    }

    try {
        return $usersService->authenticate($usuario, $password);
    } catch (Exception $e) {
        header('WWW-Authenticate: Basic realm="API Productos"');
        responder(401, ['error' => 'Usuario o contraseña incorrectos']);
    }
}

//  3.4 exigirAdmin()
function exigirAdmin(User $user): void
{
    if(!in_array('ADMIN', $user->roles ?? [])){
        responder(403, ['error' => 'No tienes permisos para esta operación']);
    }
}

//  3.5 leerJSON
function leerJson(): array
{
    $cuerpo = file_get_contents('php://input');
    $datos  = json_decode($cuerpo, true);

    if (!is_array($datos)) {
        responder(400, ['error' => 'El cuerpo de la petición debe ser un JSON válido']);
    }
    return $datos;
}

//  3.6 validarProducto
function validarProducto(array $d): array
{
    $errores = [];

    if (!is_string($d['juego'] ?? null) || trim($d['juego']) === '') {
        $errores['juego'] = 'El nombre del juego es obligatorio';
    }
    if (!is_string($d['consola'] ?? null) || trim($d['consola']) === '') {
        $errores['consola'] = 'La consola es obligatoria';
    }
    if (isset($d['descripcion']) && !is_string($d['descripcion'])) {
        $errores['descripcion'] = 'La descripción debe ser un texto';
    }
    if (!isset($d['precio']) || !is_numeric($d['precio']) || $d['precio'] < 0) {
        $errores['precio'] = 'El precio debe ser un número mayor o igual que 0';
    }
    if (!isset($d['stock']) || is_array($d['stock'])
        || filter_var($d['stock'], FILTER_VALIDATE_INT) === false || $d['stock'] < 0) {
        $errores['stock'] = 'El stock debe ser un número entero mayor o igual que 0';
    }
    // La categoría es opcional, pero si viene debe tener formato UUID
    if (!empty($d['categoria_id']) && (!is_string($d['categoria_id'])
        || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $d['categoria_id']))) {
        $errores['categoria_id'] = 'La categoría debe ser un UUID válido';
    }
    return $errores;
}

//4. Programa Principal
//  4.1 Servicios, metodo e id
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

//  4.2 Enrutador: switch ($metodo)
try {
    switch($metodo){
        case 'GET':
            if ($id !== null) {
                // GET ?id=3 -> un producto (como details.php: requiere login)
                autenticar($usersService);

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
        
        //  4.3 POST
        case 'POST':
             // Primero ¿quién eres? (401) y después ¿eres ADMIN? (403)
            exigirAdmin(autenticar($usersService));

            // Leemos y validamos el JSON (400 / 422)
            $datos   = leerJson();
            $errores = validarProducto($datos);
            if ($errores) {
                responder(422, ['error' => 'Datos no válidos', 'detalles' => $errores]);
            }

            // Creamos el Producto vacío y lo rellenamos con el método mágico __set
            $producto = new Producto();
            $producto->juego       = trim($datos['juego']);
            $producto->consola      = trim($datos['consola']);
            $producto->descripcion = trim($datos['descripcion'] ?? '');
            $producto->precio      = (float) $datos['precio'];
            $producto->stock       = (int) $datos['stock'];
            $producto->categoriaId = $datos['categoria_id'] ?? null;

            // save() es el mismo método que usa create.php:
            // genera el uuid, pone la imagen por defecto y las fechas
            $productosService->save($producto);

            // lastInsertId() nos da el id que acaba de asignar la base de datos.
            // Volvemos a leer el producto para devolverlo completo
            $nuevoId = (int) $config->db->lastInsertId();
            header("Location: productos.php?id=$nuevoId");   // dónde está el recurso nuevo
            responder(201, productoToArray($productosService->findById($nuevoId)));
            break;

        //  4.4 PUT
        case 'PUT':
            exigirAdmin(autenticar($usersService));

            if ($id === null) {
                responder(400, ['error' => 'Falta el id del producto (?id=)']);
            }
            $producto = $productosService->findById($id);
            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            $datos   = leerJson();
            $errores = validarProducto($datos);
            if ($errores) {
                responder(422, ['error' => 'Datos no válidos', 'detalles' => $errores]);
            }

            $producto->juego       = trim($datos['juego']);
            $producto->consola      = trim($datos['consola']);
            $producto->descripcion = trim($datos['descripcion'] ?? '');
            $producto->precio      = (float) $datos['precio'];
            $producto->stock       = (int) $datos['stock'];
            $producto->categoriaId = $datos['categoria_id'] ?? $producto->categoriaId;

            $productosService->update($producto);

            // Volvemos a leerlo para devolver los datos actualizados
            responder(200, productoToArray($productosService->findById($id)));
            break;

        //  4.5 PATCH (Ampliación 1): modifica solo los campos enviados
        case 'PATCH':
            exigirAdmin(autenticar($usersService));

            if ($id === null) {
                responder(400, ['error' => 'Falta el id del producto (?id=)']);
            }
            $producto = $productosService->findById($id);
            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            $datos = leerJson();

            // Juntamos lo que ya hay con lo enviado (lo enviado gana)
            // para poder reutilizar validarProducto()
            $actual = [
                'juego'        => $producto->juego,
                'consola'      => $producto->consola,
                'descripcion'  => $producto->descripcion,
                'precio'       => $producto->precio,
                'stock'        => $producto->stock,
                'categoria_id' => $producto->categoriaId,
            ];
            $completo = array_merge($actual, $datos);

            $errores = validarProducto($completo);
            if ($errores) {
                responder(422, ['error' => 'Datos no válidos', 'detalles' => $errores]);
            }

            $producto->juego       = trim($completo['juego']);
            $producto->consola     = trim($completo['consola']);
            $producto->descripcion = trim($completo['descripcion'] ?? '');
            $producto->precio      = (float) $completo['precio'];
            $producto->stock       = (int) $completo['stock'];
            // Si llega vacía, se conserva la categoría que tenía
            $producto->categoriaId = !empty($completo['categoria_id'])
                ? $completo['categoria_id']
                : $producto->categoriaId;

            $productosService->update($producto);
            responder(200, productoToArray($productosService->findById($id)));
            break;

        //  4.6 DELETE
        case 'DELETE':
            exigirAdmin(autenticar($usersService));

            if ($id === null) {
                responder(400, ['error' => 'Falta el id del producto (?id=)']);
            }
            $producto = $productosService->findById($id);
            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            // Ampliación 2: si se borra el registro, se borra también su imagen.
            // deleteImageFile() ignora las URLs externas (imagen por defecto)
            if ($productosService->deleteById($id)) {
                $config->deleteImageFile($producto->imagen);
            }
            responder(204);   // 204 No Content: borrado, sin cuerpo
            break;

        default:
            header('Allow: GET, POST, PUT, PATCH, DELETE');
            responder(405, ['error' => "Método $metodo no permitido"]);
    }
}catch (Throwable $e){
    //Nunca enseñamos el error interno al cliente (seguridad)
    responder(500, ['error' => 'Error interno del servidor']);
}

?>