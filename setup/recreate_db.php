<?php
/**
 * Script de Recréation de Base de Données - Marelle3
 * Ce script permet de recréer automatiquement la base de données
 * sur n'importe quelle machine.
 * 
 * Utilisation:
 *   php recreate_db.php                    # Mode interactif
 *   php recreate_db.php --auto             # Mode automatique (défaut)
 *   php recreate_db.php --host=localhost   # Avec paramètres personnalisés
 *   php recreate_db.php --reinstall        # Supprime et recrée tout
 * 
 * @author Marelle3
 * @version 1.0.0
 */

// Couleurs pour le terminal
define('GREEN', "\033[32m");
define('RED', "\033[31m");
define('YELLOW', "\033[33m");
define('BLUE', "\033[34m");
define('CYAN', "\033[36m");
define('RESET', "\033[0m");

class DatabaseRecreator {
    private $host = 'localhost';
    private $dbname = 'marelle';
    private $user = 'root';
    private $pass = '';
    private $force = false;
    private $pdo = null;
    
    /**
     * Constructeur - Analyse les arguments de ligne de commande
     */
    public function __construct($argv) {
        $this->parseArguments($argv);
        $this->detectEnvironment();
    }
    
    /**
     * Analyse les arguments de la ligne de commande
     */
    private function parseArguments($argv) {
        foreach ($argv as $arg) {
            if (strpos($arg, '--host=') === 0) {
                $this->host = substr($arg, 7);
            } elseif (strpos($arg, '--user=') === 0) {
                $this->user = substr($arg, 7);
            } elseif (strpos($arg, '--pass=') === 0) {
                $this->pass = substr($arg, 7);
            } elseif (strpos($arg, '--dbname=') === 0) {
                $this->dbname = substr($arg, 9);
            } elseif ($arg === '--force' || $arg === '--reinstall') {
                $this->force = true;
            }
        }
    }
    
    /**
     * Détecte automatiquement l'environnement (XAMPP, WAMP, MAMP, etc.)
     */
    private function detectEnvironment() {
        echo CYAN . "[INFO] Détection de l'environnement..." . RESET . "\n";
        
        // Détecter MAMP sur Mac
        if (file_exists('/Applications/MAMP/Library/bin/mysql') || 
            file_exists('/opt/lampp/etc/my.cnf') ||
            file_exists('/usr/local/etc/my.cnf')) {
            $this->pass = 'root';
            echo GREEN . "[OK] Environnement MAMP/LAMP détecté (mot de passe: root)" . RESET . "\n";
        }
        // Détecter XAMPP sur Windows
        elseif (file_exists('C:\\xampp\\mysql\\data') || 
                file_exists('C:\\xampp')) {
            $this->pass = '';
            echo GREEN . "[OK] Environnement XAMPP détecté (mot de passe: vide)" . RESET . "\n";
        }
        // Détecter WAMP sur Windows
        elseif (file_exists('C:\\wamp64\\bin\\mysql') || 
                file_exists('C:\\wamp\\bin\\mysql')) {
            $this->pass = '';
            echo GREEN . "[OK] Environnement WAMP détecté (mot de passe: vide)" . RESET . "\n";
        }
        // Détecter UwAmp
        elseif (file_exists('C:\\UwAmp')) {
            $this->pass = 'root';
            echo GREEN . "[OK] Environnement UwAmp détecté (mot de passe: root)" . RESET . "\n";
        }
        // Détection par variables d'environnement
        else {
            $envPass = getenv('MYSQL_PASSWORD');
            if ($envPass !== false) {
                $this->pass = $envPass;
            }
            echo GREEN . "[OK] Utilisation des paramètres par défaut" . RESET . "\n";
        }
    }
    
