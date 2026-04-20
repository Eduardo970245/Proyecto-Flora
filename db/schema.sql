-- FloraB2B Schema MySQL (XAMPP)
CREATE DATABASE IF NOT EXISTS florab2b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE florab2b;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin','operador','repartidor') DEFAULT 'operador',
  activo TINYINT(1) DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  empresa VARCHAR(150),
  email VARCHAR(150),
  telefono VARCHAR(30),
  direccion TEXT,
  activo TINYINT(1) DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL
);

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT,
  precio_unitario DECIMAL(10,2) NOT NULL DEFAULT 0,
  unidad VARCHAR(30) DEFAULT 'pieza',
  categoria_id INT,
  activo TINYINT(1) DEFAULT 1,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

CREATE TABLE inventario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL DEFAULT 0,
  fecha_entrada DATE NOT NULL,
  fecha_caducidad DATE,
  proveedor VARCHAR(150),
  costo_unitario DECIMAL(10,2),
  notas TEXT,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
);

CREATE TABLE pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  usuario_id INT NOT NULL,
  estado ENUM('pendiente','confirmado','en_preparacion','en_camino','entregado','cancelado') DEFAULT 'pendiente',
  total DECIMAL(10,2) DEFAULT 0,
  notas TEXT,
  fecha_entrega DATE,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE pedido_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) GENERATED ALWAYS AS (cantidad * precio_unitario) STORED,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
);

CREATE VIEW vista_stock AS
SELECT
  p.id,
  p.nombre,
  p.precio_unitario,
  p.unidad,
  c.nombre AS categoria,
  COALESCE(SUM(i.cantidad), 0) AS stock_total,
  MIN(i.fecha_caducidad) AS proxima_caducidad
FROM productos p
LEFT JOIN categorias c ON c.id = p.categoria_id
LEFT JOIN inventario i ON i.producto_id = p.id
WHERE p.activo = 1
GROUP BY p.id, p.nombre, p.precio_unitario, p.unidad, c.nombre;
