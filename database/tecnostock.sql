-- =====================================================================
-- TecnoStock - Sistema de Inventario
-- Script de creación de base de datos
-- Motor: MySQL 8.0+ / MariaDB 10.6+ (requiere soporte de CHECK constraints)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS tecnostock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tecnostock;

-- Limpieza previa: permite ejecutar este script más de una vez y dejar la
-- base en su estado inicial. Se borran las tablas (y con ellas sus triggers)
-- en vez de usar DROP DATABASE, porque phpMyAdmin suele tener esa sentencia
-- desactivada. El orden respeta las claves foráneas.
DROP TABLE IF EXISTS movimiento;
DROP TABLE IF EXISTS producto;
DROP TABLE IF EXISTS categoria;
DROP TABLE IF EXISTS usuario;

-- =====================================================================
-- TABLA: usuario
-- Encargado de inventario que inicia sesión y registra movimientos.
-- =====================================================================
CREATE TABLE usuario (
    id_usuario  INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    correo      VARCHAR(150) NOT NULL,
    clave       VARCHAR(255) NOT NULL,      -- se guarda con password_hash() de PHP, nunca en texto plano
    estado      ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    CONSTRAINT uq_usuario_correo UNIQUE (correo)
) ENGINE = InnoDB;

-- =====================================================================
-- TABLA: categoria
-- Agrupa los productos del catálogo.
-- =====================================================================
CREATE TABLE categoria (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(100) NOT NULL,
    descripcion  VARCHAR(255) NULL,
    estado       ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    CONSTRAINT uq_categoria_nombre UNIQUE (nombre)
) ENGINE = InnoDB;

-- =====================================================================
-- TABLA: producto
-- Catálogo de accesorios tecnológicos de TecnoStock.
-- =====================================================================
CREATE TABLE producto (
    id_producto   INT AUTO_INCREMENT PRIMARY KEY,
    codigo        VARCHAR(50)  NOT NULL,
    nombre        VARCHAR(150) NOT NULL,
    descripcion   TEXT NULL,
    precio        DECIMAL(10,2) NOT NULL,
    stock_actual  INT NOT NULL DEFAULT 0,
    stock_minimo  INT NOT NULL DEFAULT 0,
    estado        ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    id_categoria  INT NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_producto_codigo UNIQUE (codigo),

    CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria)
        REFERENCES categoria (id_categoria)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- Reglas de negocio 2: nada de esto puede ser negativo
    CONSTRAINT chk_producto_precio        CHECK (precio >= 0),
    CONSTRAINT chk_producto_stock_actual  CHECK (stock_actual >= 0),
    CONSTRAINT chk_producto_stock_minimo  CHECK (stock_minimo >= 0)
) ENGINE = InnoDB;

CREATE INDEX idx_producto_nombre ON producto (nombre);

-- =====================================================================
-- TABLA: movimiento
-- Registra cada entrada o salida de existencias de un producto.
-- =====================================================================
CREATE TABLE movimiento (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    fecha_hora    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo          ENUM('entrada', 'salida') NOT NULL,
    cantidad      INT NOT NULL,
    observacion   VARCHAR(255) NULL,
    id_producto   INT NOT NULL,
    id_usuario    INT NOT NULL,

    CONSTRAINT fk_movimiento_producto FOREIGN KEY (id_producto)
        REFERENCES producto (id_producto)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,   -- un producto con movimientos NO se puede eliminar físicamente (regla 5)

    CONSTRAINT fk_movimiento_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- Regla de negocio 2: la cantidad de un movimiento no puede ser negativa ni cero
    CONSTRAINT chk_movimiento_cantidad CHECK (cantidad > 0)
) ENGINE = InnoDB;

CREATE INDEX idx_movimiento_producto ON movimiento (id_producto);
CREATE INDEX idx_movimiento_fecha ON movimiento (fecha_hora);

-- =====================================================================
-- TRIGGER 1: valida ANTES de insertar el movimiento
-- Regla de negocio 4: una salida no puede dejar el stock bajo cero.
-- =====================================================================
DELIMITER $$

CREATE TRIGGER tecnostock.trg_movimiento_validar_stock
BEFORE INSERT ON movimiento
FOR EACH ROW
BEGIN
    DECLARE stock_disponible INT;

    IF NEW.tipo = 'salida' THEN
        SELECT stock_actual INTO stock_disponible
        FROM producto
        WHERE id_producto = NEW.id_producto;

        IF stock_disponible < NEW.cantidad THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stock insuficiente: la salida dejaría el stock por debajo de cero.';
        END IF;
    END IF;
END$$

-- =====================================================================
-- TRIGGER 2: actualiza el stock DESPUÉS de insertar el movimiento
-- Regla de negocio 6: el stock se actualiza automáticamente
-- tras cada entrada o salida válida.
-- =====================================================================
CREATE TRIGGER tecnostock.trg_movimiento_actualizar_stock
AFTER INSERT ON movimiento
FOR EACH ROW
BEGIN
    IF NEW.tipo = 'entrada' THEN
        UPDATE producto
        SET stock_actual = stock_actual + NEW.cantidad
        WHERE id_producto = NEW.id_producto;
    ELSEIF NEW.tipo = 'salida' THEN
        UPDATE producto
        SET stock_actual = stock_actual - NEW.cantidad
        WHERE id_producto = NEW.id_producto;
    END IF;
END$$

DELIMITER ;

-- =====================================================================
-- DATOS DE PRUEBA
-- Usuario de prueba: correo admin@tecnostock.cl / clave: admin123
-- (hash bcrypt real generado con password_hash() de PHP)
-- =====================================================================
INSERT INTO usuario (nombre, correo, clave, estado) VALUES
('Administrador TecnoStock', 'admin@tecnostock.cl', '$2y$12$3mEb4/MlHsv.w4uhY.sXrOc2mcfEtWfzcy99oZpdGaqv2oy91/6va', 'activo');

INSERT INTO categoria (nombre, descripcion, estado) VALUES
('Audio', 'Audífonos, parlantes y accesorios de sonido', 'activo'),
('Cómputo', 'Mouse, teclados y periféricos', 'activo'),
('Cables y cargadores', 'Cables USB, cargadores y adaptadores', 'activo');

INSERT INTO producto (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
('AUD-001', 'Audífonos Bluetooth X200', 'Audífonos inalámbricos con cancelación de ruido', 19990, 15, 5, 'activo', 1),
('CMP-001', 'Mouse inalámbrico M90', 'Mouse óptico inalámbrico 2.4GHz', 8990, 3, 5, 'activo', 2),
('CAB-001', 'Cable USB-C 1m', 'Cable de carga y datos USB-C', 3990, 40, 10, 'activo', 3);

-- Movimientos de prueba (disparan los triggers automáticamente)
INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario) VALUES
('entrada', 20, 'Carga inicial de inventario', 1, 1),
('salida', 5, 'Venta mostrador', 1, 1),
('entrada', 10, 'Reposición de stock', 2, 1),
('salida', 12, 'Venta mostrador', 2, 1);

-- Verificación: el stock_actual de producto debe reflejar el efecto de los movimientos
SELECT id_producto, codigo, nombre, stock_actual, stock_minimo,
       (stock_actual < stock_minimo) AS alerta_stock_bajo
FROM producto;
