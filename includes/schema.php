<?php
/**
 * Database Schema for Marelle3 Educational System
 * All tables use the defined prefix for better organization
 */

// Create users table
$sql_users = "
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','ENSEIGNANT','ETUDIANT') NOT NULL,
    actif TINYINT(1) DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create etudiants table
$sql_etudiants = "
CREATE TABLE IF NOT EXISTS etudiants (
    id_etudiant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    matricule VARCHAR(50),
    niveau VARCHAR(50),
    filiere VARCHAR(100),

    FOREIGN KEY (id_user) REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create enseignants table
$sql_enseignants = "
CREATE TABLE IF NOT EXISTS enseignants (
    id_enseignant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    specialite VARCHAR(100),
    grade VARCHAR(100),

    FOREIGN KEY (id_user) REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create cours table
$sql_cours = "
CREATE TABLE IF NOT EXISTS cours (
    id_cours INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    id_enseignant INT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('ACTIF','ARCHIVE','BROUILLON') DEFAULT 'ACTIF',

    FOREIGN KEY (id_enseignant) REFERENCES enseignants(id_enseignant)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create inscriptions table
$sql_inscriptions = "
CREATE TABLE IF NOT EXISTS inscriptions (
    id_inscription INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT,
    id_cours INT,
    date_inscription DATE,

    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant)
        ON DELETE CASCADE,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create quiz table
$sql_quiz = "
CREATE TABLE IF NOT EXISTS quiz (
    id_quiz INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150),
    description TEXT,
    id_cours INT,
    duree_minutes INT,
    date_debut DATETIME,
    date_fin DATETIME,

    FOREIGN KEY (id_cours) REFERENCES cours(id_cours)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create questions table
$sql_questions = "
CREATE TABLE IF NOT EXISTS questions (
    id_question INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    texte_question TEXT,
    type ENUM('QCM','VRAI_FAUX','TEXTE'),
    points INT DEFAULT 1,

    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create reponses table
$sql_reponses = "
CREATE TABLE IF NOT EXISTS reponses (
    id_reponse INT AUTO_INCREMENT PRIMARY KEY,
    id_question INT,
    texte_reponse TEXT,
    est_correct BOOLEAN DEFAULT FALSE,

    FOREIGN KEY (id_question) REFERENCES questions(id_question)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create tentatives table
$sql_tentatives = "
CREATE TABLE IF NOT EXISTS tentatives (
    id_tentative INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    id_etudiant INT,
    date_debut DATETIME,
    date_fin DATETIME,
    score_total DECIMAL(5,2),

    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz)
        ON DELETE CASCADE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create resultats table
$sql_resultats = "
CREATE TABLE IF NOT EXISTS resultats (
    id_resultat INT AUTO_INCREMENT PRIMARY KEY,
    id_tentative INT UNIQUE,
    note DECIMAL(5,2),
    mention VARCHAR(50),
    statut ENUM('REUSSI','ECHEC'),

    FOREIGN KEY (id_tentative) REFERENCES tentatives(id_tentative)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create remember_me_tokens table
$sql_remember_me_tokens = "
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
";

// Create login_attempts table
$sql_login_attempts = "
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45),
    success TINYINT(1) DEFAULT 0,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Create password_resets table
$sql_password_resets = "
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
";

// Array of all SQL statements
$schema_statements = [
    $sql_users,
    $sql_etudiants,
    $sql_enseignants,
    $sql_cours,
    $sql_inscriptions,
    $sql_quiz,
    $sql_questions,
    $sql_reponses,
    $sql_tentatives,
    $sql_resultats,
    // Tables pour l'authentification avancée
    $sql_remember_me_tokens,
    $sql_login_attempts,
    $sql_password_resets
];

// Function to execute schema creation
function create_database_schema($pdo) {
    global $schema_statements;
    
    $errors = [];
    
    foreach ($schema_statements as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            $errors[] = $e->getMessage();
        }
    }
    
    return [
        'success' => empty($errors),
        'errors' => $errors
    ];
}
?>
