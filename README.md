# Surco Discos: tienda de vinilos en PHP

Tienda online pequeña de discos de vinilo hecha con PHP sin frameworks y MySQL/MariaDB. Tiene catálogo con búsqueda y filtro por género, carrito, registro de clientes, pedidos con control de stock y un panel de administración para gestionar los discos y los pedidos.

Los grupos y los discos son inventados, así que todos llevan la misma portada genérica: un vinilo dibujado en SVG con el título de cada disco escrito debajo.

![Catálogo de la tienda](docs/captura.png)

Más capturas:

- [Carrito con el aviso de stock](docs/carrito.png)
- [Resumen del pedido antes de confirmarlo](docs/resumen.png)
- [Alta de un disco con errores de validación](docs/admin-errores.png)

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

Si tu MySQL no es `root` sin contraseña, cambia los datos en `config.php`.

### 2. Arrancar la tienda

Desde la carpeta del proyecto:

```
C:\xampp\php\php.exe -S 127.0.0.1:8081 -t public
```

Y abre http://127.0.0.1:8081 en el navegador. La opción `-t public` hace que solo se pueda acceder a la carpeta `public/`.

Con el Apache de XAMPP debería funcionar copiando la carpeta a `htdocs` y poniendo `url_base` a `'/tienda-php/public'` en `config.php`, pero no lo he probado.

### Usuarios de prueba

Solo para probar en local:

| Rol | Email | Contraseña |
|---|---|---|
| Administración | admin@surco.test | admin1234 |
| Cliente | lucia@correo.test | cliente1234 |

También puedes crear una cuenta nueva desde "Crear cuenta".

### Qué probar

- Buscar por título o artista y filtrar por género.
- Añadir discos al carrito, cambiar cantidades y crear una cuenta para finalizar el pedido. Antes de crearlo sale un resumen con las líneas y el total, y el pedido solo se guarda al pulsar "Confirmar pedido".
- Abrir el carrito en el móvil (o con la ventana estrecha): cada disco se apila en un bloque y no hace falta moverse de lado.
- Dejar un disco en el carrito, ponerle el stock a 0 desde el panel (en otra ventana privada) y finalizar: sale un aviso y no se guarda nada del pedido.
- Entrar como admin para dar de alta, editar o borrar discos y marcar pedidos como enviados.
- Entrar como cliente en `/admin/`: tiene que dar un error 403.

## Estructura

`public/` es lo único que se sirve: una página PHP por pantalla y `admin/` para el panel. `includes/` tiene la conexión, la sesión, el CSRF, el carrito, los pedidos y las plantillas comunes. `sql/` crea la base de datos y mete los datos de prueba.

## Decisiones técnicas

- Una página PHP por pantalla y un `inicio.php` común, sin framework ni enrutador. Así veo yo mismo lo que un framework hace por detrás (sesión, conexión, plantillas) y cada archivo se entiende leyéndolo de arriba abajo: primero procesa el POST y redirige, luego consulta y por último pinta el HTML.
- El token CSRF se comprueba en `inicio.php` para cualquier POST. Si lo pusiera en cada página, tarde o temprano se me olvidaría en alguna. Por eso hasta "Salir" es un formulario POST y no un enlace.
- El carrito solo guarda `id => cantidad` en la sesión. El precio y el stock se leen siempre de la base de datos, y al finalizar el pedido el precio se copia en `lineas_pedido.precio_unitario` para que los pedidos antiguos no cambien si luego cambia el precio del disco.
- El stock se descuenta con `UPDATE ... WHERE stock >= ?` dentro de la transacción. Si no se actualiza ninguna fila es que no queda stock: lanzo una excepción, se hace `rollBack` y no queda ni el pedido ni las líneas a medias. Con esta condición tampoco se vende de más aunque dos clientes compren a la vez la última unidad.
- Las reglas (`UNIQUE`, claves foráneas, `CHECK`) las pone la base de datos y en PHP solo traduzco el error a un mensaje: el 1062 es un disco repetido y el 1451 un disco que ya está en algún pedido.
- Los precios son `DECIMAL` y el total del pedido lo sumo en céntimos para no arrastrar errores de los `float`.
- Finalizar el pedido tiene dos pasos: `finalizar.php` por GET solo enseña el resumen, y el pedido se crea con un POST que lleva `confirmar=1` y el token CSRF. Para el doble clic, un JavaScript pequeño desactiva el botón al enviar y, en el servidor, si al confirmar el carrito ya está vacío (el primer envío ya creó el pedido) se va a "Mis pedidos" sin crear otro.
- El JavaScript de `public/js/formularios.js` es solo ayuda (la pregunta antes de borrar un disco y lo del doble clic). Todo funciona sin él.

## Lo que falta

- No hay paginación: el catálogo saca todos los discos de golpe, que con 14 vale pero con cientos no.
- El carrito está en la sesión, así que si cierras el navegador se pierde.
- No hay límite de intentos en el login.
- No se pueden subir portadas: de momento solo está la genérica de `public/img/portadas/`, que se dibuja con el título de cada disco.
- No hay pago ni envío: el pedido se guarda en la base de datos y ya está.
