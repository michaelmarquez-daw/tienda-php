#!/bin/bash
# Prueba el flujo completo de la tienda con curl (Git Bash en Windows o cualquier Linux).
# OJO: vuelve a crear la base de datos tienda_vinilos desde sql/.
# Uso: arranca el servidor (php -S 127.0.0.1:8081 -t public) y luego: bash pruebas/flujo-completo.sh
BASE=${BASE:-http://127.0.0.1:8081}
PROY="$(cd "$(dirname "$0")/.." && pwd)"
DIR=$(mktemp -d)
trap 'rm -rf "$DIR"' EXIT
M="${MYSQL:-/c/xampp/mysql/bin/mysql.exe} -h127.0.0.1 -uroot --default-character-set=utf8mb4"
sql() { $M -N tienda_vinilos -e "$1"; }
FALLOS=0
ok() { if [ "$1" = "$2" ]; then echo "  OK   $3"; else echo "  FAIL $3 (esperado '$2', obtenido '$1')"; FALLOS=$((FALLOS+1)); fi; }
contiene() { if grep -q -- "$2" <<<"$1"; then echo "  OK   $3"; else echo "  FAIL $3 (no aparece '$2')"; FALLOS=$((FALLOS+1)); fi; }
no_contiene() { if grep -q -- "$2" <<<"$1"; then echo "  FAIL $3 (aparece '$2')"; FALLOS=$((FALLOS+1)); else echo "  OK   $3"; fi; }

JAR_A="$DIR/cookies_cliente.txt"; JAR_B="$DIR/cookies_lucia.txt"; JAR_C="$DIR/cookies_admin.txt"; JAR_D="$DIR/cookies_anonimo.txt"
token() { curl -s -b "$1" -c "$1" "$BASE$2" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//; s/"//'; }
post() { local jar=$1 ruta=$2; shift 2; curl -s -o /dev/null -w "%{http_code} %{redirect_url}" -b "$jar" -c "$jar" "$BASE$ruta" "$@"; }
pagina() { curl -s -b "$1" -c "$1" "$BASE$2"; }

echo "== 0. Base de datos limpia"
$M < "$PROY/sql/esquema.sql" && $M < "$PROY/sql/datos.sql"
ok "$(sql 'SELECT COUNT(*) FROM discos')" 14 "14 discos cargados"

echo "== 1. Catálogo, búsqueda y filtro"
H=$(pagina "$JAR_A" /); contiene "$H" "14 discos" "catálogo completo"
H=$(pagina "$JAR_A" "/?q=faros"); contiene "$H" "1 disco " "búsqueda 'faros' -> 1 disco"; contiene "$H" "Luz de posición" "encuentra Luz de posición"
H=$(pagina "$JAR_A" "/?genero=3"); contiene "$H" "2 discos" "filtro Jazz -> 2 discos"
H=$(pagina "$JAR_A" "/?q=a&genero=5"); contiene "$H" "2 discos" "búsqueda + género combinados"
H=$(curl -s -w "\n%{http_code}" "$BASE/?q=%27%20OR%201%3D1%20--%20"); contiene "$H" "0 discos" "inyección ' OR 1=1 -- devuelve 0 resultados"; ok "$(tail -1 <<<"$H")" 200 "sin error del servidor"
H=$(curl -s "$BASE/?q=%25"); contiene "$H" "0 discos" "el comodín % se busca como texto"
H=$(curl -s "$BASE/?genero=1%20OR%201%3D1"); contiene "$H" "14 discos" "genero no numérico se ignora"
H=$(curl -s "$BASE/?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E"); contiene "$H" "&lt;script&gt;alert(1)&lt;/script&gt;" "XSS escapado con htmlspecialchars"; no_contiene "$H" "<script>alert" "no se imprime la etiqueta"
ok "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/disco.php?id=999")" 404 "ficha inexistente -> 404"

echo "== 2. Carrito en sesión"
T=$(token "$JAR_A" "/disco.php?id=3")
ok "$(post "$JAR_A" /carrito.php -d "csrf=$T&accion=anadir&disco_id=3&cantidad=2")" "302 $BASE/carrito.php" "añadir 2 x Sesiones del martes (PRG 302)"
H=$(pagina "$JAR_A" /carrito.php); contiene "$H" "54,00 €" "total 54,00 €"; contiene "$H" "Carrito (2)" "contador de cabecera"
ok "$(post "$JAR_A" /carrito.php -d "accion=anadir&disco_id=5&cantidad=1" | cut -d' ' -f1)" 400 "POST sin token CSRF -> 400"
ok "$(post "$JAR_A" /carrito.php -d "csrf=falso&accion=anadir&disco_id=5&cantidad=1" | cut -d' ' -f1)" 400 "POST con token falso -> 400"
post "$JAR_A" /carrito.php -d "csrf=$T&accion=cambiar&disco_id=3&cantidad=9" >/dev/null
H=$(pagina "$JAR_A" /carrito.php); contiene "$H" "Solo nos quedan 3 unidades" "cantidad limitada al stock"; contiene "$H" "81,00 €" "3 x 27,00 = 81,00 €"
post "$JAR_A" /carrito.php -d "csrf=$T&accion=anadir&disco_id=9&cantidad=1" >/dev/null
post "$JAR_A" /carrito.php -d "csrf=$T&accion=anadir&disco_id=13&cantidad=1" >/dev/null
H=$(pagina "$JAR_A" /carrito.php); contiene "$H" "Carrito (4)" "disco agotado no se añade"
ok "$(post "$JAR_A" /finalizar.php -d "csrf=$T" | cut -d' ' -f2)" "$BASE/login.php" "finalizar sin sesión -> login"

echo "== 3. Registro"
ANTES=$(grep PHPSESSID "$JAR_A" | awk '{print $7}')
T=$(token "$JAR_A" /registro.php)
H=$(curl -s -b "$JAR_A" -c "$JAR_A" "$BASE/registro.php" -d "csrf=$T&nombre=Pablo&email=no-es-email&clave=123&clave2=123"); contiene "$H" "Escribe un email válido" "valida email"; contiene "$H" "al menos 8" "valida longitud de contraseña"
ok "$(post "$JAR_A" /registro.php -d "csrf=$T&nombre=Pablo Garrido&email=pablo@correo.test&clave=discos2024&clave2=discos2024")" "302 $BASE/carrito.php" "registro correcto -> vuelve al carrito"
DESPUES=$(grep PHPSESSID "$JAR_A" | awk '{print $7}')
[ "$ANTES" != "$DESPUES" ] && echo "  OK   session_regenerate_id cambió el id de sesión" || { echo "  FAIL id de sesión igual"; FALLOS=$((FALLOS+1)); }
H=$(sql "SELECT password_hash FROM usuarios WHERE email='pablo@correo.test'"); contiene "$H" '^\$2y\$' "contraseña guardada con password_hash (bcrypt)"
H=$(pagina "$JAR_A" /carrito.php); contiene "$H" "Carrito (4)" "el carrito sobrevive al login"

echo "== 4. Pedido con rollback por falta de stock"
sql "UPDATE discos SET stock = 0 WHERE id = 9"   # otro cliente se lleva la última unidad
PEDIDOS=$(sql 'SELECT COUNT(*) FROM pedidos'); LINEAS=$(sql 'SELECT COUNT(*) FROM lineas_pedido')
T=$(token "$JAR_A" /carrito.php)
ok "$(post "$JAR_A" /finalizar.php -d "csrf=$T" | cut -d' ' -f2)" "$BASE/carrito.php" "pedido rechazado vuelve al carrito"
H=$(pagina "$JAR_A" /carrito.php); contiene "$H" "No queda stock suficiente de «Cuerdas al viento»" "mensaje de falta de stock"
ok "$(sql 'SELECT stock FROM discos WHERE id = 3')" 3 "rollback: el stock del primer disco no se ha descontado"
ok "$(sql 'SELECT COUNT(*) FROM pedidos')" "$PEDIDOS" "rollback: no queda pedido a medias"
ok "$(sql 'SELECT COUNT(*) FROM lineas_pedido')" "$LINEAS" "rollback: no quedan líneas sueltas"

echo "== 5. Pedido correcto"
post "$JAR_A" /carrito.php -d "csrf=$T&accion=quitar&disco_id=9" >/dev/null
post "$JAR_A" /carrito.php -d "csrf=$T&accion=cambiar&disco_id=3&cantidad=2" >/dev/null
ok "$(post "$JAR_A" /finalizar.php -d "csrf=$T" | cut -d' ' -f2)" "$BASE/mis-pedidos.php" "pedido aceptado -> mis pedidos"
ok "$(sql 'SELECT stock FROM discos WHERE id = 3')" 1 "stock descontado 3 -> 1"
ok "$(sql "SELECT total FROM pedidos p JOIN usuarios u ON u.id=p.usuario_id WHERE u.email='pablo@correo.test'")" "54.00" "total guardado 54.00"
PID=$(sql "SELECT MAX(id) FROM pedidos"); echo "  (pedido nº $PID: el intento fallido también gastó un id del AUTO_INCREMENT)"
H=$(pagina "$JAR_A" /mis-pedidos.php); contiene "$H" "Pedido nº $PID" "aparece en mis pedidos"; contiene "$H" "2 × Sesiones del martes" "con su línea"; no_contiene "$H" "Luz de posición" "no ve pedidos de otros"
H=$(pagina "$JAR_A" /carrito.php); contiene "$H" "Carrito (0)" "carrito vaciado"

echo "== 6. Login, roles y logout"
T=$(token "$JAR_B" /login.php)
H=$(curl -s -b "$JAR_B" -c "$JAR_B" "$BASE/login.php" -d "csrf=$T&email=lucia@correo.test&clave=mala"); contiene "$H" "Email o contraseña incorrectos" "contraseña mala rechazada"
ok "$(post "$JAR_B" /login.php -d "csrf=$T&email=lucia@correo.test&clave=cliente1234" | cut -d' ' -f1)" 302 "login de cliente demo"
ok "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR_B" "$BASE/admin/")" 403 "cliente en /admin/ -> 403"
ok "$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE/admin/pedidos.php")" "302 $BASE/login.php" "anónimo en admin -> login"
curl -s -o /dev/null -b "$JAR_B" -c "$JAR_B" "$BASE/logout.php"
H=$(pagina "$JAR_B" /mis-pedidos.php); contiene "$H" "Pedido nº 1" "GET a logout.php no cierra la sesión"
T=$(token "$JAR_B" /)
post "$JAR_B" /logout.php -d "csrf=$T" >/dev/null
ok "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR_B" "$BASE/mis-pedidos.php")" 302 "tras logout por POST, mis pedidos pide login"