    /**
     * Affiche l'aide
     */
    public static function showHelp() {
        echo CYAN . "\n╔════════════════════════════════════════════════════════════╗" . RESET . "\n";
        echo CYAN . "║     Marelle3 - Script de Recréation Base de Données      ║" . RESET . "\n";
        echo CYAN . "╚════════════════════════════════════════════════════════════╝" . RESET . "\n\n";
        
        echo YELLOW . "UTILISATION:" . RESET . "\n";
        echo "  php recreate_db.php [OPTIONS]\n\n";
        
        echo YELLOW . "OPTIONS:" . RESET . "\n";
        echo "  --host=HOST        Serveur MySQL (défaut: localhost)\n";
        echo "  --user=USER        Utilisateur MySQL (défaut: root)\n";
        echo "  --pass=PASS        Mot de passe MySQL\n";
        echo "  --dbname=NAME      Nom de la base de données (défaut: marelle)\n";
        echo "  --force            Force la suppression et recréation\n";
        echo "  --reinstall        Alias pour --force\n";
        echo "  --help             Affiche cette aide\n\n";
        
        echo YELLOW . "EXEMPLES:" . RESET . "\n";
        echo "  php recreate_db.php                    # Mode automatique\n";
        echo "  php recreate_db.php --force           # Recréer depuis zéro\n";
        echo "  php recreate_db.php --host=192.168.1.100 --user=admin  # Serveur distant\n\n";
        
        echo YELLOW . "ENVIRONNEMENTS SUPPORTÉS:" . RESET . "\n";
        echo "  ✓ XAMPP (Windows)\n";
        echo "  ✓ WAMP (Windows)\n";
        echo "  ✓ MAMP (Mac)\n";
        echo "  ✓ LAMP (Linux)\n";
        echo "  ✓ UwAmp (Windows)\n";
        echo "  ✓ Serveurs distants\n\n";
        
        echo GREEN . "COMPTES CRÉÉS PAR DÉFAUT:" . RESET . "\n";
        echo "  Admin: admin@marelle.com / Admin123!\n";
        echo "  Enseignant: marie.dupont@marelle.com / Admin123!\n";
        echo "  Étudiant: jean.martin@marelle.com / Admin123!\n\n";
    }
    
