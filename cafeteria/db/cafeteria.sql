-- =============================================
-- ITSCO CAFETERÍA - Base de Datos
-- Importar en phpMyAdmin
-- =============================================

CREATE DATABASE IF NOT EXISTS itsco_cafeteria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE itsco_cafeteria;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('alumno','maestro','admin') DEFAULT 'alumno',
    numero_control VARCHAR(20) UNIQUE,
    saldo DECIMAL(10,2) DEFAULT 0.00,
    activo TINYINT(1) DEFAULT 1,
    foto VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de categorías del menú
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    icono VARCHAR(10) DEFAULT '🍽️',
    orden INT DEFAULT 0,
    activo TINYINT(1) DEFAULT 1
);

-- Tabla del menú
CREATE TABLE menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    imagen VARCHAR(255) DEFAULT NULL,
    disponible TINYINT(1) DEFAULT 1,
    stock INT DEFAULT 999,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

-- Tabla de pedidos
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('pendiente','preparando','listo','entregado','cancelado') DEFAULT 'pendiente',
    metodo_pago ENUM('saldo','efectivo','tarjeta','transferencia') DEFAULT 'saldo',
    pago_estado ENUM('pagado','pendiente_pago') DEFAULT 'pagado',
    notas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabla de detalle de pedidos
CREATE TABLE pedido_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    menu_id INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    FOREIGN KEY (menu_id) REFERENCES menu(id)
);

-- Tabla de solicitudes de recarga
CREATE TABLE solicitudes_recarga (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    comprobante VARCHAR(255) DEFAULT NULL,
    estado ENUM('pendiente','aprobada','rechazada') DEFAULT 'pendiente',
    notas_admin TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabla de mensajes/ayuda
CREATE TABLE mensajes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    asunto VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,
    respuesta TEXT DEFAULT NULL,
    estado ENUM('abierto','respondido','cerrado') DEFAULT 'abierto',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabla de movimientos de saldo
CREATE TABLE movimientos_saldo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo ENUM('recarga','compra','devolucion') NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    descripcion VARCHAR(255),
    pedido_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- =============================================
-- DATOS INICIALES
-- =============================================

-- Admin por defecto (password: admin123)
INSERT INTO usuarios (nombre, email, password, rol, numero_control, saldo) VALUES
('Administrador ITSCO', 'admin@itsco.edu.mx', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'ADMIN001', 999.99),
('Juan Pérez García', 'juan.perez@itsco.edu.mx', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'alumno', '20210001', 150.00),
('María López Torres', 'maria.lopez@itsco.edu.mx', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'maestro', 'MAEST001', 200.00);

-- Nota: La contraseña hasheada corresponde a "password" de Laravel
-- Para generar nueva: usa password_hash('tupassword', PASSWORD_DEFAULT) en PHP
-- Las contraseñas de prueba son: password

-- Categorías
INSERT INTO categorias (nombre, icono, orden) VALUES
('Desayunos', '🌅', 1),
('Comidas', '🍽️', 2),
('Bebidas', '☕', 3),
('Snacks', '🍿', 4),
('Postres', '🍰', 5);

-- Menú de ejemplo
INSERT INTO menu (categoria_id, nombre, descripcion, precio, disponible) VALUES
(1, 'Chilaquiles Rojos', 'Con pollo, crema, queso y frijoles', 45.00, 1),
(1, 'Huevos Rancheros', 'Con tortillas, salsa roja y frijoles', 40.00, 1),
(1, 'Molletes', 'Pan bolillo con frijoles y queso gratinado', 35.00, 1),
(2, 'Arroz con Pollo', 'Pollo guisado con arroz y ensalada', 55.00, 1),
(2, 'Enchiladas Verdes', 'Con pollo, crema y queso', 50.00, 1),
(2, 'Sopa del Día', 'Varía según el día, incluye pan', 40.00, 1),
(3, 'Café Americano', 'Café de grano, caliente o frío', 20.00, 1),
(3, 'Agua de Horchata', 'Fresca y natural, 500ml', 15.00, 1),
(3, 'Jugo Natural', 'Naranja, zanahoria o mezcla', 25.00, 1),
(4, 'Torta de Jamón', 'Con frijoles, jitomate y aguacate', 35.00, 1),
(4, 'Quesadillas', 'Con queso oaxaca, 2 piezas', 30.00, 1),
(5, 'Pastel de Chocolate', 'Rebanada grande con crema', 25.00, 1),
(5, 'Fruta con Crema', 'Mezcla de frutas de temporada', 20.00, 1);
