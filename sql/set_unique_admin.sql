-- Script pour définir un seul administrateur unique
-- Exécuter ce script dans votre base de données MySQL

-- 1. Supprimer tous les administrateurs existants (optionnel - pour avoir un seul admin)
DELETE FROM users WHERE role = 'ADMIN';

-- 2. Insérer le nouvel administrateur unique
-- Email: Marelle237@gmail.com
-- Mot de passe: Marelle237 (hashé)

INSERT INTO users (nom, prenom, email, mot_de_passe, role, date_creation) 
VALUES ('Admin', 'Marelle', 'Marelle237@gmail.com', '$2y$10$DZjBfSchd7evNdKpObrYkOKrNnldJCLOqs9FCN7NuMhgpHeBubhOe', 'ADMIN', NOW());

-- Vérifier que l'administrateur a été créé
SELECT id_user, nom, prenom, email, role FROM users WHERE role = 'ADMIN';