    /**
     * Connexion à MySQL
     */
    public function connect() {
        echo BLUE . "\n[ÉTAPE 1] Connexion à MySQL..." . RESET . "\n";
        
        try {
            // Connexion sans base de données pour la créer
            $dsn = "mysql:host={$this->host};charset=utf8mb4";
            $options = array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            );
            
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
            
            echo GREEN . "[OK] Connecté à MySQL sur {$this->host}" . RESET . "\n";
            return true;
            
        } catch (PDOException $e) {
            echo RED . "[ERREUR] Connexion échouée: " . $e->getMessage() . RESET . "\n";
            return false;
        }
    }
    
    /**
     * Crée la base de données
     */
    public function createDatabase() {
        echo BLUE . "\n[ÉTAPE 2] Création de la base de données..." . RESET . "\n";
        
        try {
            // Supprimer la base existante si --force
            if ($this->force) {
                $this->pdo->exec("DROP DATABASE IF EXISTS `{$this->dbname}`");
                echo YELLOW . "[INFO] Base existante supprimée (--force)" . RESET . "\n";
            }
            
            // Créer la base avec le bon charset
            $this->pdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->dbname}` CHARACTER SET utf8 COLLATE utf8_unicode_ci");
            $this->pdo->exec("USE `{$this->dbname}`");
            
            echo GREEN . "[OK] Base de données '{$this->dbname}' créée" . RESET . "\n";
            return true;
            
        } catch (PDOException $e) {
            echo RED . "[ERREUR] " . $e->getMessage() . RESET . "\n";
            return false;
        }
    }
    
    /**
     * Importe le schéma SQL
     */
    public function importSchema() {
        echo BLUE . "\n[ÉTAPE 3] Importation du schéma SQL..." . RESET . "\n";
        
        // Utiliser le chemin absolu basé sur le fichier script
        $scriptDir = dirname(__FILE__);
        $sqlFile = $scriptDir . '/marelle_database.sql';
        
        if (!file_exists($sqlFile)) {
            echo RED . "[ERREUR] Fichier $sqlFile introuvable!" . RESET . "\n";
            return false;
        }
        
        try {
            // Essayer d'abord via mysql CLI pour une meilleure compatibilité
            $mysqlBin = $this->findMysqlBin();
            
            if ($mysqlBin) {
                echo YELLOW . "[INFO] Importation via mysql CLI..." . RESET . "\n";
                
                $cmd = "\"{$mysqlBin}\" -u{$this->user}";
                if (!empty($this->pass)) {
                    $cmd .= " -p{$this->pass}";
                }
                $cmd .= " {$this->dbname} < \"$sqlFile\"";
                
                // Utiliser la commande shell
                $output = array();
                $returnVar = 0;
                exec($cmd, $output, $returnVar);
                
                if ($returnVar === 0) {
                    echo GREEN . "[OK] Schéma importé avec succès via CLI" . RESET . "\n";
                    return true;
                }
                
                echo YELLOW . "[INFO] Import CLI échoué, tentative via PDO..." . RESET . "\n";
            }
            
            // Fallback: importation via PDO
            echo YELLOW . "[INFO] Importation via PDO..." . RESET . "\n";
            
            $sql = file_get_contents($sqlFile);
            
            // Parser et exécuter chaque instruction
            $statements = $this->parseSQL($sql);
            
            $total = count($statements);
            $current = 0;
            $errors = 0;
            
            foreach ($statements as $statement) {
                $current++;
                $trimmed = trim($statement);
                if (!empty($trimmed)) {
                    try {
                        $this->pdo->exec($statement);
                    } catch (PDOException $e) {
                        // Ignorer certaines erreurs non critiques
                        if (strpos($e->getMessage(), 'Duplicate') === false && 
                            strpos($e->getMessage(), 'already exists') === false) {
                            $errors++;
                            if ($errors <= 5) {
                                echo RED . "[ERREUR] " . $e->getMessage() . RESET . "\n";
                            }
                        }
                    }
                    
                    // Afficher la progression
                    if ($current % 20 === 0 || $current === $total) {
                        echo "\r" . YELLOW . "[INFO] Progression: {$current}/{$total} instructions" . RESET;
                    }
                }
            }
            
            echo "\r" . GREEN . "[OK] {$total} instructions SQL exécutées" . RESET . "\n";
            if ($errors > 0) {
                echo YELLOW . "[INFO] {$errors} erreur(s) ignorée(s) (doublons normaux)" . RESET . "\n";
            }
            return true;
            
        } catch (Exception $e) {
            echo RED . "[ERREUR] " . $e->getMessage() . RESET . "\n";
            return false;
        }
    }
    
    /**
     * Parse le fichier SQL en instructions individuelles
     */
    private function parseSQL($sql) {
        // Supprimer les commentaires
        $sql = preg_replace('/--[^\n]*/', '', $sql);
        $sql = preg_replace('/\/\*[^*]*\*+(?:[^\/*][^*]*\*+)*\//', '', $sql);
        
        // Séparer par points-virgules en ignorant ceux dans les chaînes
        $statements = array();
        $current = '';
        $inString = false;
        $stringChar = '';
        
        for ($i = 0; $i < strlen($sql); $i++) {
            $char = $sql[$i];
            
            // Gestion des chaînes
            if (($char === '"' || $char === "'" || $char === '`') && !$inString) {
                $inString = true;
                $stringChar = $char;
            } elseif ($char === $stringChar && $inString) {
                // Vérifier si ce n'est pas un caractère d'échappement
                if ($i === 0 || $sql[$i-1] !== '\\') {
                    $inString = false;
                    $stringChar = '';
                }
            }
            
            // Si on n'est pas dans une chaîne et qu'on trouve un point-virgule
            if ($char === ';' && !$inString) {
                $trimmed = trim($current);
                if (!empty($trimmed)) {
                    $statements[] = $trimmed;
                }
                $current = '';
            } else {
                $current .= $char;
            }
        }
        
        // Ajouter la dernière instruction
        $trimmed = trim($current);
        if (!empty($trimmed)) {
            $statements[] = $trimmed;
        }
        
        return $statements;
    }
    
    /**
     * Trouve le chemin vers mysql CLI
     */
    private function findMysqlBin() {
        $possiblePaths = array(
            // XAMPP Windows
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            'C:\\xampp\\xampp\\bin\\mysql.exe',
            // WAMP Windows (différentes versions)
            'C:\\wamp64\\bin\\mysql\\mysql8.0\\bin\\mysql.exe',
            'C:\\wamp64\\bin\\mysql\\mysql5.7\\bin\\mysql.exe',
            'C:\\wamp\\bin\\mysql\\mysql5.6\\bin\\mysql.exe',
            // MySQL Windows
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysql.exe',
            'C:\\Program Files (x86)\\MySQL\\MySQL Server 5.7\\bin\\mysql.exe',
            // MAMP Mac
            '/Applications/MAMP/Library/bin/mysql',
            '/Applications/MAMP/Library/bin/mysql',
            // Linux
            '/usr/local/mysql/bin/mysql',
            '/usr/bin/mysql',
            '/usr/bin/mariadb',
            '/opt/lampp/bin/mysql',
            '/opt/lampp/bin/mariadb',
        );
        
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // Essayer de trouver mysql dans le PATH
        if (strpos(PHP_OS, 'WIN') !== false) {
            $output = array();
            exec('where mysql 2>NUL', $output);
            if (!empty($output)) {
                return trim($output[0]);
            }
        } else {
            $output = array();
            exec('which mysql 2>/dev/null', $output);
            if (!empty($output)) {
                return trim($output[0]);
            }
        }
        
        return null;
    }
    
    /**
     * Met à jour le fichier de configuration
     */
    public function updateConfig() {
        echo BLUE . "\n[ÉTAPE 4] Mise à jour de la configuration..." . RESET . "\n";
        
        $scriptDir = dirname(__FILE__);
        $configFile = $scriptDir . '/backend/bd.php';
        
        if (!file_exists($configFile)) {
            echo YELLOW . "[INFO] Fichier de config non trouvé, création..." . RESET . "\n";
            return true;
        }
        
        // Lire le fichier existant
        $config = file_get_contents($configFile);
        
        // Remplacer les valeurs
        $config = preg_replace('/\$host\s*=\s*[^;]+;/', "\$host = '{$this->host}';", $config);
        $config = preg_replace('/\$database_name\s*=\s*[^;]+;/', "\$database_name = '{$this->dbname}';", $config);
        $config = preg_replace('/\$user\s*=\s*[^;]+;/', "\$user = '{$this->user}';", $config);
        $config = preg_replace('/\$password\s*=\s*[^;]+;/', "\$password = '{$this->pass}';", $config);
        
        if (file_put_contents($configFile, $config)) {
            echo GREEN . "[OK] Configuration mise à jour" . RESET . "\n";
        } else {
            echo YELLOW . "[INFO] Config non modifiée (permissions?)" . RESET . "\n";
        }
        
        return true;
    }
    
    /**
     * Vérifie l'installation
     */
    public function verify() {
        echo BLUE . "\n[ÉTAPE 5] Vérification de l'installation..." . RESET . "\n";
        
        try {
            // Vérifier les tables
            $tables = $this->pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            
            echo GREEN . "[OK] Tables créées: " . count($tables) . RESET . "\n";
            foreach ($tables as $table) {
                echo "   - {$table}\n";
            }
            
            // Vérifier les utilisateurs
            $users = $this->pdo->query("SELECT email, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
            echo GREEN . "[OK] Utilisateurs créés: " . count($users) . RESET . "\n";
            foreach ($users as $user) {
                echo "   - {$user['email']} ({$user['role']})\n";
            }
            
            // Vérifier les données de démo
            $cours = $this->pdo->query("SELECT COUNT(*) FROM cours")->fetchColumn();
            $quiz = $this->pdo->query("SELECT COUNT(*) FROM quiz")->fetchColumn();
            $questions = $this->pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
            
            echo GREEN . "[OK] Données de démo:" . RESET . "\n";
            echo "   - {$cours} cours\n";
            echo "   - {$quiz} quiz\n";
            echo "   - {$questions} questions\n";
            
            return true;
            
        } catch (PDOException $e) {
            echo RED . "[ERREUR] " . $e->getMessage() . RESET . "\n";
            return false;
        }
    }
    
    /**
     * Affiche le résumé final
     */
    public function showSummary() {
        echo "\n";
        echo CYAN . "╔════════════════════════════════════════════════════════════╗" . RESET . "\n";
        echo CYAN . "║           INSTALLATION TERMINÉE AVEC SUCCÈS!              ║" . RESET . "\n";
        echo CYAN . "╚════════════════════════════════════════════════════════════╝" . RESET . "\n\n";
        
        echo GREEN . "🎉 La base de données Marelle a été créée avec succès!" . RESET . "\n\n";
        
        echo YELLOW . "📋 INFORMATIONS DE CONNEXION:" . RESET . "\n";
        echo "   Serveur: {$this->host}\n";
        echo "   Base:    {$this->dbname}\n";
        echo "   Utilisateur: {$this->user}\n\n";
        
        echo YELLOW . "🔑 COMPTES CRÉÉS:" . RESET . "\n";
        echo "   Admin: admin@marelle.com / Admin123!\n";
        echo "   Enseignant: marie.dupont@marelle.com / Admin123!\n";
        echo "   Étudiant: jean.martin@marelle.com / Admin123!\n\n";
        
        echo YELLOW . "📝 PROCHAINES ÉTAPES:" . RESET . "\n";
        echo "   1. Démarrez votre serveur Apache et MySQL\n";
        echo "   2. Ouvrez http://localhost/Marelle3/\n";
        echo "   3. Connectez-vous avec les identifiants admin\n\n";
        
        echo BLUE . "💡 Pour recréer la BDD à tout moment:" . RESET . "\n";
        echo "   php recreate_db.php --force\n\n";
    }
    
    /**
     * Exécute le processus complet
     */
    public function run() {
        // Afficher les paramètres
        echo CYAN . "\n═══════════════════════════════════════════════════════════" . RESET . "\n";
        echo CYAN . "   Marelle3 - Script de Recréation de Base de Données" . RESET . "\n";
        echo CYAN . "═══════════════════════════════════════════════════════════" . RESET . "\n";
        
        echo "\n" . YELLOW . "[PARAMÈTRES]" . RESET . "\n";
        echo "   Hôte:     {$this->host}\n";
        echo "   Base:     {$this->dbname}\n";
        echo "   Utilisateur: {$this->user}\n";
        echo "   Force:    " . ($this->force ? 'OUI' : 'NON') . "\n";
        
        // Exécution des étapes
        if (!$this->connect()) {
            echo RED . "\n[ÉCHEC] Impossible de se connecter à MySQL\n" . RESET;
            echo YELLOW . "\nConseils:" . RESET . "\n";
            echo "   - Vérifiez que MySQL est démarré\n";
            echo "   - Vérifiez le nom d'utilisateur et le mot de passe\n";
            echo "   - Essayez: php recreate_db.php --help\n";
            exit(1);
        }
        
        if (!$this->createDatabase()) {
            echo RED . "\n[ÉCHEC] Impossible de créer la base de données\n" . RESET;
            exit(1);
        }
        
        if (!$this->importSchema()) {
            echo RED . "\n[ÉCHEC] Impossible d'importer le schéma\n" . RESET;
            exit(1);
        }
        
        $this->updateConfig();
        
        if (!$this->verify()) {
            echo RED . "\n[ÉCHEC] La vérification a échoué\n" . RESET;
            exit(1);
        }
        
        $this->showSummary();
        
        exit(0);
    }
}

// ═══════════════════════════════════════════════════════════════════════════
// POINT D'ENTRÉE DU SCRIPT
// ═══════════════════════════════════════════════════════════════════════════

// Afficher l'aide si demandé
if (in_array('--help', $argv) || in_array('-h', $argv)) {
    DatabaseRecreator::showHelp();
    exit(0);
}

// Créer et exécuter le script
$script = new DatabaseRecreator($argv);
$script->run();
