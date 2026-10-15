-- =====================================================================
-- ENXU · Migración 2026-10-15
--  INVERSIONISTA:
--   A. El proyecto indica qué ofrece a cambio de la inversión y el uso
--      de los fondos (el monto sigue en pro_inversion).
--   B. Perfil de inversionista (uno por perfil).
--   C. "Ofrecer inversión": postulación con monto y sin habilidad.
--
-- Ejecutar UNA sola vez sobre la base de datos de producción
-- (haz un respaldo antes: mysqldump ... > respaldo.sql).
-- Requiere haber ejecutado antes 2026_10_14_postulacion_colaborador.sql.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Proyecto: qué ofrece a cambio y uso de los fondos
--    pro_inversion_retorno: participacion | prestamo | mixto
-- ---------------------------------------------------------------------
ALTER TABLE `proyecto`
  ADD COLUMN `pro_inversion_retorno` varchar(20) DEFAULT NULL AFTER `pro_inversion`,
  ADD COLUMN `pro_inversion_uso` varchar(300) DEFAULT NULL AFTER `pro_inversion_retorno`;

-- ---------------------------------------------------------------------
-- 2. Perfil de inversionista (uno por perfil)
--    pin_rango:  hasta_5k | 5k_20k | 20k_50k | 50k_100k | mas_100k
--    pin_tipo:   participacion | prestamo | mixto
--    pin_etapas: lista separada por comas (idea,mvp,traccion,escala)
--    Se borra junto con el perfil (y este con el usuario).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perfil_inversionista` (
  `pin_id` int(11) NOT NULL AUTO_INCREMENT,
  `per_id` int(11) NOT NULL,
  `pin_activo` tinyint(1) NOT NULL DEFAULT 0,
  `pin_rango` varchar(20) DEFAULT NULL,
  `pin_tipo` varchar(20) DEFAULT NULL,
  `pin_etapas` varchar(100) DEFAULT NULL,
  `pin_nota` varchar(300) DEFAULT NULL,
  `pin_estado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_por` int(11) DEFAULT NULL,
  `creado_fecha` datetime DEFAULT current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  `actualizado_fecha` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`pin_id`),
  UNIQUE KEY `uq_perfil_inversionista_perfil` (`per_id`),
  CONSTRAINT `fk_perfil_inversionista_perfil` FOREIGN KEY (`per_id`) REFERENCES `perfil` (`per_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Ofrecer inversión
--    ppo_tipo = 'inversionista', ppo_monto en soles, hab_id vacío.
-- ---------------------------------------------------------------------
ALTER TABLE `proyecto_postulacion`
  ADD COLUMN `ppo_monto` decimal(12,2) DEFAULT NULL AFTER `ppo_mensaje`,
  MODIFY `hab_id` int(11) DEFAULT NULL;

-- pm_tipo = 'inversionista', hab_id vacío.
ALTER TABLE `proyecto_miembro`
  MODIFY `hab_id` int(11) DEFAULT NULL;
