CREATE DATABASE IF NOT EXISTS electroperuinka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE electroperuinka;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rol_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(140) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    telefono VARCHAR(30),
    dni VARCHAR(12),
    password VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuarios_email (email),
    CONSTRAINT fk_usuarios_roles FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    cargo VARCHAR(100) NOT NULL,
    CONSTRAINT fk_admin_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    CONSTRAINT fk_cliente_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    descripcion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nombre VARCHAR(180) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    modelo VARCHAR(120) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    garantia VARCHAR(80) NOT NULL,
    descripcion TEXT NOT NULL,
    estado ENUM('Disponible','Agotado','Oferta') NOT NULL DEFAULT 'Disponible',
    imagen_principal VARCHAR(255),
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_productos_busqueda (nombre, marca, modelo),
    INDEX idx_productos_precio (precio),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB;

CREATE TABLE imagenes_productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    ruta VARCHAR(255) NOT NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_imagenes_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carrito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    session_id VARCHAR(128),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_carrito_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_carrito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    carrito_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    CONSTRAINT fk_detalle_carrito FOREIGN KEY (carrito_id) REFERENCES carrito(id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_carrito_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(140) NOT NULL,
    dni VARCHAR(12) NOT NULL,
    correo VARCHAR(160) NOT NULL,
    telefono VARCHAR(30) NOT NULL,
    direccion VARCHAR(220) NOT NULL,
    distrito VARCHAR(100) NOT NULL,
    provincia VARCHAR(100) NOT NULL,
    departamento VARCHAR(100) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('Pendiente','Confirmado','Preparando Pedido','En Camino','Llego al destino','Pedido Finalizado','Cancelado') NOT NULL DEFAULT 'Pendiente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pedidos_estado (estado),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_detalle_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_pedido_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    metodo ENUM('Yape','Plin','Transferencia Bancaria','Tarjeta','Contra Entrega') NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    estado VARCHAR(40) NOT NULL DEFAULT 'Pendiente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagos_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE direcciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    direccion VARCHAR(220) NOT NULL,
    distrito VARCHAR(100) NOT NULL,
    provincia VARCHAR(100) NOT NULL,
    departamento VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_direcciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE ofertas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    descuento DECIMAL(5,2) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_ofertas_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(80) NOT NULL,
    descripcion TEXT,
    fecha_generacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE historial_estados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    estado VARCHAR(80) NOT NULL,
    comentario TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historial_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO roles (nombre) VALUES ('Cliente'), ('Administrador')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO categorias (nombre, descripcion) VALUES
('Refrigeradoras','Refrigeradoras no frost y convencionales'),
('Cocinas','Cocinas a gas y electricas'),
('Lavadoras','Lavadoras de alta capacidad'),
('Secadoras','Secadoras para el hogar'),
('Televisores','Smart TV y televisores LED'),
('Microondas','Hornos microondas'),
('Licuadoras','Licuadoras domesticas'),
('Batidoras','Batidoras manuales y profesionales'),
('Cafeteras','Cafeteras programables'),
('Freidoras de Aire','Freidoras sin aceite'),
('Aspiradoras','Aspiradoras de alta potencia'),
('Campanas Extractoras','Campanas para cocina'),
('Congeladoras','Congeladoras horizontales y verticales'),
('Ventiladores','Ventiladores domesticos'),
('Planchas','Planchas a vapor'),
('Purificadores de Aire','Purificadores para interiores'),
('Termas Electricas','Termas para agua caliente'),
('Hervidores Electricos','Hervidores rapidos'),
('Lavavajillas','Lavavajillas automaticos'),
('Hornos Electricos','Hornos electricos compactos')
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion);

