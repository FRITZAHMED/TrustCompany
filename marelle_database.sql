-- ============================================
-- Base de données Marelle - Plateforme d'apprentissage des langues
-- ============================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS marelle CHARACTER SET utf8 COLLATE utf8_unicode_ci;
USE marelle;

-- ============================================
-- Table: users
-- Stocke tous les utilisateurs du système
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','ENSEIGNANT','ETUDIANT') NOT NULL,
    actif TINYINT(1) DEFAULT 1,
    date_naissance DATE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- ADD COLUMN date_naissance IF NOT EXISTS (for existing databases)
-- ============================================
-- ALTER TABLE users ADD COLUMN date_naissance DATE AFTER actif;

-- ============================================
-- Table: affectations_enseignants
-- Gestion des affectations étudiants-enseignants (salles/classes)
-- L'administrateur est seul responsable de ces affectations
-- ============================================
CREATE TABLE IF NOT EXISTS affectations_enseignants (
    id_affectation INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_enseignant INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE,
    actif TINYINT(1) DEFAULT 1,
    date_affectation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_enseignant) REFERENCES enseignants(id_enseignant) ON DELETE CASCADE,
    UNIQUE KEY unique_affectation (id_etudiant, id_enseignant, actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: etudiants
-- Informations spécifiques aux étudiants
-- ============================================
CREATE TABLE IF NOT EXISTS etudiants (
    id_etudiant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    matricule VARCHAR(50),
    niveau VARCHAR(50),
    filiere VARCHAR(100),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_matricule (matricule)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: enseignants
-- Informations spécifiques aux enseignants
-- ============================================
CREATE TABLE IF NOT EXISTS enseignants (
    id_enseignant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    specialite VARCHAR(100),
    grade VARCHAR(100),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: cours
-- Cours de langues disponibles
-- ============================================
CREATE TABLE IF NOT EXISTS cours (
    id_cours INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    id_enseignant INT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('ACTIF','ARCHIVE','BROUILLON') DEFAULT 'ACTIF',
    FOREIGN KEY (id_enseignant) REFERENCES enseignants(id_enseignant) ON DELETE SET NULL,
    INDEX idx_titre (titre),
    INDEX idx_enseignant (id_enseignant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: inscriptions
-- Inscriptions des étudiants aux cours
-- ============================================
CREATE TABLE IF NOT EXISTS inscriptions (
    id_inscription INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT,
    id_cours INT,
    date_inscription DATE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
    UNIQUE KEY unique_inscription (id_etudiant, id_cours),
    INDEX idx_etudiant (id_etudiant),
    INDEX idx_cours (id_cours)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: quiz
-- Quiz/évaluations pour les cours
-- ============================================
CREATE TABLE IF NOT EXISTS quiz (
    id_quiz INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150),
    description TEXT,
    id_cours INT,
    duree_minutes INT,
    date_debut DATETIME,
    date_fin DATETIME,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
    INDEX idx_cours (id_cours),
    INDEX idx_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: questions
-- Questions des quiz
-- ============================================
CREATE TABLE IF NOT EXISTS questions (
    id_question INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    texte_question TEXT,
    type ENUM('QCM','VRAI_FAUX','TEXTE'),
    points INT DEFAULT 1,
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE,
    INDEX idx_quiz (id_quiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: reponses
-- Réponses possibles pour les questions
-- ============================================
CREATE TABLE IF NOT EXISTS reponses (
    id_reponse INT AUTO_INCREMENT PRIMARY KEY,
    id_question INT,
    texte_reponse TEXT,
    est_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (id_question) REFERENCES questions(id_question) ON DELETE CASCADE,
    INDEX idx_question (id_question)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: tentatives
-- Tentatives de quiz par les étudiants
-- ============================================
CREATE TABLE IF NOT EXISTS tentatives (
    id_tentative INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    id_etudiant INT,
    date_debut DATETIME,
    date_fin DATETIME,
    score_total DECIMAL(5,2),
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    INDEX idx_quiz (id_quiz),
    INDEX idx_etudiant (id_etudiant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- Table: resultats
-- Résultats finaux des tentatives
-- ============================================
CREATE TABLE IF NOT EXISTS resultats (
    id_resultat INT AUTO_INCREMENT PRIMARY KEY,
    id_tentative INT UNIQUE,
    note DECIMAL(5,2),
    mention VARCHAR(50),
    statut ENUM('REUSSI','ECHEC'),
    FOREIGN KEY (id_tentative) REFERENCES tentatives(id_tentative) ON DELETE CASCADE,
    INDEX idx_tentative (id_tentative),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ============================================
-- DONNÉES INITIALES
-- ============================================

-- Administrateur par défaut
INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES
('Admin', 'Système', 'admin@marelle.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN');
-- Mot de passe: Admin123!

-- Cours de langues préenregistrés
INSERT INTO cours (titre, description, id_enseignant) VALUES
('Anglais - Niveau Débutant', 'Apprenez les bases de l\'anglais : alphabet, prononciation, vocabulaire de base et phrases courantes. Idéal pour les débutants complets.', NULL),
('Anglais - Niveau Intermédiaire', 'Perfectionnez votre anglais avec des conversations avancées, grammaire complexe et vocabulaire professionnel.', NULL),
('Français - Niveau Débutant', 'Découvrez la langue française : prononciation, grammaire de base, vocabulaire essentiel et expressions courantes.', NULL),
('Français - Niveau Intermédiaire', 'Améliorez votre maîtrise du français avec des textes littéraires, discussions avancées et expressions idiomatiques.', NULL),
('Allemand - Niveau Débutant', 'Initiez-vous à l\'allemand : alphabet, prononciation, déclinaisons de base et vocabulaire quotidien.', NULL),
('Allemand - Niveau Intermédiaire', 'Approfondissez votre allemand avec des structures grammaticales complexes et du vocabulaire spécialisé.', NULL),
('Espagnol - Niveau Débutant', 'Commencez votre apprentissage de l\'espagnol : prononciation, grammaire de base et vocabulaire essentiel.', NULL),
('Espagnol - Niveau Intermédiaire', 'Perfectionnez votre espagnol avec des conversations fluides, littérature et culture hispanophone.', NULL),
('Chinois Mandarin - Niveau Débutant', 'Découvrez le chinois mandarin : tons, caractères de base, pinyin et expressions courantes.', NULL),
('Chinois Mandarin - Niveau Intermédiaire', 'Progressez en chinois avec des caractères complexes, conversations avancées et culture chinoise.', NULL);

-- ============================================
-- DONNÉES DE TEST (Optionnel)
-- ============================================

-- Enseignant de test
INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES
('Dupont', 'Marie', 'marie.dupont@marelle.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ENSEIGNANT');
-- Mot de passe: Admin123!

INSERT INTO enseignants (id_user, specialite, grade) VALUES
(2, 'Langues étrangères', 'Professeur certifié');

-- Étudiant de test
INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES
('Martin', 'Jean', 'jean.martin@marelle.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ETUDIANT');
-- Mot de passe: Admin123!

INSERT INTO etudiants (id_user, matricule, niveau, filiere) VALUES
(3, 'ETU2024001', 'Débutant', 'Langues');

-- Inscription de l'étudiant à un cours
INSERT INTO inscriptions (id_etudiant, id_cours, date_inscription) VALUES
(1, 1, CURDATE());

-- ============================================
-- TABLES D'AUTHENTIFICATION AVANCÉE
-- ============================================

-- Table: remember_me_tokens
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: login_attempts
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45),
    success TINYINT(1) DEFAULT 0,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: password_resets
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quiz de test pour Anglais Débutant
INSERT INTO quiz (titre, description, id_cours, duree_minutes, date_debut, date_fin) VALUES
('Quiz 1 - Alphabet et Prononciation', 'Testez vos connaissances sur l\'alphabet anglais et la prononciation de base.', 1, 15, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY));

-- Questions pour le quiz
INSERT INTO questions (id_quiz, texte_question, type, points) VALUES
(1, 'Comment prononce-t-on la lettre "A" en anglais ?', 'QCM', 1),
(1, 'L\'anglais utilise l\'alphabet latin.', 'VRAI_FAUX', 1),
(1, 'Combien de lettres compte l\'alphabet anglais ?', 'QCM', 1);

-- Réponses pour la question 1
INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES
(1, '[ei]', TRUE),
(1, '[a]', FALSE),
(1, '[æ]', FALSE),
(1, '[ɑ]', FALSE);

-- Réponses pour la question 2
INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES
(2, 'Vrai', TRUE),
(2, 'Faux', FALSE);

-- Réponses pour la question 3
INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES
(3, '24', FALSE),
(3, '26', TRUE),
(3, '28', FALSE),
(3, '30', FALSE);

-- ============================================
-- VUES UTILES
-- ============================================

-- Vue: Statistiques globales
CREATE OR REPLACE VIEW v_statistiques_globales AS
SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM users WHERE role = 'ETUDIANT') as total_etudiants,
    (SELECT COUNT(*) FROM users WHERE role = 'ENSEIGNANT') as total_enseignants,
    (SELECT COUNT(*) FROM cours) as total_cours,
    (SELECT COUNT(*) FROM quiz) as total_quiz,
    (SELECT COUNT(*) FROM inscriptions) as total_inscriptions;

-- Vue: Cours avec statistiques
CREATE OR REPLACE VIEW v_cours_stats AS
SELECT 
    c.id_cours,
    c.titre,
    c.description,
    c.date_creation,
    CONCAT(u.prenom, ' ', u.nom) as enseignant_nom,
    COUNT(DISTINCT i.id_etudiant) as nb_inscrits,
    COUNT(DISTINCT q.id_quiz) as nb_quiz
FROM cours c
LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
LEFT JOIN users u ON e.id_user = u.id_user
LEFT JOIN inscriptions i ON c.id_cours = i.id_cours
LEFT JOIN quiz q ON c.id_cours = q.id_cours
GROUP BY c.id_cours;

-- Vue: Résultats détaillés
CREATE OR REPLACE VIEW v_resultats_detailles AS
SELECT 
    r.id_resultat,
    r.note,
    r.mention,
    r.statut,
    t.date_fin,
    q.titre as quiz_titre,
    c.titre as cours_titre,
    CONCAT(u.prenom, ' ', u.nom) as etudiant_nom,
    u.email as etudiant_email
FROM resultats r
JOIN tentatives t ON r.id_tentative = t.id_tentative
JOIN quiz q ON t.id_quiz = q.id_quiz
JOIN cours c ON q.id_cours = c.id_cours
JOIN etudiants e ON t.id_etudiant = e.id_etudiant
JOIN users u ON e.id_user = u.id_user;

-- ============================================
-- PROCÉDURES STOCKÉES
-- ============================================

DELIMITER //

-- Procédure: Inscrire un étudiant à un cours
CREATE PROCEDURE sp_inscrire_etudiant(
    IN p_id_etudiant INT,
    IN p_id_cours INT
)
BEGIN
    DECLARE v_existe INT;
    
    -- Vérifier si l'inscription existe déjà
    SELECT COUNT(*) INTO v_existe 
    FROM inscriptions 
    WHERE id_etudiant = p_id_etudiant AND id_cours = p_id_cours;
    
    IF v_existe = 0 THEN
        INSERT INTO inscriptions (id_etudiant, id_cours, date_inscription)
        VALUES (p_id_etudiant, p_id_cours, CURDATE());
        SELECT 'Inscription réussie' as message;
    ELSE
        SELECT 'Déjà inscrit à ce cours' as message;
    END IF;
END //

-- Procédure: Calculer la moyenne d'un étudiant
CREATE PROCEDURE sp_moyenne_etudiant(
    IN p_id_etudiant INT
)
BEGIN
    SELECT 
        ROUND(AVG(r.note), 2) as moyenne,
        COUNT(*) as nb_quiz_passes,
        SUM(CASE WHEN r.statut = 'REUSSI' THEN 1 ELSE 0 END) as nb_reussis,
        SUM(CASE WHEN r.statut = 'ECHEC' THEN 1 ELSE 0 END) as nb_echecs
    FROM resultats r
    JOIN tentatives t ON r.id_tentative = t.id_tentative
    WHERE t.id_etudiant = p_id_etudiant;
END //

-- Procédure: Statistiques d'un cours
CREATE PROCEDURE sp_stats_cours(
    IN p_id_cours INT
)
BEGIN
    SELECT 
        c.titre,
        COUNT(DISTINCT i.id_etudiant) as nb_inscrits,
        COUNT(DISTINCT q.id_quiz) as nb_quiz,
        COUNT(DISTINCT t.id_tentative) as nb_tentatives,
        ROUND(AVG(r.note), 2) as moyenne_generale
    FROM cours c
    LEFT JOIN inscriptions i ON c.id_cours = i.id_cours
    LEFT JOIN quiz q ON c.id_cours = q.id_cours
    LEFT JOIN tentatives t ON q.id_quiz = t.id_quiz
    LEFT JOIN resultats r ON t.id_tentative = r.id_tentative
    WHERE c.id_cours = p_id_cours
    GROUP BY c.id_cours;
END //

DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

DELIMITER //

-- Trigger: Générer automatiquement un matricule pour les étudiants
CREATE TRIGGER trg_generate_matricule
BEFORE INSERT ON etudiants
FOR EACH ROW
BEGIN
    IF NEW.matricule IS NULL OR NEW.matricule = '' THEN
        SET NEW.matricule = CONCAT('ETU', YEAR(NOW()), LPAD(NEW.id_etudiant, 6, '0'));
    END IF;
END //

-- Trigger: Vérifier la cohérence des dates de quiz
CREATE TRIGGER trg_check_quiz_dates
BEFORE INSERT ON quiz
FOR EACH ROW
BEGIN
    IF NEW.date_fin <= NEW.date_debut THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La date de fin doit être postérieure à la date de début';
    END IF;
END //

DELIMITER ;

-- ============================================
-- INDEX SUPPLÉMENTAIRES POUR PERFORMANCE
-- ============================================

CREATE INDEX idx_users_role_email ON users(role, email);
CREATE INDEX idx_inscriptions_date ON inscriptions(date_inscription);
CREATE INDEX idx_quiz_dates_cours ON quiz(id_cours, date_debut, date_fin);
CREATE INDEX idx_tentatives_dates ON tentatives(date_debut, date_fin);
CREATE INDEX idx_resultats_note ON resultats(note);

-- ============================================
-- PERMISSIONS (À adapter selon votre configuration)
-- ============================================

-- Créer un utilisateur pour l'application
-- CREATE USER 'marelle_app'@'localhost' IDENTIFIED BY 'votre_mot_de_passe_securise';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON marelle.* TO 'marelle_app'@'localhost';
-- FLUSH PRIVILEGES;

-- ============================================
-- FIN DU SCRIPT
-- ============================================

SELECT 'Base de données Marelle créée avec succès!' as message;
SELECT * FROM v_statistiques_globales;
