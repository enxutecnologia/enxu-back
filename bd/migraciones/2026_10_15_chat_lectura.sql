-- =====================================================================
-- ENXU · Migración 2026-10-15 (Chat: leído / no leído)
--  Guarda, por participante y conversación, el último mensaje leído.
--  No leídos de un usuario en una conversación = mensajes del otro
--  participante con pmj_id mayor que su pcl_ultimo_pmj_id.
--
-- Se puede ejecutar más de una vez sin error (CREATE TABLE IF NOT EXISTS
-- e INSERT IGNORE). No modifica tablas ni datos existentes.
-- Haz un respaldo antes: mysqldump ... > respaldo.sql
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Marca de lectura (una fila por participante y conversación)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `proyecto_conversacion_lectura` (
  `pcl_id` int(11) NOT NULL AUTO_INCREMENT,
  `pc_id` int(11) NOT NULL,
  `usu_id` int(11) NOT NULL,
  `pcl_ultimo_pmj_id` int(11) NOT NULL DEFAULT 0,
  `pcl_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` int(11) DEFAULT NULL,
  `creado_fecha` datetime DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`pcl_id`),
  UNIQUE KEY `uq_lectura_conversacion_usuario` (`pc_id`, `usu_id`),
  KEY `idx_lectura_usuario` (`usu_id`),
  CONSTRAINT `fk_lectura_conversacion` FOREIGN KEY (`pc_id`) REFERENCES `proyecto_conversacion` (`pc_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lectura_usuario` FOREIGN KEY (`usu_id`) REFERENCES `usuario` (`usu_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Carga inicial (aprobada como excepción a "solo estructura"):
--    el historial que ya existe se marca como leído para ambos
--    participantes, para que nadie vea contadores grandes al actualizar.
--    INSERT IGNORE no toca las marcas que ya existan.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `proyecto_conversacion_lectura` (`pc_id`, `usu_id`, `pcl_ultimo_pmj_id`)
SELECT pc.pc_id, pc.creador_id, COALESCE(MAX(pmj.pmj_id), 0)
FROM `proyecto_conversacion` pc
LEFT JOIN `proyecto_mensaje` pmj ON pmj.pc_id = pc.pc_id
GROUP BY pc.pc_id, pc.creador_id;

INSERT IGNORE INTO `proyecto_conversacion_lectura` (`pc_id`, `usu_id`, `pcl_ultimo_pmj_id`)
SELECT pc.pc_id, pc.socio_id, COALESCE(MAX(pmj.pmj_id), 0)
FROM `proyecto_conversacion` pc
LEFT JOIN `proyecto_mensaje` pmj ON pmj.pc_id = pc.pc_id
GROUP BY pc.pc_id, pc.socio_id;