INSERT INTO productos (categoria_id, nombre, marca, modelo, precio, stock, garantia, descripcion, estado, imagen_principal) VALUES
((SELECT id FROM categorias WHERE nombre='Refrigeradoras'),'Refrigeradora Samsung No Frost 321L','Samsung','No Frost 321L',1899.00,12,'12 meses','Refrigeradora no frost de 321 litros para hogares modernos.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Lavadoras'),'Lavadora LG 18kg Smart Inverter','LG','Smart Inverter 18kg',2199.00,9,'12 meses','Lavadora de 18kg con motor inverter eficiente.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Cocinas'),'Cocina Mabe 6 hornillas','Mabe','6 hornillas',1299.00,15,'12 meses','Cocina familiar con seis hornillas y horno amplio.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Microondas'),'Microondas Panasonic 25L','Panasonic','25L',399.00,20,'12 meses','Microondas de 25 litros con funciones rapidas.','Oferta',NULL),
((SELECT id FROM categorias WHERE nombre='Licuadoras'),'Licuadora Oster Clasica','Oster','Clasica',249.00,24,'12 meses','Licuadora clasica resistente para uso diario.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Televisores'),'Smart TV Samsung 55"','Samsung','55 Smart TV',1799.00,10,'12 meses','Televisor inteligente de 55 pulgadas con alta definicion.','Oferta',NULL),
((SELECT id FROM categorias WHERE nombre='Freidoras de Aire'),'Freidora de Aire Imaco 6L','Imaco','6L',329.00,18,'12 meses','Freidora de aire de 6 litros para cocina saludable.','Oferta',NULL),
((SELECT id FROM categorias WHERE nombre='Aspiradoras'),'Aspiradora Bosch 1800W','Bosch','1800W',459.00,11,'12 meses','Aspiradora potente para limpieza profunda.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Termas Electricas'),'Terma Electrica Sole 50L','Sole','50L',699.00,8,'12 meses','Terma electrica de 50 litros para ducha.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Hervidores Electricos'),'Hervidor Thomas 1.7L','Thomas','1.7L',129.00,30,'12 meses','Hervidor electrico rapido de 1.7 litros.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Planchas'),'Plancha Philips Vapor','Philips','Vapor',159.00,25,'12 meses','Plancha a vapor con base antiadherente.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Campanas Extractoras'),'Campana Extractora Indurama','Indurama','Extractora',599.00,7,'12 meses','Campana extractora moderna para cocina.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Congeladoras'),'Congeladora Electrolux 200L','Electrolux','200L',1499.00,6,'12 meses','Congeladora de 200 litros para mayor almacenamiento.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Cafeteras'),'Cafetera Oster Programable','Oster','Programable',289.00,14,'12 meses','Cafetera programable para cafe diario.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Ventiladores'),'Ventilador Miray','Miray','Domestico',179.00,22,'12 meses','Ventilador domestico silencioso.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Batidoras'),'Batidora KitchenAid','KitchenAid','Profesional',1699.00,5,'12 meses','Batidora profesional para reposteria.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Hornos Electricos'),'Horno Electrico Imaco','Imaco','Electrico',399.00,13,'12 meses','Horno electrico compacto para cocina.','Oferta',NULL),
((SELECT id FROM categorias WHERE nombre='Secadoras'),'Secadora LG 20kg','LG','20kg',2899.00,4,'12 meses','Secadora de gran capacidad para familias.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Purificadores de Aire'),'Purificador Xiaomi','Xiaomi','Air Purifier',499.00,16,'12 meses','Purificador de aire para interiores.','Disponible',NULL),
((SELECT id FROM categorias WHERE nombre='Lavavajillas'),'Lavavajillas Bosch','Bosch','Automatico',2499.00,3,'12 meses','Lavavajillas automatico eficiente.','Disponible',NULL);

UPDATE productos SET imagen_principal='/assets/img/productos/refrigeradora-samsung.jpg' WHERE nombre='Refrigeradora Samsung No Frost 321L';
UPDATE productos SET imagen_principal='/assets/img/productos/lavadora-lg.jpg' WHERE nombre='Lavadora LG 18kg Smart Inverter';
UPDATE productos SET imagen_principal='/assets/img/productos/cocina-mabe.jpg' WHERE nombre='Cocina Mabe 6 hornillas';
UPDATE productos SET imagen_principal='/assets/img/productos/microondas-panasonic.jpg' WHERE nombre='Microondas Panasonic 25L';
UPDATE productos SET imagen_principal='/assets/img/productos/licuadora-oster.jpg' WHERE nombre='Licuadora Oster Clasica';
UPDATE productos SET imagen_principal='/assets/img/productos/smart-tv-samsung.jpg' WHERE nombre='Smart TV Samsung 55"';
UPDATE productos SET imagen_principal='/assets/img/productos/freidora-imaco.jpg' WHERE nombre='Freidora de Aire Imaco 6L';
UPDATE productos SET imagen_principal='/assets/img/productos/aspiradora-bosch.jpg' WHERE nombre='Aspiradora Bosch 1800W';
UPDATE productos SET imagen_principal='/assets/img/productos/terma-sole.jpg' WHERE nombre='Terma Electrica Sole 50L';
UPDATE productos SET imagen_principal='/assets/img/productos/hervidor-thomas.jpg' WHERE nombre='Hervidor Thomas 1.7L';
UPDATE productos SET imagen_principal='/assets/img/productos/plancha-philips.jpg' WHERE nombre='Plancha Philips Vapor';
UPDATE productos SET imagen_principal='/assets/img/productos/campana-indurama.jpg' WHERE nombre='Campana Extractora Indurama';
UPDATE productos SET imagen_principal='/assets/img/productos/congeladora-electrolux.jpg' WHERE nombre='Congeladora Electrolux 200L';
UPDATE productos SET imagen_principal='/assets/img/productos/cafetera-oster.jpg' WHERE nombre='Cafetera Oster Programable';
UPDATE productos SET imagen_principal='/assets/img/productos/ventilador-miray.jpg' WHERE nombre='Ventilador Miray';
UPDATE productos SET imagen_principal='/assets/img/productos/batidora-kitchenaid.jpg' WHERE nombre='Batidora KitchenAid';
UPDATE productos SET imagen_principal='/assets/img/productos/horno-imaco.jpg' WHERE nombre='Horno Electrico Imaco';
UPDATE productos SET imagen_principal='/assets/img/productos/secadora-lg.jpg' WHERE nombre='Secadora LG 20kg';
UPDATE productos SET imagen_principal='/assets/img/productos/purificador-xiaomi.jpg' WHERE nombre='Purificador Xiaomi';
UPDATE productos SET imagen_principal='/assets/img/productos/lavavajillas-bosch.jpg' WHERE nombre='Lavavajillas Bosch';



