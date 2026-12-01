-- ==========================================================
-- BASE DE DATOS: SISTEMA DE FICHAS DE ALMUERZO SENA
-- ==========================================================
DROP DATABASE IF EXISTS almuerzos_sena;
CREATE DATABASE almuerzos_sena CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE almuerzos_sena;

-- ----------------------------------------------------------
-- 1. TABLA DE USUARIOS (Aprendices y Administradores)
-- ----------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    documento VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(80) NOT NULL,
    apellidos VARCHAR(80) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    telefono VARCHAR(20) NULL,
    ficha_formacion VARCHAR(20) NULL COMMENT 'Ej: 3535013 (Null si es Admin)',
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('aprendiz', 'admin') NOT NULL DEFAULT 'aprendiz',
    codigo_recuperacion VARCHAR(10) NULL COMMENT 'Para pantalla Restablecer Clave',
    expiracion_codigo DATETIME NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 2. TABLA DE JORNADAS DIARIAS (Control de Cupos, Horarios y Menú)
-- ----------------------------------------------------------
CREATE TABLE jornadas_almuerzo (
    id_jornada INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL UNIQUE,
    cupos_totales INT NOT NULL DEFAULT 100,
    cupos_ocupados INT NOT NULL DEFAULT 0,
    valor_almuerzo DECIMAL(10, 2) NOT NULL DEFAULT 2000.00,
    hora_apertura TIME NOT NULL DEFAULT '08:00:00',
    hora_cierre TIME NOT NULL DEFAULT '11:30:00',
    menu_descripcion TEXT NOT NULL COMMENT 'Ej: Sopa de verduras, arroz blanco, pechuga a la plancha, ensalada y jugo',
    menu_imagen VARCHAR(255) NULL COMMENT 'Ruta de la foto del menú del día',
    estado ENUM('abierta', 'cerrada', 'agotada') NOT NULL DEFAULT 'abierta',
    creado_por INT NOT NULL,
    CONSTRAINT fk_jornada_admin FOREIGN KEY (creado_por) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 3. TABLA DE FICHAS RESERVADAS (Tickets y Códigos QR)
-- ----------------------------------------------------------
CREATE TABLE fichas_reserva (
    id_ficha INT AUTO_INCREMENT PRIMARY KEY,
    numero_ficha INT NOT NULL COMMENT 'Consecutivo diario: 1, 2, ... 34 (#034)',
    codigo_qr VARCHAR(100) NOT NULL UNIQUE COMMENT 'Token único para lectura QR en entrega',
    id_usuario INT NOT NULL,
    id_jornada INT NOT NULL,
    estado_ficha ENUM('pendiente_pago', 'pagada', 'entregada', 'expirada', 'cancelada') NOT NULL DEFAULT 'pendiente_pago',
    fecha_reserva DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_expiracion_pago DATETIME NOT NULL COMMENT 'Tiempo límite antes de pasar a Expirada',
    fecha_entrega DATETIME NULL COMMENT 'Momento en que el admin escanea y entrega',
    entregado_por INT NULL COMMENT 'ID del admin que validó la entrega',
    
    -- Un aprendiz solo puede pedir 1 ficha por jornada/día
    UNIQUE KEY uk_usuario_jornada (id_usuario, id_jornada),
    -- El número de ficha (#001, #034) no se repite dentro del mismo día
    UNIQUE KEY uk_numero_jornada (numero_ficha, id_jornada),
    
    CONSTRAINT fk_ficha_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    CONSTRAINT fk_ficha_jornada FOREIGN KEY (id_jornada) REFERENCES jornadas_almuerzo(id_jornada),
    CONSTRAINT fk_ficha_admin_entrega FOREIGN KEY (entregado_por) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 4. TABLA DE PAGOS (En Línea o Efectivo en Caja)
-- ----------------------------------------------------------
CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_ficha INT NOT NULL UNIQUE,
    metodo_pago ENUM('efectivo_caja', 'en_linea') NOT NULL,
    monto DECIMAL(10, 2) NOT NULL DEFAULT 2000.00,
    referencia_transaccion VARCHAR(100) NULL COMMENT 'Comprobante si es pago en línea',
    estado_pago ENUM('pendiente', 'completado', 'rechazado') NOT NULL DEFAULT 'pendiente',
    fecha_pago DATETIME DEFAULT CURRENT_TIMESTAMP,
    recibido_por INT NULL COMMENT 'Admin que recibió efectivo en caja (Null si fue en línea)',
    
    CONSTRAINT fk_pago_ficha FOREIGN KEY (id_ficha) REFERENCES fichas_reserva(id_ficha) ON DELETE CASCADE,
    CONSTRAINT fk_pago_admin FOREIGN KEY (recibido_por) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- ==========================================================
-- DATOS DE PRUEBA INICIALES (SEED DATA)
-- ==========================================================

-- 1. Usuarios de prueba (Contraseña para ambos: 123456)
INSERT INTO usuarios (documento, nombres, apellidos, correo, telefono, ficha_formacion, password_hash, rol) VALUES
('1000000001', 'Administrador', 'Bienestar SENA', 'admin.almuerzos@sena.edu.co', '3001234567', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('1098765432', 'Cristian José', 'Páez Guío', 'cristian.paez@soy.sena.edu.co', '3109876543', '3535013', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'aprendiz');

-- 2. Jornada de hoy (Con 100 cupos como en tu diseño de Figma)
INSERT INTO jornadas_almuerzo (fecha, cupos_totales, cupos_ocupados, valor_almuerzo, hora_apertura, hora_cierre, menu_descripcion, estado, creado_por) VALUES
(CURDATE(), 100, 1, 2000.00, '08:00:00', '11:30:00', 'Sopa de pasta, arroz blanco, carne asada, tajada de maduro, ensalada fresca y jugo de guayaba.', 'abierta', 1);

-- 3. Ficha de prueba (#034 como en tu prototipo)
INSERT INTO fichas_reserva (numero_ficha, codigo_qr, id_usuario, id_jornada, estado_ficha, fecha_expiracion_pago) VALUES
(34, 'SENA-ALM-2026-034-CRISTIAN', 2, 1, 'pendiente_pago', DATE_ADD(NOW(), INTERVAL 30 MINUTE));

-- 4. Registro de pago pendiente en caja para esa ficha
INSERT INTO pagos (id_ficha, metodo_pago, monto, estado_pago) VALUES
(1, 'efectivo_caja', 2000.00, 'pendiente');