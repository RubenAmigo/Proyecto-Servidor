# CRUD de Productos - Tienda de Videojuegos

## Descripción

Aplicación web en PHP puro (sin frameworks) para gestionar el catálogo de una tienda de videojuegos. No tiene carrito ni compra: cualquier visitante puede consultar los productos y solo los administradores pueden modificarlos.

Funcionalidades básicas:

- Listado de productos con buscador por juego o consola, y página de detalle.
- Alta, edición, cambio de imagen y borrado de productos (solo administradores).
- Login y logout con sesiones y dos roles: `ADMIN` y `USER`.

## Tecnologías utilizadas

- **PHP 8.3** con **Apache**
- **PostgreSQL 12**, accedida con **PDO**
- **Docker** y **Docker Compose**
- **Composer**: `vlucas/phpdotenv` (variables de entorno), `ramsey/uuid` (identificadores) y `phpunit` (pruebas)
- **HTML**, **Bootstrap 4** y **jQuery** (cargados por CDN)

## Requisitos previos

- [Git](https://git-scm.com/)
- [Docker](https://www.docker.com/) y Docker Compose (incluido en Docker Desktop)

PHP, PostgreSQL y Composer no hace falta instalarlos: se ejecutan dentro de los contenedores.

## Instalación

1. Clonar el repositorio:

```
git clone https://github.com/RubenAmigo/Proyecto-Servidor.git
cd Proyecto-Servidor
```

2. Crear en la raíz un fichero `.env` con este contenido (puedes cambiar los valores):

```
APP_PORT=8080
POSTGRES_HOST=postgres-db
POSTGRES_PORT=5432
POSTGRES_DB=tienda
POSTGRES_USER=usuario
POSTGRES_PASSWORD=clave
```

3. Instalar las dependencias de Composer:

```
docker compose run --rm php-app composer install
```

4. Levantar los contenedores:

```
docker compose up -d --build
```

La base de datos se crea e importa sola desde `database/init.sql` la primera vez que arranca PostgreSQL. Si necesitas reiniciarla desde cero, ejecuta `docker compose down -v` y vuelve a levantar los contenedores.

## Uso básico

Abre `http://localhost` (o `http://localhost:APP_PORT` si has cambiado el puerto).

Usuarios de prueba:

| Usuario | Clave    | Rol                         |
|---------|----------|-----------------------------|
| admin   | Admin1   | ADMIN (puede editar)        |
| user    | User1    | USER (solo consulta)        |
| test    | test     | USER (solo consulta)        |

Navegación principal:

- **Productos**: listado con buscador. Desde cada fila se puede ver el detalle, editar, cambiar la imagen o eliminar el producto.
- **Nuevo Producto**: formulario de alta.
- **Login / Logout**: inicio y cierre de sesión. Si un usuario sin rol `ADMIN` intenta modificar algo, recibe un aviso de falta de permisos.

Adminer, para consultar la base de datos, está en `http://localhost:8081` (sistema PostgreSQL, servidor `postgres-db`, con los datos del `.env`).

## Estructura del proyecto

```
/
|-- .env                  Variables de entorno (no se sube al repositorio)
|-- composer.json         Dependencias PHP
|-- docker-compose.yml    Servicios: aplicación, base de datos y Adminer
|-- Dockerfile            Imagen de PHP 8.3 + Apache
|-- database/
|     `-- init.sql        Tablas y datos iniciales
`-- src/                  Código de la aplicación (raíz web)
      |-- index.php          Listado de productos y buscador
      |-- details.php        Detalle de un producto
      |-- create.php         Alta de producto (ADMIN)
      |-- update.php         Edición de producto (ADMIN)
      |-- delete.php         Borrado de producto (ADMIN)
      |-- update-image.php   Formulario para cambiar la imagen
      |-- update_image_file.php  Procesa la subida de la imagen
      |-- login.php / logout.php  Autenticación
      |-- header.php / footer.php Cabecera y pie comunes
      |-- img.php            Sirve las imágenes y el favicon
      |-- config/            Configuración y conexión PDO
      |-- models/            Producto, Categoria y User
      |-- services/          Acceso a datos y gestión de sesión
      `-- uploads/           Imágenes subidas y favicon.ico
```

## Autores y créditos

- Rubén Amigó - [github.com/RubenAmigo](https://github.com/RubenAmigo)
- Proyecto del módulo de Desarrollo en Entorno Servidor, 2º DAW, IES Juan de Garay.

## Licencia

Uso educativo.