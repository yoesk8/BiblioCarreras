-- =====================================================================
-- BiblioCarreras - Sistema web de recomendaciones bibliográficas
-- por carreras académicas
-- Script de creación de la base de datos, tablas y datos de prueba
-- Motor: MySQL 5.7+ / MariaDB 10.3+   Codificación: utf8mb4
-- =====================================================================
-- En XAMPP: importar este archivo desde phpMyAdmin o con
--   mysql -u root < bibliocarreras.sql
-- En InfinityFree la base de datos ya viene creada con otro nombre:
--   borrar o comentar las dos líneas CREATE DATABASE / USE e importar
--   el resto desde el phpMyAdmin del hosting.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS bibliocarreras
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibliocarreras;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS recomendaciones;
DROP TABLE IF EXISTS libros;
DROP TABLE IF EXISTS areas_conocimiento;
DROP TABLE IF EXISTS asignaturas;
DROP TABLE IF EXISTS carreras;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Usuarios administradores (bibliotecarios)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Carreras académicas del instituto
-- ---------------------------------------------------------------------
CREATE TABLE carreras (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(120) NOT NULL UNIQUE,
  descripcion TEXT NULL,
  creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Asignaturas: cada una pertenece a una carrera (relación 1:N)
-- ---------------------------------------------------------------------
CREATE TABLE asignaturas (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  carrera_id  INT UNSIGNED NOT NULL,
  nombre      VARCHAR(120) NOT NULL,
  semestre    TINYINT UNSIGNED NOT NULL,
  descripcion TEXT NULL,
  creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_asignatura_carrera UNIQUE (carrera_id, nombre),
  CONSTRAINT chk_semestre CHECK (semestre BETWEEN 1 AND 10),
  CONSTRAINT fk_asignatura_carrera FOREIGN KEY (carrera_id)
    REFERENCES carreras (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Áreas de conocimiento para clasificar los libros
-- ---------------------------------------------------------------------
CREATE TABLE areas_conocimiento (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Libros del catálogo de la biblioteca
-- ---------------------------------------------------------------------
CREATE TABLE libros (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo      VARCHAR(200) NOT NULL,
  autor       VARCHAR(150) NOT NULL,
  editorial   VARCHAR(120) NULL,
  anio        SMALLINT UNSIGNED NULL,
  isbn        VARCHAR(17) NULL UNIQUE,
  area_id     INT UNSIGNED NULL,
  ubicacion   VARCHAR(50) NULL COMMENT 'Estante o sección en la biblioteca',
  estado      ENUM('disponible','prestado','en_reparacion') NOT NULL DEFAULT 'disponible',
  creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_libro_titulo (titulo),
  INDEX idx_libro_autor (autor),
  CONSTRAINT fk_libro_area FOREIGN KEY (area_id)
    REFERENCES areas_conocimiento (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Recomendaciones: asocia libros con asignaturas (relación N:M)
-- ---------------------------------------------------------------------
CREATE TABLE recomendaciones (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  libro_id      INT UNSIGNED NOT NULL,
  asignatura_id INT UNSIGNED NOT NULL,
  tipo          ENUM('basica','complementaria') NOT NULL DEFAULT 'basica',
  comentario    VARCHAR(500) NULL,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_libro_asignatura UNIQUE (libro_id, asignatura_id),
  CONSTRAINT fk_rec_libro FOREIGN KEY (libro_id)
    REFERENCES libros (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rec_asignatura FOREIGN KEY (asignatura_id)
    REFERENCES asignaturas (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATOS DE PRUEBA
-- =====================================================================

-- Usuario de prueba: admin@bibliocarreras.test / Admin123!
-- (cambiar la contraseña antes de publicar en el hosting)
INSERT INTO usuarios (nombre, email, password_hash) VALUES
('Administrador', 'admin@bibliocarreras.test',
 '$2y$10$p.WMUngwuSs4hsnX/h8YKOTxNSfDNmEp3FuIGAqJNUkq/ePFSvray');

INSERT INTO carreras (id, nombre, descripcion) VALUES
(1, 'Desarrollo de Software', 'Formación en programación, bases de datos, desarrollo web y móvil.'),
(2, 'Administración de Empresas', 'Gestión empresarial, contabilidad, marketing y talento humano.'),
(3, 'Enfermería', 'Cuidado de la salud, anatomía, farmacología y atención al paciente.'),
(4, 'Redes y Telecomunicaciones', 'Diseño, configuración y seguridad de redes de datos.');

INSERT INTO asignaturas (id, carrera_id, nombre, semestre, descripcion) VALUES
(1, 1, 'Fundamentos de Programación', 1, 'Lógica, algoritmos y primeros programas.'),
(2, 1, 'Base de Datos', 2, 'Modelado relacional y SQL.'),
(3, 1, 'Desarrollo de Aplicaciones Web', 3, 'HTML5, CSS3, JavaScript, PHP y MySQL.'),
(4, 1, 'Ingeniería de Software', 4, 'Metodologías, requisitos y calidad de software.'),
(5, 2, 'Contabilidad General', 1, 'Principios contables y estados financieros.'),
(6, 2, 'Marketing', 2, 'Fundamentos de mercadotecnia.'),
(7, 3, 'Anatomía y Fisiología', 1, 'Estructura y funciones del cuerpo humano.'),
(8, 3, 'Farmacología', 3, 'Medicamentos y su administración segura.'),
(9, 4, 'Redes de Computadoras', 1, 'Modelo OSI, TCP/IP y conmutación.'),
(10, 4, 'Seguridad de Redes', 3, 'Firewalls, VPN y buenas prácticas de seguridad.');

INSERT INTO areas_conocimiento (id, nombre) VALUES
(1, 'Programación'),
(2, 'Bases de datos'),
(3, 'Desarrollo web'),
(4, 'Ingeniería de software'),
(5, 'Contabilidad y finanzas'),
(6, 'Marketing'),
(7, 'Ciencias de la salud'),
(8, 'Redes y seguridad');

INSERT INTO libros (id, titulo, autor, editorial, anio, isbn, area_id, ubicacion, estado) VALUES
(1, 'Fundamentos de programación: algoritmos, estructura de datos y objetos', 'Luis Joyanes Aguilar', 'McGraw-Hill', 2020, '978-8448161118', 1, 'A-01', 'disponible'),
(2, 'Código limpio', 'Robert C. Martin', 'Anaya Multimedia', 2012, '978-8441532106', 1, 'A-02', 'prestado'),
(3, 'Fundamentos de sistemas de bases de datos', 'Ramez Elmasri, Shamkant B. Navathe', 'Pearson', 2007, '978-8478290857', 2, 'A-05', 'disponible'),
(4, 'Aprender PHP, MySQL y JavaScript', 'Robin Nixon', 'Anaya Multimedia', 2019, '978-8441540583', 3, 'A-07', 'disponible'),
(5, 'HTML5 y CSS3', 'Ben Frain', 'Anaya Multimedia', 2020, '978-8441542655', 3, 'A-08', 'disponible'),
(6, 'Ingeniería del software: un enfoque práctico', 'Roger S. Pressman', 'McGraw-Hill', 2010, '978-6071503145', 4, 'A-10', 'en_reparacion'),
(7, 'Contabilidad general', 'Pedro Zapata Sánchez', 'McGraw-Hill', 2017, '978-9585648000', 5, 'B-01', 'disponible'),
(8, 'Fundamentos de marketing', 'Philip Kotler, Gary Armstrong', 'Pearson', 2017, '978-6073238441', 6, 'B-04', 'prestado'),
(9, 'Anatomía humana', 'Michel Latarjet, Alfredo Ruiz Liard', 'Editorial Médica Panamericana', 2019, '978-9500696964', 7, 'C-02', 'disponible'),
(10, 'Farmacología para enfermería', 'Juan Somoza', 'Elsevier', 2018, '978-8491131762', 7, 'C-05', 'disponible'),
(11, 'Redes de computadoras', 'Andrew S. Tanenbaum, David J. Wetherall', 'Pearson', 2012, '978-6073208178', 8, 'D-01', 'disponible'),
(12, 'Seguridad en redes', 'William Stallings', 'Pearson', 2004, '978-8420540023', 8, 'D-03', 'prestado');

INSERT INTO recomendaciones (libro_id, asignatura_id, tipo, comentario) VALUES
(1, 1, 'basica', 'Texto guía para los primeros algoritmos y estructuras de control.'),
(2, 1, 'complementaria', 'Buenas prácticas para escribir código legible.'),
(2, 4, 'complementaria', 'Calidad del código dentro del ciclo de vida del software.'),
(3, 2, 'basica', 'Modelo entidad-relación, normalización y SQL.'),
(4, 3, 'basica', 'Cubre PHP, MySQL y JavaScript con ejemplos prácticos.'),
(4, 2, 'complementaria', 'Uso de MySQL desde aplicaciones web.'),
(5, 3, 'basica', 'Maquetación semántica y diseño responsivo.'),
(6, 4, 'basica', 'Referencia clásica de procesos de ingeniería de software.'),
(7, 5, 'basica', 'Ejercicios resueltos de contabilidad.'),
(8, 6, 'basica', 'Conceptos fundamentales de mercadotecnia.'),
(9, 7, 'basica', 'Atlas y texto de anatomía descriptiva.'),
(10, 8, 'basica', 'Cálculo de dosis y vías de administración.'),
(11, 9, 'basica', 'Modelo de capas y protocolos de red.'),
(12, 10, 'basica', 'Criptografía y seguridad aplicada a redes.'),
(11, 10, 'complementaria', 'Repaso de protocolos antes de estudiar seguridad.');
