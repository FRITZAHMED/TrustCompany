-- ============================================================
-- Amélioration du système d'authentification - Tables SQL
-- ============================================================

-- Définir le charset utf8 pour les nouvelles tables
SET NAMES utf8;

-- Table des tokens "Remember Me"
CREATE TABLE IF NOT EXISTS remember_me_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    selector VARCHAR(24) NOT NULL UNIQUE,
    hashed_token VARCHAR(64) NOT NULL,
    expires DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_selector (selector),
    INDEX idx_user (user_id),
    INDEX idx_expires (expires)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des tentatives de connexion
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45),
    success TINYINT(1) DEFAULT 0,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des réinitialisations de mot de passe
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des changements de mot de passe (historique)
CREATE TABLE IF NOT EXISTS password_changes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_user_time (user_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des sessions actives (pour gestion multi-sessions)
CREATE TABLE IF NOT EXISTS active_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(64) NOT NULL UNIQUE,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Ajouter le champ 'actif' à la table users si pas existant
-- ALTER TABLE users ADD COLUMN actif TINYINT(1) DEFAULT 1 AFTER role;

-- Ajouter le champ 'derniere_connexion' à la table users
-- ALTER TABLE users ADD COLUMN derniere_connexion DATETIME NULL AFTER date_creation;

-- Ajouter le champ 'avatar' à la table users
-- ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER email;

-- ============================================================
-- Amélioration des cours
-- ============================================================

-- Table des catégories de cours
CREATE TABLE IF NOT EXISTS cours_categories (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    couleur VARCHAR(7) DEFAULT '#6c63ff',
    icone VARCHAR(50) DEFAULT 'fa-book',
    ordre INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des leçons/modules dans un cours
CREATE TABLE IF NOT EXISTS lecons (
    id_lecon INT AUTO_INCREMENT PRIMARY KEY,
    id_cours INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    contenu TEXT,
    ordre INT DEFAULT 0,
    duree_minutes INT DEFAULT 15,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
    INDEX idx_cours (id_cours)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des progrès des étudiants par leçon
CREATE TABLE IF NOT EXISTS progres_lecons (
    id_progres INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_lecon INT NOT NULL,
    termine TINYINT(1) DEFAULT 0,
    temps_passe INT DEFAULT 0,
    derniere_activite TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_lecon) REFERENCES lecons(id_lecon) ON DELETE CASCADE,
    UNIQUE KEY unique_progres (id_etudiant, id_lecon),
    INDEX idx_etudiant (id_etudiant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des certificates
CREATE TABLE IF NOT EXISTS certificats (
    id_certificat INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_cours INT NOT NULL,
    date_obtention TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    code_verification VARCHAR(32) UNIQUE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
    INDEX idx_etudiant (id_etudiant),
    INDEX idx_cours (id_cours)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Ajouter des champs à la table cours
-- ALTER TABLE cours ADD COLUMN id_categorie INT NULL AFTER description;
-- ALTER TABLE cours ADD COLUMN image VARCHAR(255) NULL AFTER id_categorie;
-- ALTER TABLE cours ADD COLUMN niveau VARCHAR(50) DEFAULT 'débutant' AFTER image;
-- ALTER TABLE cours ADD COLUMN statut ENUM('ACTIF', 'BROUILLON', 'ARCHIVE') DEFAULT 'ACTIF' AFTER niveau;

-- ============================================================
-- Amélioration des quiz
-- ============================================================

-- Table des paramètres de quiz
CREATE TABLE IF NOT EXISTS quiz_settings (
    id_setting INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT NOT NULL,
    melanger_questions TINYINT(1) DEFAULT 0,
    melanger_reponses TINYINT(1) DEFAULT 0,
    afficher_score TINYINT(1) DEFAULT 1,
    feedback_immediat TINYINT(1) DEFAULT 0,
    tentatives_max INT DEFAULT 3,
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE,
    INDEX idx_quiz (id_quiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des tentatives de quiz avec plus de détails
ALTER TABLE tentatives ADD COLUMN temps_total INT DEFAULT 0;
ALTER TABLE tentatives ADD COLUMN ip_address VARCHAR(45);

-- ============================================================
-- Amélioration de la gestion des étudiants
-- ============================================================

-- Table des groupes/classes d'étudiants
CREATE TABLE IF NOT EXISTS groupes (
    id_groupe INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    id_enseignant INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_enseignant) REFERENCES enseignants(id_enseignant) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des inscriptions aux groupes
CREATE TABLE IF NOT EXISTS inscriptions_groupes (
    id_inscription INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_groupe INT NOT NULL,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_groupe) REFERENCES groupes(id_groupe) ON DELETE CASCADE,
    UNIQUE KEY unique_groupe_etudiant (id_etudiant, id_groupe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des notifications
CREATE TABLE IF NOT EXISTS notifications (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    message TEXT,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    lu TINYINT(1) DEFAULT 0,
    lien VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_user (id_user),
    INDEX idx_lu (lu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================================
-- Amélioration du tableau de bord admin
-- ============================================================

-- Table des logs d'activité
CREATE TABLE IF NOT EXISTS activity_logs (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL,
    INDEX idx_user (id_user),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Table des paramètres système
CREATE TABLE IF NOT EXISTS system_settings (
    id_setting INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(100) UNIQUE NOT NULL,
    valeur TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Insertion des paramètres par défaut
INSERT INTO system_settings (cle, valeur, description) VALUES 
    ('site_name', 'Marelle', 'Nom du site'),
    ('session_timeout', '1800', 'Timeout de session en secondes'),
    ('max_login_attempts', '5', 'Nombre maximum de tentatives de connexion'),
    ('maintenance_mode', '0', 'Mode maintenance (0 = actif, 1 = maintenance)'),
    ('inscription_ouverte', '1', 'Permettre les nouvelles inscriptions');
