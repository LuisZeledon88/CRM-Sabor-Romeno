-- =====================================================================
-- Sabor Romeño CRM - Datos de Demostración (100% ficticios)
-- Contraseña para todos los usuarios demo: Demo1234!
-- Hash generado con password_hash('Demo1234!', PASSWORD_DEFAULT)
-- =====================================================================

USE `crm_sabor_romeno`;

INSERT INTO `usuarios` (`nombre`, `correo`, `contrasena`, `rol`) VALUES
  ('Admin Demo', 'admin@sabor-romeno.example', '$2y$10$h0eLP5cSrKVpXQO2tpLo/u2Xp8WSuLlbyeLn8zyarcY838kFdJj82', 'Propietario'),
  ('Salonero Demo', 'salonero@sabor-romeno.example', '$2y$10$h0eLP5cSrKVpXQO2tpLo/u2Xp8WSuLlbyeLn8zyarcY838kFdJj82', 'Salonero'),
  ('Dev Demo', 'dev@sabor-romeno.example', '$2y$10$h0eLP5cSrKVpXQO2tpLo/u2Xp8WSuLlbyeLn8zyarcY838kFdJj82', 'Desarrollador')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

INSERT INTO `clientes_vip`
  (`cedula`, `num_tarjeta`, `nombre`, `fecha_cumpleanos`, `telefono`, `lugar_origen`, `fecha_entrega_tarjeta`, `alergias`, `gustos_especiales`)
VALUES
  ('101110111', '1001', 'Valeria Solís', DATE_FORMAT(CURDATE(), '%d/%m'), '88001101', 'San José', DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Ninguna', 'Prefiere mesa cerca de la terraza'),
  ('102220222', '1002', 'Mateo Vargas', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '%d/%m'), '88001102', 'Heredia', DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'Mariscos', 'Sin picante'),
  ('103330333', '1003', 'Camila Rojas', '15/08', '88001103', 'Alajuela', DATE_SUB(CURDATE(), INTERVAL 400 DAY), 'Lactosa', 'Café americano sin azúcar'),
  ('104440444', '1004', 'Diego Mora', '22/11', '88001104', 'Cartago', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Gluten', 'Opciones vegetarianas')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

INSERT INTO `compras` (`cedula_cliente`, `monto`, `fecha_compra`) VALUES
  ('101110111', 18500.00, DATE_SUB(CURDATE(), INTERVAL 6 DAY)),
  ('101110111', 24000.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
  ('101110111', 19200.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
  ('101110111', 27500.00, CURDATE()),
  ('102220222', 14300.00, DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
  ('102220222', 16800.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
  ('103330333', 31000.00, DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
  ('103330333', 28400.00, DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
  ('103330333', 22100.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
  ('103330333', 19900.00, CURDATE()),
  ('104440444', 12500.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY));
