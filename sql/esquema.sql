-- Tienda de vinilos: estructura de la base de datos
-- Ojo: borra la base de datos si ya existe, pensado para el entorno local.

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS tienda_vinilos;
CREATE DATABASE tienda_vinilos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tienda_vinilos;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('cliente', 'admin') NOT NULL DEFAULT 'cliente',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_email UNIQUE (email)
) ENGINE=InnoDB;

CREATE TABLE generos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL,
    CONSTRAINT uq_generos_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE discos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    artista VARCHAR(120) NOT NULL,
    genero_id INT UNSIGNED NOT NULL,
    anio SMALLINT UNSIGNED NOT NULL,
    precio DECIMAL(6, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    descripcion TEXT,
    portada VARCHAR(80) NOT NULL DEFAULT 'sin-portada.svg',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_discos_genero FOREIGN KEY (genero_id) REFERENCES generos (id),
    CONSTRAINT uq_discos_artista_titulo UNIQUE (artista, titulo),
    CONSTRAINT ck_discos_anio CHECK (anio BETWEEN 1950 AND 2100),
    CONSTRAINT ck_discos_precio CHECK (precio > 0),
    CONSTRAINT ck_discos_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

CREATE TABLE pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(8, 2) NOT NULL DEFAULT 0,
    estado ENUM('pendiente', 'enviado') NOT NULL DEFAULT 'pendiente',
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
    CONSTRAINT ck_pedidos_total CHECK (total >= 0)
) ENGINE=InnoDB;

-- El precio se copia en la línea porque el del disco puede cambiar después del pedido
CREATE TABLE lineas_pedido (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT UNSIGNED NOT NULL,
    disco_id INT UNSIGNED NOT NULL,
    cantidad SMALLINT UNSIGNED NOT NULL,
    precio_unitario DECIMAL(6, 2) NOT NULL,
    CONSTRAINT fk_lineas_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE,
    CONSTRAINT fk_lineas_disco FOREIGN KEY (disco_id) REFERENCES discos (id),
    CONSTRAINT uq_lineas_pedido_disco UNIQUE (pedido_id, disco_id),
    CONSTRAINT ck_lineas_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB;
