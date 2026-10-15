-- =====================================================================
-- ENXU · Migración 2026-10-14
--  Postulación como COLABORADOR (trabajador) a un proyecto.
--  Los colaboradores postulan a "puestos" propios del proyecto, con cupos
--  independientes de los perfiles de socio (proyecto_perfil).
--
-- Ejecutar UNA sola vez sobre la base de datos de producción
-- (haz un respaldo antes: mysqldump ... > respaldo.sql).
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Puestos para colaboradores
--    ppu_compromiso: equity | pago | voluntario | mixto (CatalogoMatch::COMPROMISOS)
--    ppu_estado: 1=activo, 0=retirado por el creador
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `proyecto_puesto` (
  `ppu_id` int(11) NOT NULL AUTO_INCREMENT,
  `pro_id` int(11) NOT NULL,
  `ppu_nombre` varchar(80) NOT NULL,
  `ppu_descripcion` varchar(500) DEFAULT NULL,
  `ppu_compromiso` varchar(20) DEFAULT NULL,
  `ppu_cupos` int(11) NOT NULL DEFAULT 1,
  `ppu_cupos_ocupados` int(11) NOT NULL DEFAULT 0,
  `ppu_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` bigint(20) DEFAULT NULL,
  `creado_fecha` datetime DEFAULT current_timestamp(),
  `actualizado_por` bigint(20) DEFAULT NULL,
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`ppu_id`),
  KEY `idx_puesto_proyecto` (`pro_id`, `ppu_estado`),
  CONSTRAINT `fk_proyecto_puesto_proyecto` FOREIGN KEY (`pro_id`) REFERENCES `proyecto` (`pro_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Tipo de postulación: socio (flujo actual) | colaborador
--    ppu_id solo se llena para colaboradores.
-- ---------------------------------------------------------------------
ALTER TABLE `proyecto_postulacion`
  ADD COLUMN `ppo_tipo` varchar(15) NOT NULL DEFAULT 'socio' AFTER `hab_id`,
  ADD COLUMN `ppu_id` int(11) DEFAULT NULL AFTER `ppo_tipo`,
  ADD COLUMN `ppo_mensaje` varchar(500) DEFAULT NULL AFTER `ppu_id`,
  ADD KEY `idx_postulacion_puesto` (`ppu_id`),
  ADD CONSTRAINT `fk_proyecto_postulacion_puesto` FOREIGN KEY (`ppu_id`) REFERENCES `proyecto_puesto` (`ppu_id`) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
-- 3. Tipo de miembro: socio | colaborador
-- ---------------------------------------------------------------------
ALTER TABLE `proyecto_miembro`
  ADD COLUMN `pm_tipo` varchar(15) NOT NULL DEFAULT 'socio' AFTER `hab_id`,
  ADD COLUMN `ppu_id` int(11) DEFAULT NULL AFTER `pm_tipo`,
  ADD KEY `idx_miembro_puesto` (`ppu_id`),
  ADD CONSTRAINT `fk_proyecto_miembro_puesto` FOREIGN KEY (`ppu_id`) REFERENCES `proyecto_puesto` (`ppu_id`) ON DELETE SET NULL;
