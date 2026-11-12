<?php

namespace models;

use Ramsey\Uuid\Uuid;

class Categoria
{
    private $id;
    private $nombre;
    private $createdAt;
    private $updatedAt;
    private $isDeleted;

    public function __construct($id = null, $nombre = null, $createdAt = null, $updatedAt = null, $isDeleted = false)
    {
        $this->id = $id ?? $this->generateUUID();
        $this->nombre = $nombre;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->isDeleted = $isDeleted;
    }

    public function getId()
    {
        return $this->id;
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

    private function generateUUID(): string
    {
        return Uuid::uuid4()->toString();
    }
}
