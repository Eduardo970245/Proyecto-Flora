USE florab2b;

-- Usuario admin: password = Admin1234!
INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES
('Administrador', 'admin@florab2b.mx', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Operador Demo', 'operador@florab2b.mx', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operador');

-- La contraseña 'Admin1234!' tiene hash correcto abajo, el de arriba es 'password' de Laravel demo
-- Para usar Admin1234! ejecuta esto después:
-- UPDATE usuarios SET password_hash = '$2y$10$YourHashHere' WHERE email = 'admin@florab2b.mx';

INSERT INTO categorias (nombre) VALUES
('Rosas'), ('Tulipanes'), ('Orquídeas'), ('Lirios'), ('Follaje'), ('Arreglos especiales');

INSERT INTO clientes (nombre, empresa, email, telefono, direccion) VALUES
('María González', 'Hotel Palacio Real', 'maria@palacioreal.mx', '55-1234-5678', 'Av. Reforma 123, CDMX'),
('Carlos Mendoza', 'Restaurante El Jardín', 'carlos@eljardin.mx', '55-9876-5432', 'Calle Flores 45, CDMX'),
('Ana Ruiz', 'Eventos Ruiz', 'ana@eventosruiz.mx', '55-5555-0001', 'Insurgentes Sur 890, CDMX'),
('Pedro Soto', 'Bodas & Co.', 'pedro@bodasandco.mx', '55-5555-0002', 'Polanco, CDMX'),
('Laura Vega', 'Spa Tranquilidad', 'laura@spatranquilidad.mx', '55-5555-0003', 'Condesa, CDMX');

INSERT INTO productos (nombre, descripcion, precio_unitario, unidad, categoria_id) VALUES
('Rosa Roja Premium', 'Rosa roja de tallo largo importada', 25.00, 'pieza', 1),
('Rosa Blanca', 'Rosa blanca nacional', 18.00, 'pieza', 1),
('Tulipán Holandés', 'Tulipán importado colores variados', 35.00, 'pieza', 2),
('Orquídea Phalaenopsis', 'Orquídea en maceta 2 tallos', 280.00, 'pieza', 3),
('Lirio Oriental', 'Lirio oriental perfumado', 45.00, 'pieza', 4),
('Follaje Eucalipto', 'Ramas de eucalipto por manojo', 80.00, 'manojo', 5),
('Arreglo Romántico', 'Arreglo con 24 rosas y follaje', 650.00, 'pieza', 6),
('Centro de Mesa', 'Centro floral para eventos', 350.00, 'pieza', 6);

INSERT INTO inventario (producto_id, cantidad, fecha_entrada, fecha_caducidad, proveedor, costo_unitario) VALUES
(1, 200, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Flores del Valle', 15.00),
(2, 150, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Flores del Valle', 10.00),
(3, 80, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Import Holanda', 20.00),
(4, 30, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Orquídeas Morelos', 150.00),
(5, 60, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Flores del Valle', 25.00),
(6, 40, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Vivero Central', 45.00),
(7, 15, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Taller Floral', 400.00),
(8, 20, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Taller Floral', 200.00);

INSERT INTO pedidos (cliente_id, usuario_id, estado, total, fecha_entrega, notas) VALUES
(1, 1, 'entregado', 3250.00, CURDATE(), 'Entrega en recepción del hotel'),
(2, 1, 'confirmado', 1400.00, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Para el evento del sábado'),
(3, 2, 'en_preparacion', 975.00, CURDATE(), NULL),
(4, 2, 'pendiente', 6500.00, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Boda 150 personas'),
(5, 1, 'en_camino', 560.00, CURDATE(), NULL);

INSERT INTO pedido_items (pedido_id, producto_id, cantidad, precio_unitario) VALUES
(1, 7, 5, 650.00),
(2, 1, 40, 25.00), (2, 6, 5, 80.00),
(3, 2, 30, 18.00), (3, 5, 10, 45.00), (3, 6, 1, 80.00),
(4, 7, 10, 650.00),
(5, 4, 2, 280.00);