echo "== 7. Administración: CRUD de discos"
T=$(token "$JAR_C" /login.php)
ok "$(post "$JAR_C" /login.php -d "csrf=$T&email=admin@surco.test&clave=admin1234")" "302 $BASE/admin/" "login admin -> panel"
H=$(pagina "$JAR_C" /admin/); contiene "$H" "Discos (14)" "listado de discos"
T=$(token "$JAR_C" /admin/disco.php)
H=$(curl -s -b "$JAR_C" -c "$JAR_C" "$BASE/admin/disco.php" --data-urlencode "csrf=$T" --data-urlencode "titulo=" --data-urlencode "artista=Prueba" -d "genero_id=99&anio=1800&precio=-5&stock=abc&portada=../../config.php&descripcion=")
for m in "Escribe un título" "Elige un género" "El año tiene que estar" "El precio tiene que" "El stock es un número" "Elige una portada"; do contiene "$H" "$m" "validación: $m"; done
for p in 0.001 1e2 0 1000 12.345; do
    H=$(curl -s -b "$JAR_C" -c "$JAR_C" "$BASE/admin/disco.php" --data-urlencode "csrf=$T" --data-urlencode "titulo=Precio raro" --data-urlencode "artista=Prueba" -d "genero_id=1&anio=2020&precio=$p&stock=1&portada=sin-portada.svg&descripcion=")
    contiene "$H" "El precio tiene que" "precio $p rechazado"; no_contiene "$H" "Fatal error" "precio $p sin error de PHP"
