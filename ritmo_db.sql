-- Base de datos para el proyecto RITMO
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `ritmo_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ritmo_db`;

DROP TABLE IF EXISTS `recomendaciones`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `generos`;
DROP TABLE IF EXISTS `origenes`;

-- Roles para controlar permisos (admin o usuario normal)
CREATE TABLE `roles` (
  `id_rol` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre_rol` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_roles_nombre` (`nombre_rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cuentas de usuario registradas
CREATE TABLE `usuarios` (
  `id_usuario` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `correo` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `id_rol` INT UNSIGNED NOT NULL DEFAULT 2,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuarios_correo` (`correo`),
  KEY `idx_usuarios_rol` (`id_rol`),
  CONSTRAINT `fk_usuarios_rol`
    FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catalogo de generos musicales
CREATE TABLE `generos` (
  `id_genero` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clave` VARCHAR(40) NOT NULL,
  `nombre_genero` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id_genero`),
  UNIQUE KEY `uq_generos_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Como conocio el usuario la cancion
CREATE TABLE `origenes` (
  `id_origen` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clave` VARCHAR(40) NOT NULL,
  `descripcion` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id_origen`),
  UNIQUE KEY `uq_origenes_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla principal del CRUD de recomendaciones
CREATE TABLE `recomendaciones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` INT UNSIGNED NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `correo` VARCHAR(150) NOT NULL,
  `cancion` VARCHAR(150) NOT NULL,
  `artista` VARCHAR(150) NOT NULL,
  `album` VARCHAR(150) DEFAULT NULL,
  `id_genero` INT UNSIGNED NOT NULL,
  `id_origen` INT UNSIGNED NOT NULL,
  `motivo` MEDIUMTEXT NOT NULL,
  `imagen_ruta` VARCHAR(255) DEFAULT NULL,
  `pdf_ruta` VARCHAR(255) DEFAULT NULL,
  `publicar` TINYINT(1) NOT NULL DEFAULT 1,
  `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rec_usuario` (`id_usuario`),
  KEY `idx_rec_genero` (`id_genero`),
  KEY `idx_rec_origen` (`id_origen`),
  CONSTRAINT `fk_rec_usuario`
    FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_rec_genero`
    FOREIGN KEY (`id_genero`) REFERENCES `generos` (`id_genero`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_rec_origen`
    FOREIGN KEY (`id_origen`) REFERENCES `origenes` (`id_origen`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos base
INSERT INTO `roles` (`id_rol`, `nombre_rol`) VALUES
  (1, 'admin'),
  (2, 'usuario');

-- Cuentas de prueba (admin@ritmo.com / Admin123* y alex@ritmo.com / Alex123*)
INSERT INTO `usuarios` (`id_usuario`, `nombre`, `correo`, `password_hash`, `id_rol`) VALUES
  (1, 'Administrador', 'admin@ritmo.com', '$2y$10$XwvB2v9bIO4LuVBVEFp9/ea7dmkunIqZ1xNuM8dM4R/eSv2aJZ7Ka', 1),
  (2, 'Alex', 'alex@ritmo.com', '$2y$10$KrqWynKqYZzvx2mDgDjlZ.Ud4NJyVsgC2dinBtHC6ymCntyOl1Pt.', 2);

INSERT INTO `generos` (`id_genero`, `clave`, `nombre_genero`) VALUES
  (1, 'pop', 'Pop / Synth-Pop'),
  (2, 'electronica', 'Electrónica / House'),
  (3, 'indie', 'Indie / Alternativo'),
  (4, 'trap', 'Trap / Hip-Hop'),
  (5, 'urbano', 'Reggaetón / Urbano'),
  (6, 'otro', 'Otro');

INSERT INTO `origenes` (`id_origen`, `clave`, `descripcion`) VALUES
  (1, 'playlist', 'En una playlist'),
  (2, 'redes', 'Redes sociales'),
  (3, 'amigo', 'Me la recomendaron');

INSERT INTO `recomendaciones` (`id_usuario`, `nombre`, `correo`, `cancion`, `artista`, `album`, `id_genero`, `id_origen`, `motivo`, `imagen_ruta`, `pdf_ruta`, `publicar`) VALUES
  (2, 'Alex', 'alex@ritmo.com', 'Instant Crush', 'Daft Punk ft. Julian Casablancas', 'Random Access Memories', 2, 1, '<p>Tiene un <b>sintetizador increíble</b> y una vibra nostálgica perfecta para escuchar de noche.</p>', NULL, NULL, 1),
  (1, 'Administrador', 'admin@ritmo.com', 'Midnight City', 'M83', 'Hurry Up, We''re Dreaming', 3, 2, '<p>El solo de saxofón al final le da <i>muchísima energía</i> a toda la canción.</p>', NULL, NULL, 1),
  (2, 'Alex', 'alex@ritmo.com', 'Levitating', 'Dua Lipa', 'Future Nostalgia', 1, 3, '<p>Súper bailable y con una línea de bajo muy pegajosa.</p>', NULL, NULL, 1);
