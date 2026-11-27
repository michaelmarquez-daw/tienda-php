# Surco Discos: tienda de vinilos en PHP

Tienda online pequeña de discos de vinilo hecha con PHP sin frameworks y MySQL/MariaDB. Tiene catálogo con búsqueda y filtro por género, carrito, registro de clientes, pedidos con control de stock y un panel de administración para gestionar los discos y los pedidos.

Los grupos, discos y portadas son inventados (las portadas son SVG sencillos generados por mí).

![Catálogo de la tienda](docs/captura.png)

## Qué practico

Lo hice durante el curso para el módulo de Desarrollo Web en Entorno Servidor (2º de DAW), aprovechando también lo de Bases de Datos de 1º.

- Sesiones en PHP (`$_SESSION`) para el login y el carrito.
- Acceso a datos con PDO y consultas preparadas, sin concatenar nunca datos del usuario en el SQL.
- Registro e inicio de sesión con `password_hash` / `password_verify` y `session_regenerate_id`.
- Transacciones: el pedido, sus líneas y la bajada de stock se guardan todo junto o nada (`beginTransaction`, `commit`, `rollBack`).
- Seguridad básica: `htmlspecialchars` al imprimir, token CSRF en todos los formularios POST, comprobación de rol en las páginas de administración y patrón PRG (redirigir después de un POST).
- Diseño de la base de datos con claves primarias, foráneas, `UNIQUE` y `CHECK`.
- Validación de formularios en el servidor mostrando los errores al lado de cada campo.

## Tecnologías

- PHP 8.1 o superior (probado con el PHP 8.2 de XAMPP)
- MariaDB 10.4 (la de XAMPP) o MySQL 8
- HTML5 y CSS3 sin librerías
- Git Bash y curl para la prueba automática del flujo

## Cómo ejecutarlo

### 1. Crear la base de datos

Arranca MySQL desde el panel de control de XAMPP. Después importa los dos archivos de `sql/` en este orden:

- Con phpMyAdmin: pestaña *Importar*, primero `esquema.sql` y luego `datos.sql`.
- O desde una consola `cmd` (en PowerShell no funciona el `<`), dentro de la carpeta del proyecto:

```
C:\xampp\mysql\bin\mysql.exe -u root < sql\esquema.sql
C:\xampp\mysql\bin\mysql.exe -u root < sql\datos.sql
```

`esquema.sql` borra la base de datos `tienda_vinilos` si ya existía, así que sirve también para dejarla como al principio.

### 2a. Con el servidor integrado de PHP (lo que uso yo)

Desde la carpeta del proyecto:

```
C:\xampp\php\php.exe -S 127.0.0.1:8081 -t public
```

Y abre http://127.0.0.1:8081 en el navegador. La opción `-t public` hace que solo se pueda acceder a la carpeta `public/`.

### 2b. Con el Apache de XAMPP

1. Copia la carpeta del proyecto a `C:\xampp\htdocs\tienda-php`.
2. En `config.php` cambia `url_base` a `'/tienda-php/public'`.
3. Arranca Apache y abre http://localhost/tienda-php/public/

Entra siempre por `/tienda-php/public/`: la raíz del proyecto no es la web (si entras en `/tienda-php/` el `index.php` de la raíz te redirige). Si ya tenías una `tienda_vinilos` antigua, vuelve a importar los dos `.sql` del paso 1.

Las carpetas `includes/`, `sql/` y `pruebas/` llevan un `.htaccess` con `Require all denied` para que Apache no las sirva.

### Configuración

`config.php` trae los valores por defecto de XAMPP (`root` sin contraseña en `127.0.0.1:3306`). Si tu MySQL es distinto, cambia los valores ahí o usa las variables de entorno `DB_HOST`, `DB_PUERTO`, `DB_NOMBRE`, `DB_USUARIO`, `DB_CLAVE` y `URL_BASE`.

### Usuarios de prueba

Solo para probar en local:

| Rol | Email | Contraseña |
|---|---|---|
| Administración | admin@surco.test | admin1234 |
| Cliente | lucia@correo.test | cliente1234 |

También puedes crear una cuenta nueva desde "Crear cuenta".

### Prueba del flujo completo

Con el servidor del paso 2a arrancado, desde Git Bash:

```
bash pruebas/flujo-completo.sh
```

