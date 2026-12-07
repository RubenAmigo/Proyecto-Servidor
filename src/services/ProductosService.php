<?php
/*
 * ARCHIVO: src/services/ProductosService.php
 * -----------------------------------------------------------------
 * QUÉ HACE:
 *   SERVICIO con TODA la lógica de base de datos de los productos
 *   (el CRUD): leer, buscar, crear, modificar y eliminar. Las páginas
 *   (index.php, create.php...) nunca escriben SQL: llaman a estos métodos.
 *
 * MÉTODOS:
 *   findAllWithCategoryName($texto) -> lista de productos (con buscador)
 *   findById($id)                   -> un producto por su id
 *   save($producto)                 -> CREAR   (INSERT)
 *   update($producto)               -> MODIFICAR (UPDATE)
 *   deleteById($id)                 -> ELIMINAR (DELETE)
 *   validar(...)                    -> comprueba los datos del formulario
 *
 * SEGURIDAD:
 *   Todas las consultas son PREPARADAS: los valores del usuario nunca se
 *   pegan dentro del texto SQL, se pasan aparte (bindParam/bindValue).
 *   Así se evita la INYECCIÓN SQL.
 */

namespace services;

use models\Producto;
use PDO;
use Ramsey\Uuid\Uuid;

require_once __DIR__ . '/../models/Producto.php';

class ProductosService
{
    private $pdo; // conexión a la base de datos

    // Consulta base que reutilizan varios métodos. El LEFT JOIN une cada
    // producto con su categoría para obtener también el NOMBRE de la
    // categoría (categoria_nombre). "p" y "c" son alias de las tablas.
    // "const" = valor fijo que no cambia. Se usa como self::SELECT.
    private const SELECT = "SELECT p.*, c.nombre AS categoria_nombre
                            FROM productos p
                            LEFT JOIN categorias c ON p.categoria_id = c.id";

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Convierte una fila de la base de datos (array) en un objeto Producto.
    // Es privada: solo se usa dentro de esta clase.
    private function toProducto(array $r): Producto
    {
        return new Producto(
            $r['id'], $r['uuid'], $r['descripcion'], $r['imagen'], $r['juego'], $r['consola'],
            $r['precio'], $r['stock'], $r['created_at'], $r['updated_at'],
            $r['categoria_id'], $r['categoria_nombre'], $r['is_deleted']
        );
    }

