<?php

namespace config;

use Dotenv\Dotenv;
use PDO;

class Config
{
    private static ?Config $instance = null;

    public PDO $db;
    public string $uploadPath;
    public string $uploadUrl = 'uploads/';

    private function __construct()
    {
        $root = __DIR__ . '/../../';
        if (file_exists($root . '.env')) {
            Dotenv::createImmutable($root)->safeLoad();
        }

        $host = $this->env('POSTGRES_HOST', 'postgres-db');
        $port = $this->env('POSTGRES_PORT', '5432');
        $name = $this->env('POSTGRES_DB', 'tienda');
        $user = $this->env('POSTGRES_USER', 'admin');
        $pass = $this->env('POSTGRES_PASSWORD', 'admin123');

        $this->db = new PDO("pgsql:host=$host;port=$port;dbname=$name", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // Carpeta física donde se guardan las imágenes y el favicon (src/uploads). Se sirven mediante public/img.php
        $this->uploadPath = __DIR__ . '/../uploads/';
    }

    public static function getInstance(): Config
    {
        if (self::$instance === null) {
            self::$instance = new Config();
        }
        return self::$instance;
    }

    private function env(string $key, string $default): string
    {
        return $_ENV[$key] ?? (getenv($key) ?: $default);
    }

    /** URL para mostrar una imagen: las URLs externas se dejan tal cual; las subidas se sirven con img.php */
    public function imageUrl(?string $imagen): string
    {
        if (!$imagen) {
            return '';
        }
        if (preg_match('#^https?://#i', $imagen)) {
            return $imagen;
        }
        $nombre = basename($imagen);
        $path = $this->uploadPath . $nombre;
        $v = is_file($path) ? '&v=' . filemtime($path) : '';
        return 'img.php?f=' . rawurlencode($nombre) . $v;
    }

    /** Borra del disco una imagen subida (ignora URLs externas y la imagen por defecto) */
    public function deleteImageFile(?string $imagen): void
    {
        if (!$imagen || preg_match('#^https?://#i', $imagen)) {
            return;
        }
        $path = $this->uploadPath . basename($imagen);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