Si usas otro puerto o el Apache de XAMPP, cambia la dirección con `BASE`: `BASE=http://localhost/tienda-php/public bash pruebas/flujo-completo.sh`. Si tu `mysql.exe` no está en `C:
mpp`, indica la ruta con `MYSQL=/d/xampp/mysql/bin/mysql.exe`.

El script vuelve a crear la base de datos y recorre la tienda con curl y cookies: búsqueda y filtros, un intento de inyección SQL y de XSS en el buscador, carrito, peticiones sin token CSRF, registro, un pedido que falla por falta de stock (comprueba que se deshace todo), un pedido correcto, un carrito con discos que se borran o se agotan mientras tanto, permisos de cliente y de admin, alta, edición y borrado de discos y cambio de estado de un pedido. También quita una tabla un momento para ver que un error inesperado no enseña nada interno. Al final dice cuántas comprobaciones han fallado.

## Estructura

```
tienda-php/
├── config.php            datos de conexión (valores de XAMPP por defecto)
├── index.php             redirige a public/ si se copia todo a htdocs
├── includes/             código que no se sirve directamente
│   ├── inicio.php        se incluye al principio de cada página: sesión, PDO y CSRF
│   ├── conexion.php      crea el objeto PDO
│   ├── funciones.php     escape, redirecciones, avisos, formatos
│   ├── auth.php          login, logout y comprobación de rol
│   ├── csrf.php          generar y comprobar el token
│   ├── carrito.php       carrito guardado en la sesión
│   ├── discos.php        consultas y validación de discos
│   ├── pedidos.php       creación del pedido con transacción
│   ├── cabecera.php      plantilla común (principio del HTML)
│   ├── pie.php           plantilla común (final del HTML)
│   └── menu-admin.php
├── public/               la única carpeta accesible desde el navegador
│   ├── index.php         catálogo
│   ├── disco.php         ficha de un disco
│   ├── carrito.php
│   ├── finalizar.php     crea el pedido
│   ├── mis-pedidos.php
│   ├── registro.php, login.php, logout.php
│   ├── admin/            index.php (discos), disco.php (alta/edición), borrar.php, pedidos.php
│   ├── css/estilos.css
│   └── img/              favicon y portadas SVG
├── sql/
│   ├── esquema.sql       tablas y restricciones
│   └── datos.sql         géneros, discos, usuarios de prueba y un pedido
├── pruebas/
│   └── flujo-completo.sh
└── docs/captura.png
```

## Decisiones técnicas

- Una página PHP por pantalla y un `inicio.php` común, sin framework ni enrutador. Así veo yo mismo lo que un framework hace por detrás (sesión, conexión, plantillas) y cada archivo se entiende leyéndolo de arriba abajo: primero procesa el POST y redirige, luego consulta y por último pinta el HTML.
- El token CSRF se comprueba en `inicio.php` para cualquier POST. Si lo pusiera en cada página, tarde o temprano se me olvidaría en alguna. Por eso hasta "Salir" es un formulario POST y no un enlace.
- El carrito solo guarda `id => cantidad` en la sesión. El precio y el stock se leen siempre de la base de datos, y al finalizar el pedido el precio se copia en `lineas_pedido.precio_unitario` para que los pedidos antiguos no cambien si luego cambia el precio del disco.
- El stock se descuenta con `UPDATE ... WHERE stock >= ?` dentro de la transacción. Si no se actualiza ninguna fila es que no queda stock: lanzo una excepción, se hace `rollBack` y no queda ni el pedido ni las líneas a medias. Con esta condición tampoco se vende de más aunque dos clientes compren a la vez la última unidad.
- Dejo que la base de datos haga cumplir las reglas (`UNIQUE`, claves foráneas, `CHECK`) y en PHP traduzco sus errores a mensajes: el 1062 es un disco o un email repetido y el 1451 un disco que no se puede borrar porque ya está en algún pedido. El dinero se guarda como `DECIMAL` y el total se suma en céntimos para no arrastrar errores de los `float`. Cualquier otro error acaba en un `set_exception_handler` que lo escribe en el log y enseña una página 500 sin detalles.

## Lo que falta

- No hay paginación: el catálogo saca todos los discos de golpe, que con 14 vale pero con cientos no.
- El carrito está en la sesión, así que si cierras el navegador se pierde.
- No hay límite de intentos en el login.
- Las portadas se eligen de una lista de SVG que ya están en `public/img/portadas/`, no se pueden subir.
- No lo he probado con el Apache de XAMPP arrancado, solo con el servidor de PHP (también sirviéndolo desde una subcarpeta).
