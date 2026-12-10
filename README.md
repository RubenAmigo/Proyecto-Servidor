# CRUD de Productos - Tienda de Videojuegos

Repositorio de GitHub: [github.com/RubenAmigo/Proyecto-Servidor](https://github.com/RubenAmigo/Proyecto-Servidor)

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

Abre `http://localhost:8080` (o el puerto que pongas en `APP_PORT`).

Usuarios de prueba:

| Usuario | Clave    | Rol                  |
|---------|----------|----------------------|
| admin   | Admin1   | ADMIN (puede editar) |
| user    | User1    | USER (solo consulta) |
| test    | Test1    | USER (solo consulta) |
| otro    | Otro1    | Sin rol asignado (solo consulta) |

Navegación principal:

- **Productos**: listado con buscador. Desde cada fila se puede ver el detalle, editar, cambiar la imagen o eliminar el producto.
- **Nuevo Producto**: formulario de alta.
- **Login / Logout**: inicio y cierre de sesión. Si un usuario sin rol `ADMIN` intenta modificar algo, recibe un aviso de falta de permisos.

Adminer, para consultar la base de datos, está en `http://localhost:8081` (sistema PostgreSQL, servidor `postgres-db`, con los datos del `.env`).

## Desarrollo de la tienda: apartados implementados

### 1. Funcionalidad principal: CRUD de productos

Toda la lógica de base de datos está en `services/ProductosService.php`. Las páginas (`index.php`, `create.php`...) no escriben SQL: llaman a sus métodos.

- **Leer (público):** `index.php` lista los productos con un buscador por juego o consola (sin distinguir mayúsculas) y `details.php` muestra el detalle de uno, con el nombre de su categoría.
- **Crear (ADMIN):** `create.php`. Valida los datos en el servidor y, si hay errores, los muestra bajo cada campo. Al guardar se genera un `uuid` y se pone una imagen por defecto.
- **Modificar (ADMIN):** `update.php`, con las mismas validaciones. `update-image.php` y `update_image_file.php` permiten subir la imagen.
- **Eliminar (ADMIN):** `delete.php` pide confirmación, borra la imagen subida del disco y después la fila de la base de datos.
- Tras cada operación se muestra un mensaje que aparece una sola vez (mensajes *flash* guardados en la sesión).

### 2. Gestión de categorías y productos

- Cada producto pertenece a una categoría (ACCIÓN, CARRERAS, AVENTURAS, PUZZLES, OTROS). Se guarda su id (UUID) y las consultas la unen con la tabla de categorías (`LEFT JOIN`) para mostrar su nombre.
- `services/CategoriasService.php` ofrece `findAll()` y `findByName()`.
- Al crear o editar un producto se comprueba que la categoría elegida existe de verdad.
- Las categorías también se consultan desde la API (`api/categorias.php`).
- **Imágenes:** JPEG o PNG, máximo 2 MB. El archivo se guarda en `src/uploads/` con el uuid del producto como nombre y se muestra a través de `img.php`. Si se cambia o se borra, la imagen anterior se elimina del disco.

### 3. Usuarios, sesiones y roles

- Tablas `usuarios` y `user_roles`. Un usuario puede tener varios roles: `admin` tiene USER y ADMIN; `user` y `test` solo USER.
- **Login** (`login.php`): `UsersService::authenticate()` busca al usuario y comprueba la contraseña con `password_verify()` contra el hash guardado. Si algo falla, lanza una excepción y se muestra un mensaje genérico.
- **Sesiones** (`services/SessionService.php`):
  - Guarda en `$_SESSION` si hay login, el usuario y sus roles.
  - Regenera el id de sesión al iniciar sesión.
  - La sesión caduca tras 1 hora de inactividad.
  - Logout (`logout.php`) vacía la sesión, la destruye y borra su cookie.
  - Cuenta las visitas de la sesión y, con una cookie de un año, muestra la fecha del último login.
- **Roles:** `SessionService::isAdmin()` comprueba el rol ADMIN. Solo un ADMIN puede crear, modificar, cambiar la imagen o eliminar. Un USER o un invitado (sin login) solo puede consultar.
- La API usa los mismos usuarios con autenticación HTTP Basic.

### 4. Base de datos

- PostgreSQL 12, accedida con PDO. `Config.php` (patrón singleton) lee la configuración del archivo `.env` y activa las excepciones de PDO.
- `database/init.sql` crea las tablas y carga los datos de ejemplo:

| Tabla        | Contenido                                                                                              |
|--------------|--------------------------------------------------------------------------------------------------------|
| `productos`  | id (autoincremental), uuid único, juego, consola, descripcion, imagen, precio, stock, fechas e is_deleted. Clave foránea a `categorias` |
| `categorias` | id (UUID), nombre único, fechas e is_deleted                                                           |
| `usuarios`   | id, username y email únicos, contraseña cifrada                                                        |
| `user_roles` | usuario y rol. Clave foránea a `usuarios`                                                              |

- Se ejecuta sola la primera vez que arranca el contenedor.
- Adminer (puerto 8081) permite consultar los datos.

### 5. Seguridad

**Autenticación (¿quién eres?)**

- Las contraseñas no se guardan en claro, sino cifradas, y se comprueban con `password_verify()`.
- El mensaje de error no dice si falló el usuario o la contraseña.
- La sesión se regenera al entrar y caduca por inactividad.

**Autorización (¿qué puedes hacer?)**

- El rol se comprueba en el servidor, al principio de cada página de modificación. No basta con ocultar botones.
- En la API se distingue 401 (no identificado) de 403 (identificado pero sin permiso). Las comprobaciones van antes de tocar datos.

**Ataques habituales**

- **Inyección SQL:** todas las consultas son preparadas y los valores del usuario se pasan aparte con `bindParam` o `bindValue`.
- **XSS:** todo lo que se muestra en pantalla pasa por la función `e()`, que usa `htmlspecialchars()`.
- **Validación** en el servidor de todos los datos (precio, stock, categoría...). Los ids se validan con `filter_var()`.
- **Subida de archivos:** se comprueba el tipo real del archivo (no solo la extensión), solo JPEG o PNG, tamaño máximo, y el nombre lo genera el servidor. `img.php` usa `basename()` y una lista de extensiones permitidas para que no se pueda pedir otra ruta.
- La API no enseña errores internos: devuelve un 500 genérico.

**Configuración**

- El archivo `.env` (con las claves de la base de datos) está en `.gitignore` y no se sube a GitHub.

### 6. Requisitos para ejecutar la tienda

Git y Docker con Docker Compose. Los pasos están en [Instalación](#instalación). La web queda en `http://localhost:8080` y la API en `http://localhost:8080/api/productos.php`.

## Resumen de lo realizado

**Parte web (aplicación con sesiones)**

- Listado con buscador, detalle, alta, edición, borrado y cambio de imagen de productos, con login y roles `ADMIN` / `USER`.

**API REST (carpeta `src/api/`)**

- `productos.php`: GET (listado, búsqueda y producto por id), POST, PUT y DELETE, con autenticación HTTP Basic, permisos por rol y validación de datos.
- **Ampliación 1:** PATCH en `productos.php`, modifica solo los campos enviados (responde 200, 422 y 403).
- **Ampliación 2:** DELETE borra también la imagen subida del producto de `src/uploads/`.
- **Ampliación 3:** `categorias.php`, API de categorías de solo lectura (responde 200 en listado y por nombre, 404 y 405).
- **Ampliación 4:** `.htaccess` con URLs bonitas; `/api/productos/3` funciona igual que `/api/productos.php?id=3`.

**Pruebas**

- `src/test/api-productos.http`: 30 pruebas con REST Client (las 20 básicas y las de las ampliaciones). Resultados en este Readme.

## API REST de productos

Permite listar, consultar, crear, modificar y eliminar productos. Recibe y devuelve datos en formato JSON.

- URL base: `http://localhost:8080/api/productos.php` (el puerto debe coincidir con `APP_PORT` del fichero `.env`)
- Repositorio: [github.com/RubenAmigo/Proyecto-Servidor](https://github.com/RubenAmigo/Proyecto-Servidor)

### Endpoints y permisos

Se usa autenticación HTTP Basic.

| Método | URL             | Permiso     | Respuesta correcta         |
|--------|-----------------|-------------|----------------------------|
| GET    | `productos.php` | Público     | 200, lista de productos    |
| GET    | `?buscar=texto` | Público     | 200, lista filtrada        |
| GET    | `?id=N`         | Autenticado | 200, un producto           |
| POST   | `productos.php` | ADMIN       | 201, producto creado       |
| PUT    | `?id=N`         | ADMIN       | 200, producto modificado   |
| PATCH  | `?id=N`         | ADMIN       | 200, producto modificado   |
| DELETE | `?id=N`         | ADMIN       | 204, sin contenido         |

`PATCH` modifica solo los campos enviados; el resto se conserva. Ejemplo: `{ "precio": 15.5 }`.

`DELETE` borra también la imagen subida del producto (`src/uploads/`).

### Datos para POST y PUT

| Campo          | Obligatorio | Validación                   |
|----------------|:-----------:|------------------------------|
| `juego`        | Sí          | Texto no vacío               |
| `consola`      | Sí          | Texto no vacío               |
| `descripcion`  | No          | Texto                        |
| `precio`       | Sí          | Número mayor o igual que 0   |
| `stock`        | Sí          | Entero mayor o igual que 0   |
| `categoria_id` | No          | UUID de una categoría        |

En PUT, si no se envía `categoria_id`, se conserva la que tenía. Si no se envía `descripcion`, queda vacía.

### Códigos de error

| Código | Significado                                                  |
|:------:|--------------------------------------------------------------|
| 400    | Id no entero, falta el id o el cuerpo no es un JSON válido   |
| 401    | Falta la autenticación o las credenciales son incorrectas    |
| 403    | El usuario no es administrador                               |
| 404    | No existe el producto                                        |
| 405    | Método no permitido                                          |
| 422    | Datos no válidos                                             |
| 500    | Error de conexión o error interno del servidor               |

## API de categorías

URL: `http://localhost:8080/api/categorias.php`. Es de solo lectura y pública.

| Método | URL                | Respuesta                |
|--------|--------------------|--------------------------|
| GET    | `categorias.php`   | 200, lista de categorías |
| GET    | `?nombre=CARRERAS` | 200, una categoría       |
| GET    | `?nombre=NOEXISTE` | 404                      |
| Otros  | `categorias.php`   | 405                      |

El nombre debe escribirse exactamente como está guardado (mayúsculas y tildes incluidas).

## URLs bonitas

El archivo `src/api/.htaccess` usa `mod_rewrite` de Apache:

| URL bonita          | Equivale a                    |
|---------------------|-------------------------------|
| `/api/productos`    | `/api/productos.php`          |
| `/api/productos/3`  | `/api/productos.php?id=3`     |

Funcionan con los mismos métodos y permisos. Requieren el módulo `mod_rewrite`, que ya activa el Dockerfile (`a2enmod rewrite`).

## Cómo probar la API

1. Levantar los contenedores (ver Instalación).
2. Instalar en VS Code la extensión **REST Client** (Huachao Mao).
3. Abrir el archivo `src/test/api-productos.http`.
4. Comprobar que `@baseUrl`, `@apiUrl` y `@categoriaPC` son correctos.
5. Pulsar **Send Request** en cada prueba, en orden.

Las pruebas 13 y 16 a 19 usan el id del producto creado en la 08, y las 22 a 26 el creado en la 21.

## Tabla de pruebas

| Nº | Prueba                              | Credenciales   | Código esperado | Código obtenido |
|----|-------------------------------------|----------------|:---------------:|:---------------:|
| 01 | GET listado                         | Ninguna        | 200 | 200 |
| 02 | GET `?buscar=nike`                  | Ninguna        | 200 | 200 |
| 03 | GET `?id=2`                         | Ninguna        | 401 | 401 |
| 04 | GET `?id=2`                         | user / User1   | 200 | 200 |
| 05 | GET `?id=9999`                      | user / User1   | 404 | 404 |
| 06 | GET `?id=abc`                       | Ninguna        | 400 | 400 |
| 07 | GET `?id=2`                         | user / mala    | 401 | 401 |
| 08 | POST con datos correctos            | admin / Admin1 | 201 | 201 |
| 09 | POST                                | user / User1   | 403 | 403 |
| 10 | POST                                | Ninguna        | 401 | 401 |
| 11 | POST con juego vacío y precio < 0   | admin / Admin1 | 422 | 422 |
| 12 | POST con texto que no es JSON       | admin / Admin1 | 400 | 400 |
| 13 | PUT `?id=` (producto creado)        | admin / Admin1 | 200 | 200 |
| 14 | PUT sin `?id=`                      | admin / Admin1 | 400 | 400 |
| 15 | PUT `?id=9999`                      | admin / Admin1 | 404 | 404 |
| 16 | PUT `?id=` (producto creado)        | user / User1   | 403 | 403 |
| 17 | DELETE `?id=` (producto creado)     | user / User1   | 403 | 403 |
| 18 | DELETE `?id=` (producto creado)     | admin / Admin1 | 204 | 204 |
| 19 | DELETE del mismo id otra vez        | admin / Admin1 | 404 | 404 |
| 20 | OPTIONS                             | Ninguna        | 405 | 405 |

### Pruebas de las ampliaciones

| Nº | Ampliación | Prueba                    | Credenciales   | Código esperado | Código obtenido |
|----|:----------:|---------------------------|----------------|:---------------:|:---------------:|
| 21 | -          | POST producto temporal    | admin / Admin1 | 201 | 201 |
| 22 | 1          | PATCH solo el precio      | admin / Admin1 | 200 | 200 |
| 23 | 1          | PATCH precio negativo     | admin / Admin1 | 422 | 422 |
| 24 | 1          | PATCH                     | user / User1   | 403 | 403 |
| 25 | 4          | GET `/api/productos/{id}` | user / User1   | 200 | 200 |
| 26 | 2          | DELETE (borra la imagen)  | admin / Admin1 | 204 | 204 |
| 27 | 3          | GET `categorias.php`      | Ninguna        | 200 | 200 |
| 28 | 3          | GET `?nombre=CARRERAS`    | Ninguna        | 200 | 200 |
| 29 | 3          | GET `?nombre=NOEXISTE`    | Ninguna        | 404 | 404 |
| 30 | 3          | DELETE `categorias.php`   | Ninguna        | 405 | 405 |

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
      |-- api/               API REST
      |     |-- productos.php    GET, POST, PUT, PATCH y DELETE
      |     |-- categorias.php   Categorías (solo lectura)
      |     `-- .htaccess        URLs bonitas (/api/productos/3)
      |-- test/              Pruebas de la API (api-productos.http)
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
