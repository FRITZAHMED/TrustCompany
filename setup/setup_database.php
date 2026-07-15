<?php
/**
 * ============================================================================
 * Script d'installation automatique de la base de données Marelle
 * ============================================================================
 * 
 * Ce script crée automatiquement la base de données complète du projet Marelle
 * sur n'importe quelle machine avec MySQL/MariaDB et PHP.
 * 
 * UTILISATION:
 * 1. Configurer les paramètres de connexion ci-dessous
 * 2. Exécuter ce script via un navigateur: http://localhost/Marelle3/setup_database.php
 * 3. OU en ligne de commande: php setup_database.php
 * 
 * ============================================================================
 */

// ============================================================
// CONFIGURATION DE LA BASE DE DONNÉES
// ============================================================

// Paramètres de connexion MySQL
$db_config = [
    'host'     => 'localhost',       // Serveur MySQL (localhost par défaut)
    'port'     => '3306',            // Port MySQL (3306 par défaut)
    'dbname'   => 'marelle',         // Nom de la base de données
    'username' => 'root',            // Utilisateur MySQL (root par défaut sur XAMPP)
    'password' => '',               // Mot de passe MySQL (vide par défaut sur XAMPP)
    'charset'  => 'utf8mb4'          // Encodage UTF-8
];

// Configuration de l'administrateur par défaut
$admin_config = [
    'nom'      => 'Admin',
    'prenom'   => 'Système',
    'email'    => 'admin@marelle.com',
    'password' => 'Admin123!'       // À changer après première connexion !
];

// ============================================================
// OPTIONS D'INSTALLATION
// ============================================================

$install_options = [
    'create_database'   => true,    // Créer la base de données si elle n'existe pas
    'drop_existing'    => false,   // Supprimer les tables existantes (DANGER!)
    'create_admin'     => true,    // Créer l'utilisateur administrateur
    'create_courses'   => true,    // Créer les cours de langues par défaut
    'create_test_data' => true,    // Créer des données de test (enseignant, étudiant)
    'create_indexes'  => true,    // Créer les index pour optimiser les performances
    'create_views'     => true,    // Créer les vues SQL
    'create_procedures'=> false,   // Créer les procédures stockées
];

// ============================================================
// NE PAS MODIFIER CI-DESSOUS SAUF SI VOUS SAVEZ CE QUE VOUS FAITES
// ============================================================

// Détection du mode CLI ou WEB
$is_cli = php_sapi_name() === 'cli';

// En-têtes pour le mode web
if (!$is_cli) {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html>\n";
    echo "<html lang='fr'>\n";
    echo "<head>\n";
    echo "    <meta charset='UTF-8'>\n";
    echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
    echo "    <title>Installation de la base de données Marelle</title>\n";
    echo "    <style>\n";
    echo "        * { box-sizing: border-box; }\n";
    echo "        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; background: #f5f5f5; }\n";
    echo "        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }\n";
    echo "        h1 { color: #001242; border-bottom: 3px solid #004aad; padding-bottom: 10px; }\n";
    echo "        h2 { color: #004aad; margin-top: 30px; }\n";
    echo "        .success { color: #28a745; background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #28a745; }\n";
    echo "        .error { color: #dc3545; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }\n";
    echo "        .warning { color: #856404; background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107; }\n";
    echo "        .info { color: #004085; background: #cce5ff; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #004085; }\n";
    echo "        .step { background: #e9ecef; padding: 10px 15px; border-radius: 5px; margin: 5px 0; border-left: 4px solid #6c757d; }\n";
    echo "        .step.active { background: #cce5ff; border-left-color: #004aad; }\n";
    echo "        .step.done { background: #d4edda; border-left-color: #28a745; }\n";
    echo "        .step.error { background: #f8d7da; border-left-color: #dc3545; }\n";
    echo "        code { background: #f8f9fa; padding: 2px 6px; border-radius: 3px; font-family: 'Consolas', monospace; }\n";
    echo "        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 13px; }\n";
    echo "        pre .keyword { color: #66d9ef; }\n";
    echo "        pre .string { color: #a6e22e; }\n";
    echo "        pre .comment { color: #75715e; }\n";
    echo "        .config-box { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #dee2e6; }\n";
    echo "        .config-box h3 { margin-top: 0; color: #495057; }\n";
    echo "        .btn { display: inline-block; padding: 10px 25px; background: #004aad; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }\n";
    echo "        .btn:hover { background: #001242; }\n";
    echo "        .btn-secondary { background: #6c757d; }\n";
    echo "        .btn-secondary:hover { background: #545b62; }\n";
    echo "        table { width: 100%; border-collapse: collapse; margin: 15px 0; }\n";
    echo "        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6; }\n";
    echo "        th { background: #f8f9fa; color: #495057; }\n";
    echo "    </style>\n";
    echo "</head>\n";
    echo "<body>\n";
    echo "    <div class='container'>\n";
    echo "        <h1>🚀 Installation de la base de données Marelle</h1>\n";
} else {
    echo "========================================\n";
    echo "  Installation de la base de données Marelle\n";
    echo "========================================\n\n";
}

