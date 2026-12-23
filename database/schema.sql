-- =====================================================================
-- Sabor Romeño CRM - Esquema de Base de Datos (MySQL / MariaDB)
-- Codificación: utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `crm_sabor_romeno`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `crm_sabor_romeno`;

-- ---------------------------------------------------------------------
-- Tabla: usuarios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `correo` VARCHAR(150) NOT NULL,
  `contrasena` VARCHAR(255) NOT NULL,
  `rol` ENUM('Salonero', 'Propietario', 'Desarrollador') NOT NULL DEFAULT 'Salonero',
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuarios_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: clientes_vip
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clientes_vip` (
  `cedula` VARCHAR(20) NOT NULL,
  `num_tarjeta` VARCHAR(20) NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `fecha_cumpleanos` CHAR(5) NOT NULL COMMENT 'Formato DD/MM',
  `telefono` VARCHAR(20) NOT NULL,
  `lugar_origen` VARCHAR(120) NOT NULL,
  `fecha_entrega_tarjeta` DATE NOT NULL,
  `alergias` VARCHAR(255) NOT NULL DEFAULT 'Ninguna',
  `gustos_especiales` TEXT NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cedula`),
  UNIQUE KEY `uk_clientes_num_tarjeta` (`num_tarjeta`),
  KEY `idx_clientes_cumpleanos` (`fecha_cumpleanos`),
  KEY `idx_clientes_entrega` (`fecha_entrega_tarjeta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: compras
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `compras` (
  `id_compra` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cedula_cliente` VARCHAR(20) NOT NULL,
  `monto` DECIMAL(12,2) NOT NULL,
  `fecha_compra` DATE NOT NULL,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_compra`),
  KEY `idx_compras_cliente` (`cedula_cliente`),
  KEY `idx_compras_fecha` (`fecha_compra`),
  CONSTRAINT `fk_compras_cliente`
    FOREIGN KEY (`cedula_cliente`) REFERENCES `clientes_vip` (`cedula`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla: historial_cambios_tarjeta
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `historial_cambios_tarjeta` (
  `id_historial` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cedula_cliente` VARCHAR(20) NOT NULL,
  `tarjeta_anterior` VARCHAR(20) NOT NULL,
  `tarjeta_nueva` VARCHAR(20) NOT NULL,
  `motivo_cambio` VARCHAR(255) NOT NULL,
  `fecha_cambio` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_historial_cliente` (`cedula_cliente`),
  CONSTRAINT `fk_historial_cliente`
    FOREIGN KEY (`cedula_cliente`) REFERENCES `clientes_vip` (`cedula`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
