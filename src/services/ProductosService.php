<?php

namespace services;

use models\Producto;
use PDO;
use Ramsey\Uuid\Uuid;

require_once __DIR__ . '/../models/Producto.php';

class ProductosService
{
    private $pdo;

    private const SELECT = "SELECT p.*, c.nombre AS categoria_nombre
                            FROM productos p
                            LEFT JOIN categorias c ON p.categoria_id = c.id";

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    private function toProducto(array $r): Producto
    {
        return new Producto(
            $r['id'], $r['uuid'], $r['descripcion'], $r['imagen'], $r['juego'], $r['consola'],
            $r['precio'], $r['stock'], $r['created_at'], $r['updated_at'],
            $r['categoria_id'], $r['categoria_nombre'], $r['is_deleted']
        );
    }

    public function findAllWithCategoryName($searchTerm = null): array
    {
        $sql = self::SELECT . " WHERE p.is_deleted = false";
        $term = trim((string)$searchTerm);
        if ($term !== '') {
            $sql .= " AND (p.juego ILIKE :t1 OR p.consola ILIKE :t2)";
        }
        $sql .= " ORDER BY p.id ASC";

        $stmt = $this->pdo->prepare($sql);
        if ($term !== '') {
            $like = "%$term%";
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

    public function findById($id): ?Producto
    {
        $stmt = $this->pdo->prepare(self::SELECT . " WHERE p.id = :id AND p.is_deleted = false");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->toProducto($row) : null;
    }

    public function save(Producto $p): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO productos (uuid, juego, consola, descripcion, imagen, precio, stock, categoria_id, created_at, updated_at)
             VALUES (:uuid, :juego, :consola, :descripcion, :imagen, :precio, :stock, :categoria_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)"
        );
        $uuid = Uuid::uuid4()->toString();
        $imagen = $p->imagen ?? Producto::$IMAGEN_DEFAULT;
        $stmt->bindParam(':uuid', $uuid, PDO::PARAM_STR);
        $stmt->bindParam(':juego', $p->juego, PDO::PARAM_STR);
        $stmt->bindParam(':consola', $p->consola, PDO::PARAM_STR);
        $stmt->bindParam(':descripcion', $p->descripcion, PDO::PARAM_STR);
        $stmt->bindParam(':imagen', $imagen, PDO::PARAM_STR);
        $stmt->bindParam(':precio', $p->precio);
        $stmt->bindParam(':stock', $p->stock, PDO::PARAM_INT);
        $stmt->bindParam(':categoria_id', $p->categoriaId, PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function update(Producto $p): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE productos
             SET juego = :juego, consola = :consola, descripcion = :descripcion, imagen = :imagen,
                 precio = :precio, stock = :stock, categoria_id = :categoria_id, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        );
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

    /** Eliminación física */
    public function deleteById($id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM productos WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** Valida los datos del formulario. Devuelve un array campo => mensaje (vacío si todo es correcto) */
    public static function validar(array $d, array $idsCategoria): array
    {
        $e = [];
        if ($d['juego'] === '') $e['juego'] = 'El juego es obligatorio';
        elseif (mb_strlen($d['juego']) > 255) $e['juego'] = 'Máximo 255 caracteres';

        if ($d['consola'] === '') $e['consola'] = 'La consola es obligatoria';
        elseif (mb_strlen($d['consola']) > 255) $e['consola'] = 'Máximo 255 caracteres';

        if (mb_strlen($d['descripcion']) > 255) $e['descripcion'] = 'Máximo 255 caracteres';

        if (!is_numeric($d['precio']) || $d['precio'] < 0) $e['precio'] = 'El precio debe ser un número igual o mayor que 0';
        if (filter_var($d['stock'], FILTER_VALIDATE_INT) === false || $d['stock'] < 0) $e['stock'] = 'El stock debe ser un entero igual o mayor que 0';
        if (!in_array($d['categoria_id'], $idsCategoria, true)) $e['categoria_id'] = 'Seleccione una categoría válida';
        return $e;
    }
}