// Fonction pour afficher les messages
function log_message($message, $type = 'info') {
    global $is_cli;
    
    $prefix = match($type) {
        'success' => '✅',
        'error'   => '❌',
        'warning' => '⚠️',
        'info'    => 'ℹ️',
        'step'    => '📋',
        default   => '•'
    };
    
    if ($is_cli) {
        echo "$prefix $message\n";
    } else {
        $class = $type === 'step' ? 'step active' : $type;
        $display = $type === 'step' ? $message : "$prefix $message";
        echo "<div class='$class'>$display</div>\n";
    }
}

// Fonction pour afficher une étape terminée
function log_step_done($step_name) {
    global $is_cli;
    if ($is_cli) {
        echo "   └─ ✓ Terminé\n\n";
    }
}

// ============================================================
// VÉRIFICATION DE LA CONNEXION À MYSQL
// ============================================================

log_message("Connexion à MySQL...", 'step');
log_message("Serveur: {$db_config['host']}:{$db_config['port']}");
log_message("Base de données: {$db_config['dbname']}");
log_message("Utilisateur: {$db_config['username']}");

try {
    // Connexion sans base de données pour la créer si nécessaire
    $dsn = "mysql:host={$db_config['host']};port={$db_config['port']};charset={$db_config['charset']}";
    $pdo = new PDO($dsn, $db_config['username'], $db_config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    
    log_message("Connexion établie avec succès!", 'success');
} catch (PDOException $e) {
    log_message("Erreur de connexion: " . $e->getMessage(), 'error');
    log_message("\nVérifiez que:", 'warning');
    log_message("1. MySQL/MariaDB est en cours d'exécution", 'warning');
    log_message("2. Le nom d'utilisateur et le mot de passe sont corrects", 'warning');
    log_message("3. Le port {$db_config['port']} est le bon port", 'warning');
    exit(1);
}

echo $is_cli ? "\n" : "<br>";

// ============================================================
// CRÉATION DE LA BASE DE DONNÉES
// ============================================================

if ($install_options['create_database']) {
    log_message("Création de la base de données...", 'step');
    
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_config['dbname']}` 
                    CHARACTER SET {$db_config['charset']} 
                    COLLATE {$db_config['charset']}_unicode_ci");
        log_message("Base de données '{$db_config['dbname']}' créée ou existante", 'success');
    } catch (PDOException $e) {
        log_message("Erreur lors de la création: " . $e->getMessage(), 'error');
        exit(1);
    }
    
    // Sélectionner la base de données
    $pdo->exec("USE `{$db_config['dbname']}`");
    echo $is_cli ? "\n" : "<br>";
}

// ============================================================
// CRÉATION DES TABLES
// ============================================================

log_message("Création des tables...", 'step');

$tables = [];

// Table: users
$tables['users'] = "
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','ENSEIGNANT','ETUDIANT') NOT NULL,
    actif TINYINT(1) DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dernier_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: etudiants
$tables['etudiants'] = "
CREATE TABLE IF NOT EXISTS etudiants (
    id_etudiant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    matricule VARCHAR(50),
    niveau VARCHAR(50),
    filiere VARCHAR(100),
    date_inscription DATE DEFAULT CURDATE(),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_matricule (matricule)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: enseignants
$tables['enseignants'] = "
CREATE TABLE IF NOT EXISTS enseignants (
    id_enseignant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    specialite VARCHAR(100),
    grade VARCHAR(100),
    date_embauche DATE DEFAULT CURDATE(),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: cours
$tables['cours'] = "
CREATE TABLE IF NOT EXISTS cours (
    id_cours INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    id_enseignant INT,
    id_categorie INT,
    image VARCHAR(255),
    niveau VARCHAR(50) DEFAULT 'débutant',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('ACTIF','ARCHIVE','BROUILLON') DEFAULT 'ACTIF',
    FOREIGN KEY (id_enseignant) REFERENCES enseignants(id_enseignant) ON DELETE SET NULL,
    INDEX idx_titre (titre),
    INDEX idx_enseignant (id_enseignant),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: inscriptions
$tables['inscriptions'] = "
CREATE TABLE IF NOT EXISTS inscriptions (
    id_inscription INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT,
    id_cours INT,
    date_inscription DATE DEFAULT CURDATE(),
    statut ENUM('ACTIF','TERMINE','ABANDONNE') DEFAULT 'ACTIF',
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
    UNIQUE KEY unique_inscription (id_etudiant, id_cours),
    INDEX idx_etudiant (id_etudiant),
    INDEX idx_cours (id_cours)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: quiz
$tables['quiz'] = "
CREATE TABLE IF NOT EXISTS quiz (
    id_quiz INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150),
    description TEXT,
    id_cours INT,
    duree_minutes INT,
    date_debut DATETIME,
    date_fin DATETIME,
    melanger_questions TINYINT(1) DEFAULT 0,
    melanger_reponses TINYINT(1) DEFAULT 0,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
    INDEX idx_cours (id_cours),
    INDEX idx_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: questions
$tables['questions'] = "
CREATE TABLE IF NOT EXISTS questions (
    id_question INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    texte_question TEXT,
    type ENUM('QCM','VRAI_FAUX','TEXTE'),
    points INT DEFAULT 1,
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE,
    INDEX idx_quiz (id_quiz)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: reponses
$tables['reponses'] = "
CREATE TABLE IF NOT EXISTS reponses (
    id_reponse INT AUTO_INCREMENT PRIMARY KEY,
    id_question INT,
    texte_reponse TEXT,
    est_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (id_question) REFERENCES questions(id_question) ON DELETE CASCADE,
    INDEX idx_question (id_question)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: tentatives
$tables['tentatives'] = "
CREATE TABLE IF NOT EXISTS tentatives (
    id_tentative INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    id_etudiant INT,
    date_debut DATETIME,
    date_fin DATETIME,
    score_total DECIMAL(5,2),
    temps_total INT DEFAULT 0,
    ip_address VARCHAR(45),
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    INDEX idx_quiz (id_quiz),
    INDEX idx_etudiant (id_etudiant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: resultats
$tables['resultats'] = "
CREATE TABLE IF NOT EXISTS resultats (
    id_resultat INT AUTO_INCREMENT PRIMARY KEY,
    id_tentative INT UNIQUE,
    note DECIMAL(5,2),
    mention VARCHAR(50),
    statut ENUM('REUSSI','ECHEC'),
    FOREIGN KEY (id_tentative) REFERENCES tentatives(id_tentative) ON DELETE CASCADE,
    INDEX idx_tentative (id_tentative),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: remember_me_tokens
$tables['remember_me_tokens'] = "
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: login_attempts
$tables['login_attempts'] = "
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45),
    success TINYINT(1) DEFAULT 0,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: password_resets
$tables['password_resets'] = "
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: password_changes
$tables['password_changes'] = "
CREATE TABLE IF NOT EXISTS password_changes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_user_time (user_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: active_sessions
$tables['active_sessions'] = "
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: logs
$tables['logs'] = "
CREATE TABLE IF NOT EXISTS logs (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT,
    action VARCHAR(50),
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    date_log TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (id_user),
    INDEX idx_action (action),
    INDEX idx_date (date_log)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: notifications
$tables['notifications'] = "
CREATE TABLE IF NOT EXISTS notifications (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    message TEXT,
    type ENUM('info','success','warning','error') DEFAULT 'info',
    lu TINYINT(1) DEFAULT 0,
    lien VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    INDEX idx_user (id_user),
    INDEX idx_lu (lu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: activity_logs
$tables['activity_logs'] = "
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Table: system_settings
$tables['system_settings'] = "
CREATE TABLE IF NOT EXISTS system_settings (
    id_setting INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(100) UNIQUE NOT NULL,
    valeur TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

// Exécution de la création des tables
$created_tables = [];
$errors = [];

foreach ($tables as $table_name => $sql) {
    try {
        $pdo->exec($sql);
        $created_tables[] = $table_name;
        log_message("Table '$table_name' créée", 'info');
    } catch (PDOException $e) {
        $errors[] = "Erreur table '$table_name': " . $e->getMessage();
        log_message("Erreur table '$table_name': " . $e->getMessage(), 'error');
    }
}

log_message("Tables créées: " . count($created_tables) . "/" . count($tables), count($errors) > 0 ? 'warning' : 'success');
echo $is_cli ? "\n" : "<br>";

// ============================================================
// CRÉATION DES INDEX SUPPLÉMENTAIRES
// ============================================================

if ($install_options['create_indexes']) {
    log_message("Création des index...", 'step');
    
    $indexes = [
        "CREATE INDEX idx_users_role_email ON users(role, email)",
        "CREATE INDEX idx_inscriptions_date ON inscriptions(date_inscription)",
        "CREATE INDEX idx_quiz_dates_cours ON quiz(id_cours, date_debut, date_fin)",
        "CREATE INDEX idx_tentatives_dates ON tentatives(date_debut, date_fin)",
        "CREATE INDEX idx_resultats_note ON resultats(note)",
    ];
    
    foreach ($indexes as $index_sql) {
        try {
            $pdo->exec($index_sql);
        } catch (PDOException $e) {
            // Ignorer les erreurs d'index existants
        }
    }
    log_message("Index créés", 'success');
    echo $is_cli ? "\n" : "<br>";
}

// ============================================================
// CRÉATION DE L'ADMINISTRATEUR
// ============================================================

if ($install_options['create_admin']) {
    log_message("Création de l'administrateur...", 'step');
    
    // Vérifier si l'admin existe déjà
    $check_stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
    $check_stmt->execute([$admin_config['email']]);
    
    if ($check_stmt->fetch()) {
        log_message("L'administrateur existe déjà", 'warning');
    } else {
        $hashed_password = password_hash($admin_config['password'], PASSWORD_DEFAULT);
        
        $insert_stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'ADMIN')");
        $insert_stmt->execute([
            $admin_config['nom'],
            $admin_config['prenom'],
            $admin_config['email'],
            $hashed_password
        ]);
        
        log_message("Administrateur créé avec succès!", 'success');
        log_message("Email: " . $admin_config['email'], 'info');
        log_message("Mot de passe: " . $admin_config['password'], 'info');
        log_message("⚠️ Changez ce mot de passe après la première connexion!", 'warning');
    }
    echo $is_cli ? "\n" : "<br>";
}

// ============================================================
// CRÉATION DES COURS DE LANGUES
// ============================================================

if ($install_options['create_courses']) {
    log_message("Création des cours de langues...", 'step');
    
    $default_courses = [
        ['titre' => 'Anglais - Niveau Débutant', 'description' => 'Apprenez les bases de l\'anglais : alphabet, prononciation, vocabulaire de base et phrases courantes. Idéal pour les débutants complets.'],
        ['titre' => 'Anglais - Niveau Intermédiaire', 'description' => 'Perfectionnez votre anglais avec des conversations avancées, grammaire complexe et vocabulaire professionnel.'],
        ['titre' => 'Français - Niveau Débutant', 'description' => 'Découvrez la langue française : prononciation, grammaire de base, vocabulaire essentiel et expressions courantes.'],
        ['titre' => 'Français - Niveau Intermédiaire', 'description' => 'Améliorez votre maîtrise du français avec des textes littéraires, discussions avancées et expressions idiomatiques.'],
        ['titre' => 'Allemand - Niveau Débutant', 'description' => 'Initiez-vous à l\'allemand : alphabet, prononciation, déclinaisons de base et vocabulaire quotidien.'],
        ['titre' => 'Allemand - Niveau Intermédiaire', 'description' => 'Approfondissez votre allemand avec des structures grammaticales complexes et du vocabulaire spécialisé.'],
        ['titre' => 'Espagnol - Niveau Débutant', 'description' => 'Commencez votre apprentissage de l\'espagnol : prononciation, grammaire de base et vocabulaire essentiel.'],
        ['titre' => 'Espagnol - Niveau Intermédiaire', 'description' => 'Perfectionnez votre espagnol avec des conversations fluides, littérature et culture hispanophone.'],
        ['titre' => 'Chinois Mandarin - Niveau Débutant', 'description' => 'Découvrez le chinois mandarin : tons, caractères de base, pinyin et expressions courantes.'],
        ['titre' => 'Chinois Mandarin - Niveau Intermédiaire', 'description' => 'Progressez en chinois avec des caractères complexes, conversations avancées et culture chinoise.']
    ];
    
    $courses_created = 0;
    foreach ($default_courses as $course) {
        $check_stmt = $pdo->prepare("SELECT id_cours FROM cours WHERE titre = ?");
        $check_stmt->execute([$course['titre']]);
        
        if (!$check_stmt->fetch()) {
            $insert_stmt = $pdo->prepare("INSERT INTO cours (titre, description, statut) VALUES (?, ?, 'ACTIF')");
            $insert_stmt->execute([$course['titre'], $course['description']]);
            $courses_created++;
        }
    }
    
    log_message("Cours créés: $courses_created/" . count($default_courses), $courses_created > 0 ? 'success' : 'info');
    echo $is_cli ? "\n" : "<br>";
}

// ============================================================
// CRÉATION DES DONNÉES DE TEST
// ============================================================

if ($install_options['create_test_data']) {
    log_message("Création des données de test...", 'step');
    
    // Créer un enseignant de test
    $check_teacher = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
    $check_teacher->execute(['teacher@marelle.com']);
    
    if (!$check_teacher->fetch()) {
        $teacher_password = password_hash('Teacher123!', PASSWORD_DEFAULT);
        
        $pdo->prepare("INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'ENSEIGNANT')")
            ->execute(['Dupont', 'Marie', 'teacher@marelle.com', $teacher_password]);
        
        $teacher_id = $pdo->lastInsertId();
        
        $pdo->prepare("INSERT INTO enseignants (id_user, specialite, grade) VALUES (?, ?, ?)")
            ->execute([$teacher_id, 'Langues étrangères', 'Professeur certifié']);
        
        log_message("Enseignant de test créé (teacher@marelle.com / Teacher123!)", 'success');
    }
    
    // Créer un étudiant de test
    $check_student = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
    $check_student->execute(['student@marelle.com']);
    
    if (!$check_student->fetch()) {
        $student_password = password_hash('Student123!', PASSWORD_DEFAULT);
        
        $pdo->prepare("INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'ETUDIANT')")
            ->execute(['Martin', 'Jean', 'student@marelle.com', $student_password]);
        
        $student_id = $pdo->lastInsertId();
        
        $pdo->prepare("INSERT INTO etudiants (id_user, matricule, niveau, filiere) VALUES (?, ?, ?, ?)")
            ->execute([$student_id, 'ETU2026001', 'Débutant', 'Langues']);
        
        log_message("Étudiant de test créé (student@marelle.com / Student123!)", 'success');
    }
    
    // Créer un quiz de test
    $check_quiz = $pdo->prepare("SELECT id_quiz FROM quiz WHERE titre = ?");
    $check_quiz->execute(['Quiz de test - Alphabet anglais']);
    
    if (!$check_quiz->fetch()) {
        // Récupérer l'ID du cours d'anglais débutant
        $course_stmt = $pdo->prepare("SELECT id_cours FROM cours WHERE titre = ?");
        $course_stmt->execute(['Anglais - Niveau Débutant']);
        $course = $course_stmt->fetch();
        
        if ($course) {
            $pdo->prepare("INSERT INTO quiz (titre, description, id_cours, duree_minutes, date_debut, date_fin) VALUES (?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))")
                ->execute(['Quiz de test - Alphabet anglais', 'Testez vos connaissances sur l\'alphabet anglais', $course['id_cours'], 15]);
            
            $quiz_id = $pdo->lastInsertId();
            
            // Questions
            $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, 'QCM', 1)")
                ->execute([$quiz_id, 'Comment prononce-t-on la lettre "A" en anglais ?']);
            
            $q1_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES 
                ($q1_id, '[ei]', TRUE),
                ($q1_id, '[a]', FALSE),
                ($q1_id, '[æ]', FALSE),
                ($q1_id, '[ɑ]', FALSE)");
            
            $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, 'VRAI_FAUX', 1)")
                ->execute([$quiz_id, 'L\'anglais utilise l\'alphabet latin.']);
            
            $q2_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES 
                ($q2_id, 'Vrai', TRUE),
                ($q2_id, 'Faux', FALSE)");
            
            $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, 'QCM', 1)")
                ->execute([$quiz_id, 'Combien de lettres compte l\'alphabet anglais ?']);
            
            $q3_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES 
                ($q3_id, '24', FALSE),
                ($q3_id, '26', TRUE),
                ($q3_id, '28', FALSE),
                ($q3_id, '30', FALSE)");
            
            log_message("Quiz de test créé avec 3 questions", 'success');
        }
    }
    
    echo $is_cli ? "\n" : "<br>";
}

// ============================================================
// PARAMÈTRES SYSTÈME
// ============================================================

log_message("Configuration des paramètres système...", 'step');

$system_settings = [
    ['cle' => 'site_name', 'valeur' => 'Marelle', 'description' => 'Nom du site'],
    ['cle' => 'session_timeout', 'valeur' => '1800', 'description' => 'Timeout de session en secondes'],
    ['cle' => 'max_login_attempts', 'valeur' => '5', 'description' => 'Nombre maximum de tentatives de connexion'],
    ['cle' => 'maintenance_mode', 'valeur' => '0', 'description' => 'Mode maintenance (0 = actif, 1 = maintenance)'],
    ['cle' => 'inscription_ouverte', 'valeur' => '1', 'description' => 'Permettre les nouvelles inscriptions'],
    ['cle' => 'version', 'valeur' => '3.0.0', 'description' => 'Version de l\'application']
];

foreach ($system_settings as $setting) {
    $check = $pdo->prepare("SELECT id_setting FROM system_settings WHERE cle = ?");
    $check->execute([$setting['cle']]);
    
    if (!$check->fetch()) {
        $pdo->prepare("INSERT INTO system_settings (cle, valeur, description) VALUES (?, ?, ?)")
            ->execute([$setting['cle'], $setting['valeur'], $setting['description']]);
    }
}

log_message("Paramètres système configurés", 'success');
echo $is_cli ? "\n" : "<br>";

// ============================================================
// CRÉATION DES VUES
// ============================================================

if ($install_options['create_views']) {
    log_message("Création des vues SQL...", 'step');
    
    $views = [
        'v_statistiques_globales' => "
        CREATE OR REPLACE VIEW v_statistiques_globales AS
        SELECT 
            (SELECT COUNT(*) FROM users) as total_users,
            (SELECT COUNT(*) FROM users WHERE role = 'ETUDIANT') as total_etudiants,
            (SELECT COUNT(*) FROM users WHERE role = 'ENSEIGNANT') as total_enseignants,
            (SELECT COUNT(*) FROM users WHERE role = 'ADMIN') as total_admins,
            (SELECT COUNT(*) FROM cours) as total_cours,
            (SELECT COUNT(*) FROM quiz) as total_quiz,
            (SELECT COUNT(*) FROM inscriptions) as total_inscriptions
        ",
        'v_cours_details' => "
        CREATE OR REPLACE VIEW v_cours_details AS
        SELECT 
            c.id_cours,
            c.titre,
            c.description,
            c.niveau,
            c.statut,
            c.date_creation,
            CONCAT(u.prenom, ' ', u.nom) as enseignant_nom,
            COUNT(DISTINCT i.id_etudiant) as nb_inscrits,
            COUNT(DISTINCT q.id_quiz) as nb_quiz
        FROM cours c
        LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
        LEFT JOIN users u ON e.id_user = u.id_user
        LEFT JOIN inscriptions i ON c.id_cours = i.id_cours
        LEFT JOIN quiz q ON c.id_cours = q.id_cours
        GROUP BY c.id_cours
        ",
        'v_resultats_detailles' => "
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
        JOIN users u ON e.id_user = u.id_user
        "
    ];
    
    foreach ($views as $view_name => $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Ignorer les erreurs de vue existante
        }
    }
    
    log_message("Vues SQL créées", 'success');
    echo $is_cli ? "\n" : "<br>";
}

// ============================================================
// RÉSUMÉ DE L'INSTALLATION
// ============================================================

log_message("=== RÉSUMÉ DE L'INSTALLATION ===", 'step');
log_message("Base de données: {$db_config['dbname']}", 'info');
log_message("Tables créées: " . count($created_tables), 'success');
log_message("Administrateur: {$admin_config['email']}", 'info');

echo $is_cli ? "\n" : "<br>";
log_message("🎉 Installation terminée avec succès!", 'success');
log_message("Vous pouvez maintenant accéder à l'application!", 'info');

// Mode web - affichage supplémentaire
if (!$is_cli) {
    echo "\n<div class='info'>\n";
    echo "    <h3>📝 Comptes créés:</h3>\n";
    echo "    <table>\n";
    echo "        <tr><th>Rôle</th><th>Email</th><th>Mot de passe</th></tr>\n";
    echo "        <tr><td>Administrateur</td><td>admin@marelle.com</td><td>Admin123!</td></tr>\n";
    echo "        <tr><td>Enseignant</td><td>teacher@marelle.com</td><td>Teacher123!</td></tr>\n";
    echo "        <tr><td>Étudiant</td><td>student@marelle.com</td><td>Student123!</td></tr>\n";
    echo "    </table>\n";
    echo "    <p><em>⚠️ Changez ces mots de passe après la première connexion!</em></p>\n";
    echo "</div>\n";
    
    echo "\n<h2>🚀 Étapes suivantes</h2>\n";
    echo "<div class='step'>1. <a href='index.php'>Accéder à la page d'accueil</a></div>\n";
    echo "<div class='step'>2. <a href='login_alt.php'>Se connecter</a></div>\n";
    echo "<div class='step'>3. Explorer le tableau de bord administrateur</div>\n";
    
    echo "\n<h2>⚙️ Configuration</h2>\n";
    echo "<div class='config-box'>\n";
    echo "    <h3>Connexion à la base de données</h3>\n";
    echo "    <p>Si la connexion échoue, vérifiez les paramètres dans <code>setup_database.php</code>:</p>\n";
    echo "    <pre>\n\$db_config = [
    'host'     => 'localhost',
    'port'     => '3306',
    'dbname'   => 'marelle',
    'username' => 'root',
    'password' => ''  // Mettre votre mot de passe MySQL
];</pre>\n";
    echo "    <p>Vous pouvez également modifier <code>backend/bd.php</code> pour utiliser la base de données:</p>\n";
    echo "    <pre>\n// Pour utiliser la base 'marelle':
\$dbname = 'marelle';

// Pour utiliser la base 'educator_platform':
\$dbname = 'educator_platform';</pre>\n";
    echo "</div>\n";
    
    echo "    </div>\n";
    echo "</body>\n";
    echo "</html>\n";
} else {
    echo "\n";
    echo "========================================\n";
    echo "  Comptes créés:\n";
    echo "========================================\n";
    echo "  Administrateur: admin@marelle.com / Admin123!\n";
    echo "  Enseignant:      teacher@marelle.com / Teacher123!\n";
    echo "  Étudiant:        student@marelle.com / Student123!\n";
    echo "========================================\n";
    echo "\n⚠️  Changez ces mots de passe après la première connexion!\n";
    echo "\nPour modifier la connexion à la base de données, éditez le fichier setup_database.php\n";
}
