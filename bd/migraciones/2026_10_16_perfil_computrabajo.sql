-- ---------------------------------------------------------------------
-- 2026-10-16 · Enlace de Computrabajo en el perfil
-- En "¿Qué buscas en ENXU?" se pide al menos un enlace profesional:
-- LinkedIn (per_linkedin) o Computrabajo (per_computrabajo).
-- Aplicar ANTES de desplegar el código que usa la columna.
-- ---------------------------------------------------------------------
ALTER TABLE `perfil`
  ADD COLUMN `per_computrabajo` varchar(255) DEFAULT NULL AFTER `per_linkedin`;
