-- Migration: Add date_naissance column to users table
-- Date: 2026-03-10
-- Description: Ajout du champ date d'anniversaire pour la fonctionnalité d'inscription

ALTER TABLE `users` 
ADD COLUMN `date_naissance` DATE NULL DEFAULT NULL 
AFTER `role`;

-- Ajouter un index pour optimiser les recherches par date de naissance
ALTER TABLE `users`
ADD INDEX `idx_date_naissance` (`date_naissance`);
