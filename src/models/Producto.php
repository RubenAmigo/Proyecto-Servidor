<?php

namespace models;

class Producto
{
    public static string $IMAGEN_DEFAULT = 'https://via.placeholder.com/150';

    private $id;
    private $uuid;
    private $descripcion;
    private $imagen;
    private $juego;
    private $consola;
    private $precio;
    private $stock;
    private $createdAt;
    private $updatedAt;
    private $categoriaId;
    private $categoriaNombre;
    private $isDeleted;

    public function __construct(
        $id = null, $uuid = null, $descripcion = null, $imagen = null, $juego = null, $consola = null,
        $precio = 0.0, $stock = 0, $createdAt = null, $updatedAt = null,
        $categoriaId = null, $categoriaNombre = null, $isDeleted = false
    ) {
        $this->id = $id;
        $this->uuid = $uuid;
        $this->descripcion = $descripcion;
        $this->imagen = $imagen ?? self::$IMAGEN_DEFAULT;
        $this->juego = $juego;
        $this->consola = $consola;
        $this->precio = $precio;
        $this->stock = $stock;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->categoriaId = $categoriaId;
        $this->categoriaNombre = $categoriaNombre;
        $this->isDeleted = $isDeleted;
    }

    public function __get($name)
    {
        return property_exists($this, $name) ? $this->$name : null;
    }

    public function __set($name, $value)
    {
        if (property_exists($this, $name)) {
            $this->$name = $value;
        }
    }
}