    /**
     * LEER (listado). Devuelve un array de objetos Producto.
     * Si se pasa un texto, filtra por juego o consola.
     */
    public function findAllWithCategoryName($searchTerm = null): array
    {
        // Solo mostramos los productos no borrados.
        $sql = self::SELECT . " WHERE p.is_deleted = false";
        $term = trim((string)$searchTerm); // quitamos espacios sobrantes
        if ($term !== '') {
            // ILIKE busca sin distinguir mayúsculas/minúsculas (propio de PostgreSQL).
            // Usamos :t1 y :t2 distintos porque PDO con PostgreSQL no permite repetir el mismo nombre.
            $sql .= " AND (p.juego ILIKE :t1 OR p.consola ILIKE :t2)";
        }
        $sql .= " ORDER BY p.id ASC";

        $stmt = $this->pdo->prepare($sql);
        if ($term !== '') {
            $like = "%$term%"; // los % significan "cualquier texto antes o después"
            $stmt->bindParam(':t1', $like, PDO::PARAM_STR);
            $stmt->bindParam(':t2', $like, PDO::PARAM_STR);
        }
        $stmt->execute();

        $productos = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $productos[] = $this->toProducto($row);
        }
        return $productos;
    }

    /**
     * LEER (uno). Devuelve el Producto con ese id, o null si no existe.
     */
    public function findById($id): ?Producto
    {
        $stmt = $this->pdo->prepare(self::SELECT . " WHERE p.id = :id AND p.is_deleted = false");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT); // PARAM_INT: debe ser un entero
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->toProducto($row) : null;
    }

    /**
     * CREAR. Inserta un producto nuevo. Devuelve true si todo fue bien.
     * Genera el uuid automáticamente y pone la imagen por defecto si no hay.
     */
    public function save(Producto $p): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO productos (uuid, juego, consola, descripcion, imagen, precio, stock, categoria_id, created_at, updated_at)
            VALUES (:uuid, :juego, :consola, :descripcion, :imagen, :precio, :stock, :categoria_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)"
        );
        $uuid = Uuid::uuid4()->toString(); // identificador único nuevo
        $imagen = $p->imagen ?? Producto::$IMAGEN_DEFAULT;
        // bindValue enlaza cada ":parametro" con su valor real. Se usa bindValue
        // y NO bindParam porque $p->juego se lee con el método mágico __get, y
        // bindParam exige una variable real (por referencia): daría un aviso
        // (Notice) que impediría la redirección posterior.
        $stmt->bindValue(':uuid', $uuid, PDO::PARAM_STR);
        $stmt->bindValue(':juego', $p->juego, PDO::PARAM_STR);
        $stmt->bindValue(':consola', $p->consola, PDO::PARAM_STR);
        $stmt->bindValue(':descripcion', $p->descripcion, PDO::PARAM_STR);
        $stmt->bindValue(':imagen', $imagen, PDO::PARAM_STR);
        $stmt->bindValue(':precio', $p->precio);
        $stmt->bindValue(':stock', $p->stock, PDO::PARAM_INT);
        $stmt->bindValue(':categoria_id', $p->categoriaId, PDO::PARAM_STR);
        return $stmt->execute(); // true si se ejecutó bien
    }

    /**
     * MODIFICAR. Actualiza todos los campos editables del producto
     * (incluida la imagen) y la fecha de modificación.
     */
    public function update(Producto $p): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE productos
             SET juego = :juego, consola = :consola, descripcion = :descripcion, imagen = :imagen,
                 precio = :precio, stock = :stock, categoria_id = :categoria_id, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        );
        // Igual que en save(): bindValue, porque las propiedades se leen con __get.
        $stmt->bindValue(':juego', $p->juego, PDO::PARAM_STR);
        $stmt->bindValue(':consola', $p->consola, PDO::PARAM_STR);
        $stmt->bindValue(':descripcion', $p->descripcion, PDO::PARAM_STR);
        $stmt->bindValue(':imagen', $p->imagen, PDO::PARAM_STR);
        $stmt->bindValue(':precio', $p->precio);
        $stmt->bindValue(':stock', $p->stock, PDO::PARAM_INT);
        $stmt->bindValue(':categoria_id', $p->categoriaId, PDO::PARAM_STR);
        $stmt->bindValue(':id', $p->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * ELIMINAR. Borra físicamente el producto de la tabla (DELETE).
     */
    public function deleteById($id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM productos WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * VALIDACIÓN de los datos de los formularios de crear y modificar.
     * "static" = se llama sin crear objeto: ProductosService::validar(...)
     *
     * Recibe los datos del formulario ($d) y la lista de ids de categorías
     * válidas. Devuelve un array "campo => mensaje de error". Si el array
     * está vacío, todo es correcto.
     */
    public static function validar(array $d, array $idsCategoria): array
    {
        $e = []; // aquí vamos acumulando los errores
        if ($d['juego'] === '') $e['juego'] = 'El juego es obligatorio';
        elseif (mb_strlen($d['juego']) > 255) $e['juego'] = 'Máximo 255 caracteres'; // mb_strlen cuenta bien los acentos

        if ($d['consola'] === '') $e['consola'] = 'La consola es obligatoria';
        elseif (mb_strlen($d['consola']) > 255) $e['consola'] = 'Máximo 255 caracteres';

        if (mb_strlen($d['descripcion']) > 255) $e['descripcion'] = 'Máximo 255 caracteres';

        // is_numeric: ¿es un número? El precio no puede ser negativo.
        if (!is_numeric($d['precio']) || $d['precio'] < 0) $e['precio'] = 'El precio debe ser un número igual o mayor que 0';
        // FILTER_VALIDATE_INT: ¿es un número entero? Devuelve false si no.
        if (filter_var($d['stock'], FILTER_VALIDATE_INT) === false || $d['stock'] < 0) $e['stock'] = 'El stock debe ser un entero igual o mayor que 0';
        // in_array: la categoría elegida debe estar en la lista de categorías reales.
        if (!in_array($d['categoria_id'], $idsCategoria, true)) $e['categoria_id'] = 'Seleccione una categoría válida';
        return $e;
    }
}