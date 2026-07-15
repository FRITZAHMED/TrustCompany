-- =============================================================================
-- Educator Platform Database Dump
-- Version: 1.0
-- Generated: 2026-02-23
-- Database: educator_platform
-- Encoding: UTF-8 (utf8mb4)
-- =============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------------------------------------
-- Create Database with UTF-8 support
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS educator_platform 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE educator_platform;

-- Set connection encoding
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- =============================================================================
-- TABLES
-- =============================================================================

-- -----------------------------------------------------------------------------
-- Table: cours
-- -----------------------------------------------------------------------------
CREATE TABLE `cours` (
    `id_cours` INT(11) NOT NULL AUTO_INCREMENT,
    `titre` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `id_enseignant` INT(11) DEFAULT NULL,
    `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    `statut` ENUM('ACTIF', 'ARCHIVE', 'BROUILLON') DEFAULT 'ACTIF',
    PRIMARY KEY (`id_cours`),
    KEY `id_enseignant` (`id_enseignant`),
    KEY `idx_statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert data for table `cours`
INSERT INTO `cours` (`id_cours`, `titre`, `description`, `id_enseignant`, `date_creation`, `statut`) VALUES
(2, 'INTRODUCTION_LOGICIEL', 'parle de l''architecture des ordinateur', 2, '2026-02-11 03:42:01', 'ACTIF'),
(3, 'Anglais - Niveau Débutant', 'Apprenez les bases de l''anglais : alphabet, prononciation, vocabulaire de base et phrases courantes. Idéal pour les débutants complets.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(4, 'Anglais - Niveau Intermédiaire', 'Perfectionnez votre anglais avec des conversations avancées, grammaire complexe et vocabulaire professionnel.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(5, 'Français - Niveau Débutant', 'Découvrez la langue française : prononciation, grammaire de base, vocabulaire essentiel et expressions courantes.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(6, 'Français - Niveau Intermédiaire', 'Améliorez votre maîtrise du français avec des textes littéraires, discussions avancées et expressions idiomatiques.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(7, 'Allemand - Niveau Débutant', 'Initiez-vous à l''allemand : alphabet, prononciation, déclinaisons de base et vocabulaire quotidien.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(8, 'Allemand - Niveau Intermédiaire', 'Approfondissez votre allemand avec des structures grammaticales complexes et du vocabulaire spécialisé.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(9, 'Espagnol - Niveau Débutant', 'Commencez votre apprentissage de l''espagnol : prononciation, grammaire de base et vocabulaire essentiel.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(10, 'Espagnol - Niveau Intermédiaire', 'Perfectionnez votre espagnol avec des conversations fluides, littérature et culture hispanophone.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(11, 'Chinois Mandarin - Niveau Débutant', 'Découvrez le chinois mandarin : tons, caractères de base, pinyin et expressions courantes.', NULL, '2026-02-12 00:50:01', 'ACTIF'),
(12, 'Chinois Mandarin - Niveau Intermédiaire', 'Progressez en chinois avec des caractères complexes, conversations avancées et culture chinoise.', NULL, '2026-02-12 00:50:01', 'ACTIF');

-- -----------------------------------------------------------------------------
-- Table: enseignants
-- -----------------------------------------------------------------------------
CREATE TABLE `enseignants` (
    `id_enseignant` INT(11) NOT NULL AUTO_INCREMENT,
    `id_user` INT(11) DEFAULT NULL,
    `specialite` VARCHAR(100) DEFAULT NULL,
    `grade` VARCHAR(100) DEFAULT NULL,
    `date_embauche` DATE DEFAULT CURDATE(),
    PRIMARY KEY (`id_enseignant`),
    UNIQUE KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert data for table `enseignants`
INSERT INTO `enseignants` (`id_enseignant`, `id_user`, `specialite`, `grade`, `date_embauche`) VALUES
(1, 2, 'Mathématiques', 'Professeur', '2026-02-09'),
(2, 5, NULL, NULL, '2026-02-11');

-- -----------------------------------------------------------------------------
-- Table: etudiants
-- -----------------------------------------------------------------------------
CREATE TABLE `etudiants` (
    `id_etudiant` INT(11) NOT NULL AUTO_INCREMENT,
    `id_user` INT(11) DEFAULT NULL,
    `matricule` VARCHAR(50) DEFAULT NULL,
    `niveau` VARCHAR(50) DEFAULT NULL,
    `filiere` VARCHAR(100) DEFAULT NULL,
    `date_inscription` DATE DEFAULT CURDATE(),
    PRIMARY KEY (`id_etudiant`),
    UNIQUE KEY `id_user` (`id_user`),
    KEY `idx_matricule` (`matricule`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert data for table `etudiants`
INSERT INTO `etudiants` (`id_etudiant`, `id_user`, `matricule`, `niveau`, `filiere`, `date_inscription`) VALUES
(1, 3, 'MAT-001', 'Licence 2', 'Informatique', '2026-02-09'),
(2, 4, NULL, NULL, NULL, '2026-02-11');

-- -----------------------------------------------------------------------------
-- Table: inscriptions
-- -----------------------------------------------------------------------------
CREATE TABLE `inscriptions` (
    `id_inscription` INT(11) NOT NULL AUTO_INCREMENT,
    `id_etudiant` INT(11) DEFAULT NULL,
    `id_cours` INT(11) DEFAULT NULL,
    `date_inscription` DATE DEFAULT CURDATE(),
    `statut` ENUM('ACTIF', 'TERMINE', 'ABANDONNE') DEFAULT 'ACTIF',
    PRIMARY KEY (`id_inscription`),
    UNIQUE KEY `unique_inscription` (`id_etudiant`, `id_cours`),
    KEY `id_cours` (`id_cours`),
    KEY `idx_statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert data for table `inscriptions`
INSERT INTO `inscriptions` (`id_inscription`, `id_etudiant`, `id_cours`, `date_inscription`, `statut`) VALUES
(1, 2, 2, '2026-02-11', 'ACTIF'),
(2, 2, 3, '2026-02-14', 'ACTIF');

-- -----------------------------------------------------------------------------
-- Table: logs
-- -----------------------------------------------------------------------------
CREATE TABLE `logs` (
    `id_log` INT(11) NOT NULL AUTO_INCREMENT,
    `id_user` INT(11) DEFAULT NULL,
    `action` VARCHAR(50) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `date_log` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    PRIMARY KEY (`id_log`),
    KEY `id_user` (`id_user`),
    KEY `idx_action` (`action`),
    KEY `idx_date` (`date_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: questions
-- -----------------------------------------------------------------------------
CREATE TABLE `questions` (
    `id_question` INT(11) NOT NULL AUTO_INCREMENT,
    `id_quiz` INT(11) DEFAULT NULL,
    `texte_question` TEXT DEFAULT NULL,
    `type` ENUM('QCM', 'VRAI_FAUX', 'TEXTE') DEFAULT NULL,
    `points` INT(11) DEFAULT 1,
    PRIMARY KEY (`id_question`),
    KEY `id_quiz` (`id_quiz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: quiz
-- -----------------------------------------------------------------------------
CREATE TABLE `quiz` (
    `id_quiz` INT(11) NOT NULL AUTO_INCREMENT,
    `titre` VARCHAR(150) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `id_cours` INT(11) DEFAULT NULL,
    `duree_minutes` INT(11) DEFAULT NULL,
    `date_debut` DATETIME DEFAULT NULL,
    `date_fin` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_quiz`),
    KEY `id_cours` (`id_cours`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: reponses
-- -----------------------------------------------------------------------------
CREATE TABLE `reponses` (
    `id_reponse` INT(11) NOT NULL AUTO_INCREMENT,
    `id_question` INT(11) DEFAULT NULL,
    `texte_reponse` TEXT DEFAULT NULL,
    `est_correct` TINYINT(1) DEFAULT 0,
    PRIMARY KEY (`id_reponse`),
    KEY `id_question` (`id_question`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: resultats
-- -----------------------------------------------------------------------------
CREATE TABLE `resultats` (
    `id_resultat` INT(11) NOT NULL AUTO_INCREMENT,
    `id_tentative` INT(11) DEFAULT NULL,
    `note` DECIMAL(5,2) DEFAULT NULL,
    `mention` VARCHAR(50) DEFAULT NULL,
    `statut` ENUM('REUSSI', 'ECHEC') DEFAULT NULL,
    PRIMARY KEY (`id_resultat`),
    UNIQUE KEY `id_tentative` (`id_tentative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: tentatives
-- -----------------------------------------------------------------------------
CREATE TABLE `tentatives` (
    `id_tentative` INT(11) NOT NULL AUTO_INCREMENT,
    `id_quiz` INT(11) DEFAULT NULL,
    `id_etudiant` INT(11) DEFAULT NULL,
    `date_debut` DATETIME DEFAULT NULL,
    `date_fin` DATETIME DEFAULT NULL,
    `score_total` DECIMAL(5,2) DEFAULT NULL,
    PRIMARY KEY (`id_tentative`),
    KEY `id_quiz` (`id_quiz`),
    KEY `id_etudiant` (`id_etudiant`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: users
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id_user` INT(11) NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `role` ENUM('ADMIN', 'ENSEIGNANT', 'ETUDIANT') NOT NULL,
    `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    `dernier_login` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id_user`),
    UNIQUE KEY `email` (`email`),
    KEY `idx_email` (`email`),
    KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert data for table `users`
INSERT INTO `users` (`id_user`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `date_creation`, `dernier_login`) VALUES
(1, 'Admin', 'Fritz', 'teguiakouam7@gmail.com', 'Moi2006', 'ADMIN', '2026-02-09 22:09:11', NULL),
(2, 'Dupont', 'Jean', 'teacher@educator.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ENSEIGNANT', '2026-02-09 22:09:11', NULL),
(3, 'Martin', 'Sophie', 'student@educator.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ETUDIANT', '2026-02-09 22:09:11', NULL),
(4, 'Teguia', 'Kouam', 'teguiakouam27@gmail.com', '$2y$10$sALtIH4W/Nqxe8UHVIsIbOiBGjJrcjeTLkF40Mdc7Xl9d7KOWyUAK', 'ETUDIANT', '2026-02-11 03:38:50', NULL),
(5, 'paolo', 'hi', 'maestro@gmail.com', '$2y$10$zCwzet//k2EVPTr1SpdlDeRQ7dB21Tohhl7Uj86.FoM91wVH782IW', 'ENSEIGNANT', '2026-02-11 03:40:52', NULL),
(7, 'Fritz', '', 'teguiakouam271@gmail.com', '$2y$10$ykNdNpscjhfB8M.kcc4qd.G0TcjBz6DmZ0qvkPcBWoDeUixkau4um', 'ADMIN', '2026-02-11 15:18:21', NULL),
(8, 'kouam', 'teguia', 'Felix@gmail.com', '$2y$10$g7.qO2QN84kd9YJ33.5YeOINiz6OklNVUtrbusI2wvFGOyG3/fvQG', 'ADMIN', '2026-02-11 23:10:30', NULL),
(13, 'erine', '', 'erinemonthe@gmail.com', '$2y$10$kbiYgWx9Pk2hQ/o2czTMLeoZVQy/wTonJsofchbAV7I9bRvRqCG4K', 'ETUDIANT', '2026-02-12 06:44:34', NULL),
(16, 'FRITZ_TK_', '', 'teguiakouam74@gmail.com', '$2y$10$O9G5jdjaeo531UXesZHXnuQ5bxtVaSsP6r/okdxnq8EFUVeS/L79i', 'ETUDIANT', '2026-02-14 01:32:45', NULL),
(17, 'def', '', 'def@gmail.com', '$2y$10$xId0eCcQkBdHbXxFRa6by.iAY4K8XEhsRBVjwgYYERz/tGq..4Lfu', 'ENSEIGNANT', '2026-02-14 02:06:46', NULL);

-- =============================================================================
-- FOREIGN KEYS CONSTRAINTS
-- =============================================================================

-- Constraints for table `cours`
ALTER TABLE `cours`
    ADD CONSTRAINT `cours_ibfk_1` FOREIGN KEY (`id_enseignant`) REFERENCES `enseignants` (`id_enseignant`) ON DELETE SET NULL;

-- Constraints for table `enseignants`
ALTER TABLE `enseignants`
    ADD CONSTRAINT `enseignants_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

-- Constraints for table `etudiants`
ALTER TABLE `etudiants`
    ADD CONSTRAINT `etudiants_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

-- Constraints for table `inscriptions`
ALTER TABLE `inscriptions`
    ADD CONSTRAINT `inscriptions_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE,
    ADD CONSTRAINT `inscriptions_ibfk_2` FOREIGN KEY (`id_cours`) REFERENCES `cours` (`id_cours`) ON DELETE CASCADE;

-- Constraints for table `logs`
ALTER TABLE `logs`
    ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

-- Constraints for table `questions`
ALTER TABLE `questions`
    ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`id_quiz`) REFERENCES `quiz` (`id_quiz`) ON DELETE CASCADE;

-- Constraints for table `quiz`
ALTER TABLE `quiz`
    ADD CONSTRAINT `quiz_ibfk_1` FOREIGN KEY (`id_cours`) REFERENCES `cours` (`id_cours`) ON DELETE CASCADE;

-- Constraints for table `reponses`
ALTER TABLE `reponses`
    ADD CONSTRAINT `reponses_ibfk_1` FOREIGN KEY (`id_question`) REFERENCES `questions` (`id_question`) ON DELETE CASCADE;

-- Constraints for table `resultats`
ALTER TABLE `resultats`
    ADD CONSTRAINT `resultats_ibfk_1` FOREIGN KEY (`id_tentative`) REFERENCES `tentatives` (`id_tentative`) ON DELETE CASCADE;

-- Constraints for table `tentatives`
ALTER TABLE `tentatives`
    ADD CONSTRAINT `tentatives_ibfk_1` FOREIGN KEY (`id_quiz`) REFERENCES `quiz` (`id_quiz`) ON DELETE CASCADE,
    ADD CONSTRAINT `tentatives_ibfk_2` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE;

-- =============================================================================
-- END OF DUMP
-- =============================================================================

COMMIT;
