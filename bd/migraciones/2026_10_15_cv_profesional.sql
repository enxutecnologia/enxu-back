-- =====================================================================
-- ENXU · Migración 2026-10-15 (CV Profesional)
--  Secciones del CV del perfil: experiencia laboral, educación
--  complementaria e idiomas. Todas opcionales; máximo 20 registros por
--  sección (lo valida el backend).
--
-- Solo crea tablas nuevas (CREATE TABLE IF NOT EXISTS): se puede ejecutar
-- más de una vez sin error. No modifica tablas existentes.
-- Los registros se borran junto con el perfil (y este con el usuario).
-- Haz un respaldo antes: mysqldump ... > respaldo.sql
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Experiencia laboral
--    Fechas en mes y año: se guarda el día 1 del mes.
--    pce_actual = 1 → "Trabajo actualmente aquí" (pce_fecha_fin vacío).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perfil_cv_experiencia` (
  `pce_id` int(11) NOT NULL AUTO_INCREMENT,
  `per_id` int(11) NOT NULL,
  `pce_cargo` varchar(100) NOT NULL,
  `pce_empresa` varchar(150) NOT NULL,
  `pce_fecha_inicio` date NOT NULL,
  `pce_fecha_fin` date DEFAULT NULL,
  `pce_actual` tinyint(1) NOT NULL DEFAULT 0,
  `pce_funciones` varchar(1000) DEFAULT NULL,
  `pce_logros` varchar(1000) DEFAULT NULL,
  `pce_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` int(11) DEFAULT NULL,
  `creado_fecha` datetime DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`pce_id`),
  KEY `idx_cv_experiencia_perfil` (`per_id`),
  CONSTRAINT `fk_cv_experiencia_perfil` FOREIGN KEY (`per_id`) REFERENCES `perfil` (`per_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Educación complementaria (cursos, diplomados, certificaciones)
--    pcd_anio_inicio opcional; pcd_anio_fin obligatorio.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perfil_cv_educacion` (
  `pcd_id` int(11) NOT NULL AUTO_INCREMENT,
  `per_id` int(11) NOT NULL,
  `pcd_nombre` varchar(150) NOT NULL,
  `pcd_institucion` varchar(150) NOT NULL,
  `pcd_anio_inicio` smallint(6) DEFAULT NULL,
  `pcd_anio_fin` smallint(6) NOT NULL,
  `pcd_descripcion` varchar(500) DEFAULT NULL,
  `pcd_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` int(11) DEFAULT NULL,
  `creado_fecha` datetime DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`pcd_id`),
  KEY `idx_cv_educacion_perfil` (`per_id`),
  CONSTRAINT `fk_cv_educacion_perfil` FOREIGN KEY (`per_id`) REFERENCES `perfil` (`per_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Idiomas
--    pci_idioma: valor de la lista cerrada (CatalogoCv::IDIOMAS)
--    pci_nivel:  basico | intermedio | avanzado | nativo
--    Un idioma no puede repetirse en el mismo perfil (UNIQUE).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perfil_cv_idioma` (
  `pci_id` int(11) NOT NULL AUTO_INCREMENT,
  `per_id` int(11) NOT NULL,
  `pci_idioma` varchar(30) NOT NULL,
  `pci_nivel` varchar(15) NOT NULL,
  `pci_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` int(11) DEFAULT NULL,
  `creado_fecha` datetime DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`pci_id`),
  UNIQUE KEY `uq_cv_idioma_perfil` (`per_id`, `pci_idioma`),
  CONSTRAINT `fk_cv_idioma_perfil` FOREIGN KEY (`per_id`) REFERENCES `perfil` (`per_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
