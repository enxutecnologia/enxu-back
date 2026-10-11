-- =====================================================================
-- ENXU · Migración 2026-10-10
--  1) Bloqueo y reporte de usuarios (requisito de Google Play para UGC)
--  2) Eliminación de cuenta (requisito de Google Play)
--  3) Nuevas señales para el match (objetivo, sector, etapa, etc.)
--
-- Ejecutar UNA sola vez sobre la base de datos de producción
-- (haz un respaldo antes: mysqldump ... > respaldo.sql).
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Bloqueos entre usuarios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuario_bloqueo` (
  `blo_id` int(11) NOT NULL AUTO_INCREMENT,
  `bloqueador_id` int(11) NOT NULL,
  `bloqueado_id` int(11) NOT NULL,
  `creado_fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`blo_id`),
  UNIQUE KEY `uq_bloqueo` (`bloqueador_id`, `bloqueado_id`),
  KEY `idx_bloqueado` (`bloqueado_id`),
  CONSTRAINT `fk_bloqueo_bloqueador` FOREIGN KEY (`bloqueador_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bloqueo_bloqueado` FOREIGN KEY (`bloqueado_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Reportes de usuarios / contenido
--    rep_estado: 1=pendiente, 2=revisado, 3=accion_tomada, 4=descartado
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuario_reporte` (
  `rep_id` int(11) NOT NULL AUTO_INCREMENT,
  `reportante_id` int(11) DEFAULT NULL,
  `reportado_id` int(11) NOT NULL,
  `rep_motivo` varchar(40) NOT NULL,
  `rep_detalle` varchar(1000) DEFAULT NULL,
  `pro_id` int(11) DEFAULT NULL,
  `pc_id` int(11) DEFAULT NULL,
  `rep_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`rep_id`),
  KEY `idx_reporte_reportado` (`reportado_id`),
  KEY `idx_reporte_estado` (`rep_estado`),
  CONSTRAINT `fk_reporte_reportante` FOREIGN KEY (`reportante_id`) REFERENCES `usuario` (`usu_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reporte_reportado` FOREIGN KEY (`reportado_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Eliminación de cuenta: el historial de accesos no tenía ON DELETE CASCADE
--    y bloqueaba el DELETE del usuario.
-- ---------------------------------------------------------------------
ALTER TABLE `historial_acceso` DROP FOREIGN KEY `fk_historial_usuario`;
ALTER TABLE `historial_acceso`
  ADD CONSTRAINT `fk_historial_usuario` FOREIGN KEY (`usu_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE;

ALTER TABLE `historial_acceso` DROP FOREIGN KEY `fk_historial_dispositivo`;
ALTER TABLE `historial_acceso`
  ADD CONSTRAINT `fk_historial_dispositivo` FOREIGN KEY (`dis_id`) REFERENCES `dispositivo` (`dis_id`) ON DELETE SET NULL;

-- Solicitudes de conexión no tenían FK: se limpian al borrar al usuario
DELETE cs FROM conexion_solicitud cs LEFT JOIN usuario u ON u.usu_id = cs.remitente_id WHERE u.usu_id IS NULL;
DELETE cs FROM conexion_solicitud cs LEFT JOIN usuario u ON u.usu_id = cs.receptor_id WHERE u.usu_id IS NULL;
ALTER TABLE `conexion_solicitud`
  ADD CONSTRAINT `fk_sol_remitente` FOREIGN KEY (`remitente_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sol_receptor` FOREIGN KEY (`receptor_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE;

-- ---------------------------------------------------------------------
-- 4. Señales de match en el PERFIL
--    per_objetivo: socio | inversion | invertir | colaborar | mentor
--    per_sectores: lista separada por comas (ej: "fintech,agro,salud")
-- ---------------------------------------------------------------------
ALTER TABLE `perfil`
  ADD COLUMN `per_objetivo` varchar(20) DEFAULT NULL AFTER `per_disponibilidad`,
  ADD COLUMN `per_sectores` varchar(255) DEFAULT NULL AFTER `per_objetivo`,
  ADD COLUMN `per_horas_semana` tinyint(3) UNSIGNED DEFAULT NULL AFTER `per_sectores`,
  ADD COLUMN `per_linkedin` varchar(255) DEFAULT NULL AFTER `per_horas_semana`;

-- ---------------------------------------------------------------------
-- 5. Señales de match en el PROYECTO
--    pro_etapa:      idea | mvp | traccion | escala
--    pro_busca:      lista separada por comas: socio,inversion,colaborador,mentor
--    pro_compromiso: equity | pago | voluntario | mixto
-- ---------------------------------------------------------------------
ALTER TABLE `proyecto`
  ADD COLUMN `pro_etapa` varchar(20) DEFAULT NULL AFTER `pro_remoto`,
  ADD COLUMN `pro_sector` varchar(50) DEFAULT NULL AFTER `pro_etapa`,
  ADD COLUMN `pro_busca` varchar(100) DEFAULT NULL AFTER `pro_sector`,
  ADD COLUMN `pro_compromiso` varchar(20) DEFAULT NULL AFTER `pro_busca`,
  ADD COLUMN `pro_pitch_url` varchar(255) DEFAULT NULL AFTER `pro_compromiso`;

-- ---------------------------------------------------------------------
-- 6. Registro de envíos de recomendaciones semanales (evita duplicados)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notificacion_recomendacion` (
  `nre_id` int(11) NOT NULL AUTO_INCREMENT,
  `usu_id` int(11) NOT NULL,
  `nre_cantidad` int(11) NOT NULL DEFAULT 0,
  `creado_fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`nre_id`),
  KEY `idx_nre_usuario_fecha` (`usu_id`, `creado_fecha`),
  CONSTRAINT `fk_nre_usuario` FOREIGN KEY (`usu_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