done
ok "$(sql 'SELECT COUNT(*) FROM discos')" 14 "no se inserta nada con errores"
NUEVO=(--data-urlencode "csrf=$T" --data-urlencode "titulo=Canciones de azotea" --data-urlencode "artista=Las Persianas" -d "genero_id=2&anio=2024&precio=22,50&stock=4&portada=sin-portada.svg" --data-urlencode "descripcion=Debut autoeditado.")
ok "$(post "$JAR_C" /admin/disco.php "${NUEVO[@]}")" "302 $BASE/admin/" "alta de disco correcta"
ID=$(sql "SELECT id FROM discos WHERE titulo='Canciones de azotea'")
ok "$(sql "SELECT CONCAT(precio,'|',stock,'|',genero_id) FROM discos WHERE id=$ID")" "22.50|4|2" "guardado con precio 22.50 (coma aceptada)"
H=$(curl -s -b "$JAR_C" -c "$JAR_C" "$BASE/admin/disco.php" "${NUEVO[@]}"); contiene "$H" "Ya existe un disco con ese título" "UNIQUE artista+título detectado"
ok "$(post "$JAR_C" "/admin/disco.php?id=$ID" --data-urlencode "csrf=$T" --data-urlencode "titulo=Canciones de azotea" --data-urlencode "artista=Las Persianas" -d "genero_id=2&anio=2024&precio=19.90&stock=7&portada=nave-7.svg&descripcion=")" "302 $BASE/admin/" "edición correcta"
ok "$(sql "SELECT CONCAT(precio,'|',stock,'|',portada) FROM discos WHERE id=$ID")" "19.90|7|nave-7.svg" "cambios guardados"
H=$(curl -s "$BASE/?q=azotea"); contiene "$H" "Canciones de azotea" "el disco nuevo sale en el catálogo público"
echo "   -- carrito de un visitante con discos que se borran o se agotan"
STOCK1=$(sql 'SELECT stock FROM discos WHERE id = 1')
TD=$(token "$JAR_D" "/disco.php?id=$ID")
post "$JAR_D" /carrito.php -d "csrf=$TD&accion=anadir&disco_id=$ID&cantidad=1" >/dev/null
post "$JAR_D" /carrito.php -d "csrf=$TD&accion=anadir&disco_id=1&cantidad=2" >/dev/null
sql "INSERT INTO discos (id, titulo, artista, genero_id, anio, precio, stock) VALUES (500, 'Temporal', 'Prueba', 1, 2020, 10, 5)"
post "$JAR_D" /carrito.php -d "csrf=$TD&accion=anadir&disco_id=500&cantidad=1" >/dev/null
H=$(pagina "$JAR_D" /); contiene "$H" "Carrito (4)" "visitante con 4 unidades"
sql "DELETE FROM discos WHERE id = 500"
ok "$(post "$JAR_D" /carrito.php -d "csrf=$TD&accion=quitar&disco_id=500")" "302 $BASE/carrito.php" "quitar un disco que ya no existe"
H=$(pagina "$JAR_D" /); contiene "$H" "Carrito (3)" "se ha quitado de la sesión"
post "$JAR_C" /admin/borrar.php -d "csrf=$T&id=3" >/dev/null
H=$(pagina "$JAR_C" /admin/); contiene "$H" "aparece en pedidos y no se puede borrar" "no deja borrar un disco vendido (FK)"
ok "$(post "$JAR_C" /admin/borrar.php -d "csrf=$T&id=$ID")" "302 $BASE/admin/" "borrado del disco nuevo"
ok "$(sql "SELECT COUNT(*) FROM discos WHERE id=$ID")" 0 "ya no existe"
H=$(pagina "$JAR_D" /carrito.php); contiene "$H" "ya no está a la venta" "aviso de disco borrado en el carrito"; contiene "$H" "Carrito (2)" "el carrito se limpia solo"
sql "UPDATE discos SET stock = 1 WHERE id = 1"
H=$(pagina "$JAR_D" /carrito.php); contiene "$H" "Solo quedan 1" "avisa de que la línea pasa del stock"; contiene "$H" 'max="2"' "el campo deja enviar la cantidad guardada"
sql "UPDATE discos SET stock = 0 WHERE id = 1"
post "$JAR_D" /carrito.php -d "csrf=$TD&accion=cambiar&disco_id=1&cantidad=2" >/dev/null
H=$(pagina "$JAR_D" /carrito.php); contiene "$H" "se ha agotado y lo hemos quitado" "disco agotado: se quita y se avisa"; contiene "$H" "Carrito (0)" "carrito vacío"
sql "UPDATE discos SET stock = $STOCK1 WHERE id = 1"
ok "$(post "$JAR_C" /admin/borrar.php -d "id=1" | cut -d' ' -f1)" 400 "borrar sin token CSRF -> 400"
ok "$(sql 'SELECT COUNT(*) FROM discos WHERE id=1')" 1 "el disco sigue ahí"

echo "== 8. Administración: pedidos"
H=$(pagina "$JAR_C" /admin/pedidos.php); contiene "$H" "Pedidos (2)" "listado de pedidos"; contiene "$H" "pablo@correo.test" "muestra el cliente"
ok "$(post "$JAR_C" /admin/pedidos.php -d "csrf=$T&pedido_id=$PID")" "302 $BASE/admin/pedidos.php" "marcar enviado (PRG)"
ok "$(sql "SELECT estado FROM pedidos WHERE id=$PID")" enviado "estado actualizado"

echo "== 9. Errores inesperados"
sql "RENAME TABLE generos TO generos_tmp"
H=$(curl -s -w "
%{http_code}" "$BASE/")
sql "RENAME TABLE generos_tmp TO generos"
ok "$(tail -1 <<<"$H")" 500 "tabla que falta -> 500"; contiene "$H" "error inesperado" "mensaje genérico"; no_contiene "$H" "PDOException" "sin detalles de la excepción"; no_contiene "$H" "tienda-php" "sin rutas del servidor"

echo
echo "Fallos: $FALLOS"
[ "$FALLOS" -eq 0 ]
