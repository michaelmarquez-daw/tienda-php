-- Datos de prueba. Los grupos y discos son inventados.
-- Usuarios (solo para probar en local):
--   admin@surco.test   / admin1234    (rol admin)
--   lucia@correo.test  / cliente1234  (rol cliente)

USE tienda_vinilos;
SET NAMES utf8mb4;

INSERT INTO usuarios (id, nombre, email, password_hash, rol) VALUES
(1, 'Administración', 'admin@surco.test', '$2y$10$JMdrvNGndHf9ok2v34/d6OwnzXslKq7sXpgaX0B8i5eXPt1dYaqL.', 'admin'),
(2, 'Lucía Ortega', 'lucia@correo.test', '$2y$10$NIPCj5DSWGlyAa4uzSKSB.O3MdLpr/MSLEQXUyYBUcykUtkFdt16C', 'cliente');

INSERT INTO generos (id, nombre) VALUES
(1, 'Rock'),
(2, 'Pop'),
(3, 'Jazz'),
(4, 'Electrónica'),
(5, 'Flamenco'),
(6, 'Soul');

INSERT INTO discos (id, titulo, artista, genero_id, anio, precio, stock, descripcion, portada) VALUES
(1, 'Puerto de invierno', 'Marea Baja', 1, 2019, 24.90, 6,
 'Segundo disco del cuarteto gallego. Guitarras sucias, letras de muelle y un final de doce minutos que en directo se alarga todavía más.',
 'puerto-de-invierno.svg'),
(2, 'Luz de posición', 'Los Faros', 2, 2021, 21.50, 9,
 'Pop de sintetizador barato y coros pegadizos. Edición en vinilo blanco con encarte de letras.',
 'luz-de-posicion.svg'),
(3, 'Sesiones del martes', 'Trío Almendra', 3, 2016, 27.00, 3,
 'Grabado en directo en un club de Malasaña durante tres martes seguidos. Contrabajo, piano y batería sin trampas.',
 'sesiones-del-martes.svg'),
(4, 'Frecuencia fantasma', 'Niebla Norte', 4, 2022, 23.90, 5,
 'Electrónica lenta para escuchar con cascos. Incluye código de descarga.',
 'frecuencia-fantasma.svg'),
(5, 'Tierra de nadie', 'Carmen Robles', 5, 2018, 29.90, 2,
 'Cante y guitarra con algún arreglo de cuerda. Un disco serio que pide escucha atenta.',
 'tierra-de-nadie.svg'),
(6, 'Ruta 340', 'Los Capitanes del Sur', 1, 2014, 19.90, 8,
 'Rock de carretera para viajes largos por la costa. Reedición con dos temas extra.',
 'ruta-340.svg'),
(7, 'Baile en la plaza', 'Orquesta Pimentón', 6, 2020, 25.50, 4,
 'Diez músicos, sección de vientos y ganas de fiesta. Soul con acento de verbena.',
 'baile-en-la-plaza.svg'),
(8, 'Horas pequeñas', 'Lago Azul', 2, 2017, 20.00, 7,
 'Canciones tranquilas grabadas en casa con pocos medios y mucho cuidado.',
 'horas-pequenas.svg'),
(9, 'Cuerdas al viento', 'Delta Moreno', 3, 2012, 26.50, 1,
 'Jazz modal con guitarra española. Última unidad de la primera tirada.',
 'cuerdas-al-viento.svg'),
(10, 'Nave 7', 'Pulso Industrial', 4, 2023, 22.90, 10,
 'Techno de polígono, cuatro temas largos pensados para pinchar.',
 'nave-7.svg'),
(11, 'Domingo por la tarde', 'Ana Ferrer y los Lunes', 2, 2019, 21.00, 5,
 'Pop luminoso con algo de nostalgia. El single sonó bastante en las radios locales.',
 'domingo-por-la-tarde.svg'),
(12, 'Bulerías del puerto', 'Hermanos Quiroga', 5, 2015, 28.00, 3,
 'Dos hermanos, dos guitarras y mucho compás. Grabado en una sola tarde.',
 'bulerias-del-puerto.svg'),
(13, 'Verano del 89', 'La Banda del Retiro', 1, 2011, 18.50, 0,
 'Rock urbano de los de siempre. Agotado de momento, volverá con la próxima reedición.',
 'verano-del-89.svg'),
(14, 'Soul de barrio', 'Sara Ilundain', 6, 2021, 24.00, 6,
 'Voz enorme, banda pequeña. Soul clásico cantado en castellano.',
 'soul-de-barrio.svg');

-- Un pedido de ejemplo para que "Mis pedidos" y el panel no salgan vacíos
INSERT INTO pedidos (id, usuario_id, fecha, total, estado) VALUES
(1, 2, '2024-10-14 18:32:00', 46.40, 'enviado');

INSERT INTO lineas_pedido (pedido_id, disco_id, cantidad, precio_unitario) VALUES
(1, 2, 1, 21.50),
(1, 1, 1, 24.90);
