<?php
/**
 * Classe Auth - Système d'authentification avancé pour Marelle
 * Améliorations: Password reset, Remember me tokenisé, Lockout, Gestion de sessions multiples
 */

require_once __DIR__ . '/session.php';

// Racine du projet (dossier parent de /includes)
defined('APP_ROOT') or define('APP_ROOT', dirname(__DIR__));

class Auth {
    // ============================================
    // CONSTANTES DE CONFIGURATION
    // ============================================
    
    const SESSION_TIMEOUT = 1800; // 30 minutes
    const REMEMBER_ME_DAYS = 30;
    const MAX_LOGIN_ATTEMPTS = 5;
    const CSRF_TOKEN_LENGTH = 32;
    
    // ============================================
    // PROPRIÉTÉS STATIQUES
    // ============================================
    
    private static $pdo = null;
    
    // ============================================
    // INITIALISATION
    // ============================================
    
    /**
     * Initialise la connexion à la base de données
     */
    public static function init($pdo) {
        self::$pdo = $pdo;
    }

    /**
     * Préfixe relatif ('../') si le script courant est dans un sous-dossier,
     * afin d'atteindre la racine du projet.
     */
    private static function prefix() {
        $scriptDir = dirname(realpath($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
        return ($scriptDir === APP_ROOT) ? '' : '../';
    }

    /**
     * URL de connexion (login.php dans le dossier auth/).
     */
    public static function loginUrl() {
        return self::prefix() . 'auth/login.php';
    }
    
    // ============================================
    // VÉRIFICATION DE L'AUTHENTIFICATION
    // ============================================
    
    /**
     * Vérifie si l'utilisateur est connecté
     */
    public static function check() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Vérifier la présence du flag d'authentification
        if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
            return false;
        }
        
        // Vérifier la cohérence de la session
        if (!self::verifySessionIntegrity()) {
            return false;
        }
        
        // Vérifier le timeout d'inactivité
        self::checkActivity();
        
        return true;
    }
    
    /**
     * Vérifie si l'utilisateur a le rôle requis
     */
    public static function checkRole($allowed_roles) {
        if (!self::check()) {
            return false;
        }
        
        // Convertir en tableau si chaîne unique
        if (!is_array($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }
        
        $user_role = strtolower($_SESSION['user_role'] ?? '');
        
        return in_array($user_role, array_map('strtolower', $allowed_roles));
    }
    
    // ============================================
    // GESTION DES REDIRECTIONS
    // ============================================
    
    /**
     * Redirige vers le login si non authentifié
     */
    public static function requireAuth($redirect = null) {
        if (!self::check()) {
            $redirect = $redirect ?? $_SERVER['REQUEST_URI'];
            self::redirect(self::loginUrl() . '?redirect=' . urlencode($redirect));
        }
    }
    
    /**
     * Redirige vers le dashboard approprié selon le rôle
     */
    public static function requireRole($allowed_roles) {
        self::requireAuth();
        
        if (!self::checkRole($allowed_roles)) {
            self::redirectByRole();
        }
    }
    
    /**
     * Redirection personnalisée
     */
    public static function redirect($url) {
        // Nettoyer l'URL pour éviter les injections
        $url = filter_var($url, FILTER_SANITIZE_URL);
        
        // Vérifier que l'URL est relative ou interne
        if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
            // Pour les URLs absolues, vérifier qu'elles sont sur le même domaine
            $host = $_SERVER['HTTP_HOST'] ?? '';
            if (strpos($url, $host) === false) {
                $url = self::loginUrl();
            }
        }
        
        header('Location: ' . $url);
        exit();
    }
    
    /**
     * Redirection selon le rôle utilisateur
     */
    public static function redirectByRole($customUrl = null) {
        // Si une URL personnalisée est fournie, essayer de l'utiliser
        if ($customUrl !== null && self::check()) {
            $customUrl = filter_var($customUrl, FILTER_SANITIZE_URL);
            // Vérifier que l'URL est valide et sécurisée
            if (!empty($customUrl) && strpos($customUrl, 'http') !== 0) {
                self::redirect($customUrl);
                return;
            }
        }
        
        if (!self::check()) {
            self::redirect(self::loginUrl());
        }

        $role = strtolower($_SESSION['user_role'] ?? 'student');

        // Déterminer le préfixe selon la position du script
        $prefix = self::prefix();

        $routes = [
            'student' => $prefix . 'student/Home_student.php',
            'teacher' => $prefix . 'teacher/Home_prof.php',
            'admin'   => $prefix . 'admin/Home_admin.php'
        ];
        
        if (isset($routes[$role])) {
            self::redirect($routes[$role]);
        } else {
            // Journaliser le rôle inconnu pour le débogage
            error_log('Rôle inconnu dans redirectByRole: ' . ($_SESSION['user_role'] ?? 'non défini'));
            self::redirect(self::loginUrl());
        }
    }
    
    /**
     * Retourne l'URL du dashboard selon le rôle
     */
    public static function getDashboardUrl() {
        if (!self::check()) {
            return 'login_alt.php';
        }
        
        $role = strtolower($_SESSION['user_role'] ?? 'student');

        // Déterminer le préfixe selon la position du script
        $prefix = self::prefix();

        // URLs selon la structure du projet
        $routes = [
            'student' => $prefix . 'student/Home_student.php',
            'teacher' => $prefix . 'teacher/Home_prof.php',
            'admin'   => $prefix . 'admin/Home_admin.php'
        ];

        return $routes[$role] ?? self::loginUrl();
    }
    
    /**
     * Retourne le chemin absolu du dashboard selon le rôle
     */
    public static function getDashboardPath() {
        if (!self::check()) {
            return __DIR__ . '/login_alt.php';
        }
        
        $role = strtolower($_SESSION['user_role'] ?? 'student');
        
        $routes = [
            'student' => __DIR__ . '/../student/Home_student.php',
            'teacher' => __DIR__ . '/../teacher/Home_prof.php',
            'admin'   => __DIR__ . '/../admin/Home_admin.php'
        ];
        
        $path = $routes[$role] ?? __DIR__ . '/../auth/login.php';
        
        // Vérifier que le fichier existe
        if (!file_exists($path)) {
            error_log('Fichier de dashboard non trouvé: ' . $path);
            return __DIR__ . '/login_alt.php';
        }
        
        return $path;
    }
    
    // ============================================
    // CONNEXION SÉCURISÉE
    // ============================================
    
    /**
     * Connecte un utilisateur avec toutes les vérifications de sécurité
     */
    public static function login($user_id, $name, $email, $role, $remember = false) {
        // Régénérer l'ID de session pour prévenir la fixation d'ID
        session_regenerate_id(true);
        
        // Données de session principales
        $_SESSION['auth'] = true;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = $role;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        
        // Générer un token CSRF
        $_SESSION['csrf_token'] = self::generateCSRFToken();
        
        // Générer un token de session unique
        $_SESSION['session_token'] = bin2hex(random_bytes(32));
        
        // Enregistrer l'adresse IP et User Agent
        $_SESSION['ip_address'] = self::getClientIP();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Créer un token "Remember Me" si demandé
        if ($remember) {
            self::createRememberMeToken($user_id);
        }
        
        // Enregistrer la tentative de connexion réussie
        self::recordLoginAttempt($email, true);
        
        // Redirection automatique vers le dashboard approprié
        self::redirectByRole();
    }
    
    /**
     * Tente de connecter un utilisateur avec email et mot de passe
     */
    public static function attempt($email, $password, $remember = false) {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email et mot de passe requis'];
        }
        
        // Vérifier si le compte est verrouillé
        if (self::isAccountLocked($email)) {
            return ['success' => false, 'message' => 'Compte temporairement verrouillé. Veuillez réessayer dans 15 minutes.'];
        }
        
        try {
            // Recherche de l'utilisateur par email
            $stmt = self::$pdo->prepare("SELECT id_user, nom, prenom, email, mot_de_passe, role, actif FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Vérifier que l'utilisateur existe
            if (!$user) {
                self::recordLoginAttempt($email, false);
                return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
            }
            
            // Vérifier si le compte est actif
            if (isset($user['actif']) && $user['actif'] == 0) {
                return ['success' => false, 'message' => 'Votre compte a été désactivé. Veuillez contacter l\'administrateur.'];
            }
            
            // Vérifier le mot de passe
            if (!password_verify($password, $user['mot_de_passe'])) {
                self::recordLoginAttempt($email, false);
                return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
            }
            
            // Vérifier si le mot de passe doit être rehaché
            if (password_needs_rehash($user['mot_de_passe'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = self::$pdo->prepare("UPDATE users SET mot_de_passe = ? WHERE id_user = ?");
                $stmt->execute([$newHash, $user['id_user']]);
            }
            
            // Construire le nom complet
            $full_name = trim($user['prenom'] . ' ' . $user['nom']);
            
            // Convertir le rôle
            $role_map = [
                'ADMIN' => 'admin',
                'ENSEIGNANT' => 'teacher',
                'ETUDIANT' => 'student'
            ];
            $app_role = $role_map[$user['role']] ?? 'student';
            
            // Connecter l'utilisateur
            self::login($user['id_user'], $full_name, $user['email'], $app_role, $remember);
            
            return ['success' => true];
            
        } catch (PDOException $e) {
            error_log("Erreur de connexion: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur de connexion. Veuillez réessayer.'];
        }
    }
    
    // ============================================
    // DÉCONNEXION SÉCURISÉE
    // ============================================
    
    /**
     * Déconnecte l'utilisateur et nettoie la session
     */
    public static function logout($everywhere = false) {
        // Supprimer le token "Remember Me" si existant
        if (isset($_SESSION['user_id'])) {
            self::deleteRememberMeToken($_SESSION['user_id']);
            
            // Option: supprimer tous les tokens "Remember Me" de l'utilisateur
            if ($everywhere) {
                self::deleteAllRememberMeTokens($_SESSION['user_id']);
            }
        }
        
        // Vider le tableau de session
        $_SESSION = [];
        
        // Supprimer le cookie de session
        if (isset($_COOKIE[session_name()])) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 3600,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        // Détruire la session
        session_destroy();
        
        // Rediriger vers la page de connexion
        header('Location: ' . self::loginUrl() . '?success=logout');
        exit();
    }
    
    // ============================================
    // GESTION DES SESSIONS
    // ============================================
    
    /**
     * Vérifie l'activité de la session et applique le timeout
     */
    public static function checkActivity($timeout = null) {
        $timeout = $timeout ?? self::SESSION_TIMEOUT;
        
        if (!isset($_SESSION['last_activity'])) {
            return false;
        }
        
        $elapsed = time() - $_SESSION['last_activity'];
        
        if ($elapsed > $timeout) {
            self::logout();
            return false;
        }
        
        // Mettre à jour le temps d'activité
        $_SESSION['last_activity'] = time();
        
        // Régénérer périodiquement l'ID de session (toutes les 5 minutes)
        if (isset($_SESSION['last_regeneration'])) {
            if (time() - $_SESSION['last_regeneration'] > 300) {
                session_regenerate_id(true);
                $_SESSION['last_regeneration'] = time();
            }
        } else {
            $_SESSION['last_regeneration'] = time();
        }
        
        return true;
    }
    
    /**
     * Vérifie la cohérence de la session (IP, User Agent)
     */
    public static function verifySessionIntegrity() {
        // Vérifier directement si la session est active sans appeler check() pour éviter la récursion infinie
        if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
            return false;
        }
        
        // Vérifier l'adresse IP (optionnel - peut causer des problèmes avec les proxies)
        // if ($_SESSION['ip_address'] !== self::getClientIP()) {
        //     return false;
        // }
        
        // Vérifier le User Agent
        if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            return false;
        }
        
        return true;
    }
    
    // ============================================
    // GESTION DU "REMEMBER ME"
    // ============================================
    
    /**
     * Crée un token "Remember Me" persisté en base de données
     */
    private static function createRememberMeToken($user_id) {
        $selector = bin2hex(random_bytes(16));
        $token = random_bytes(32);
        $hashed_token = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + (86400 * self::REMEMBER_ME_DAYS));
        
        try {
            // Supprimer les anciens tokens pour cet utilisateur
            $stmt = self::$pdo->prepare("DELETE FROM remember_me_tokens WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Insérer le nouveau token
            $stmt = self::$pdo->prepare("INSERT INTO remember_me_tokens (user_id, selector, hashed_token, expires) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $selector, $hashed_token, $expires]);
            
            // Créer le cookie (selector:token)
            $cookie_value = $selector . ':' . bin2hex($token);
            setcookie('remember_me', $cookie_value, time() + (86400 * self::REMEMBER_ME_DAYS), '/', '', true, true);
            
        } catch (PDOException $e) {
            error_log("Erreur création token remember me: " . $e->getMessage());
        }
    }
    
    /**
     * Supprime le token "Remember Me" de l'utilisateur
     */
    private static function deleteRememberMeToken($user_id) {
        try {
            $stmt = self::$pdo->prepare("DELETE FROM remember_me_tokens WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Supprimer le cookie
            setcookie('remember_me', '', time() - 3600, '/');
            
        } catch (PDOException $e) {
            error_log("Erreur suppression token remember me: " . $e->getMessage());
        }
    }
    
    /**
     * Supprime tous les tokens "Remember Me" de l'utilisateur
     */
    private static function deleteAllRememberMeTokens($user_id) {
        try {
            $stmt = self::$pdo->prepare("DELETE FROM remember_me_tokens WHERE user_id = ?");
            $stmt->execute([$user_id]);
        } catch (PDOException $e) {
            error_log("Erreur suppression tokens remember me: " . $e->getMessage());
        }
    }
    
    /**
     * Tente d'authentifier via le cookie "Remember Me"
     */
    public static function loginWithRememberMe() {
        if (!isset($_COOKIE['remember_me'])) {
            return false;
        }
        
        $parts = explode(':', $_COOKIE['remember_me'], 2);
        if (count($parts) !== 2) {
            return false;
        }
        
        list($selector, $token) = $parts;
        
        try {
            // Rechercher le token
            $stmt = self::$pdo->prepare("SELECT * FROM remember_me_tokens WHERE selector = ? AND expires > NOW()");
            $stmt->execute([$selector]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$record) {
                return false;
            }
            
            // Vérifier le token
            $hashed_token = hash('sha256', hex2bin($token));
            if (!hash_equals($record['hashed_token'], $hashed_token)) {
                // Token compromis - supprimer tous les tokens
                self::deleteAllRememberMeTokens($record['user_id']);
                return false;
            }
            
            // Récupérer les informations utilisateur
            $stmt = self::$pdo->prepare("SELECT id_user, nom, prenom, email, role FROM users WHERE id_user = ?");
            $stmt->execute([$record['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return false;
            }
            
            // Connecter automatiquement l'utilisateur
            $full_name = trim($user['prenom'] . ' ' . $user['nom']);
            $role_map = [
                'ADMIN' => 'admin',
                'ENSEIGNANT' => 'teacher',
                'ETUDIANT' => 'student'
            ];
            $app_role = $role_map[$user['role']] ?? 'student';
            
            // Régénérer le token pour la sécurité
            self::deleteRememberMeToken($user['id_user']);
            
            self::login($user['id_user'], $full_name, $user['email'], $app_role, true);
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Erreur login remember me: " . $e->getMessage());
            return false;
        }
    }
    
    // ============================================
    // GESTION DES TENTATIVES DE CONNEXION
    // ============================================
    
    /**
     * Enregistre une tentative de connexion
     */
    private static function recordLoginAttempt($email, $success) {
        try {
            $ip = self::getClientIP();
            $stmt = self::$pdo->prepare("INSERT INTO login_attempts (email, ip_address, success, attempt_time) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$email, $ip, $success ? 1 : 0]);
            
            // Nettoyer les anciennes tentatives (> 24 heures)
            self::$pdo->query("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
            
        } catch (PDOException $e) {
            error_log("Erreur enregistrement tentative: " . $e->getMessage());
        }
    }
    
    /**
     * Vérifie si le compte est verrouillé
     */
    private static function isAccountLocked($email) {
        try {
            $stmt = self::$pdo->prepare("SELECT COUNT(*) as attempts FROM login_attempts 
                WHERE email = ? AND success = 0 AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stmt->execute([$email]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['attempts'] >= self::MAX_LOGIN_ATTEMPTS;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    // ============================================
    // GESTION DU MOT DE PASSE OUBLIÉ
    // ============================================
    
    /**
     * Génère un token de réinitialisation de mot de passe
     */
    public static function forgotPassword($email) {
        try {
            // Vérifier si l'utilisateur existe
            $stmt = self::$pdo->prepare("SELECT id_user FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Toujours retourner succès pour éviter l'énumération d'emails
            if (!$user) {
                return ['success' => true, 'message' => 'Si cet email existe, vous recevrez un lien de réinitialisation.'];
            }
            
            // Générer le token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 heure
            
            // Stocker le token
            $stmt = self::$pdo->prepare("INSERT INTO password_resets (user_id, token, expires) VALUES (?, ?, ?)");
            $stmt->execute([$user['id_user'], hash('sha256', $token), $expires]);
            
            // Dans un vrai système, envoyer l'email ici
            // Pour le développement, retourner le token
            return [
                'success' => true, 
                'message' => 'Si cet email existe, vous recevrez un lien de réinitialisation.',
                'token' => $token, // Enlever en production
                'email' => $email
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur forgot password: " . $e->getMessage());
            return ['success' => true, 'message' => 'Si cet email existe, vous recevrez un lien de réinitialisation.'];
        }
    }
    
    /**
     * Réinitialise le mot de passe avec le token
     */
    public static function resetPassword($email, $token, $new_password) {
        try {
            // Vérifier le token
            $hashed_token = hash('sha256', $token);
            $stmt = self::$pdo->prepare("SELECT pr.*, u.id_user FROM password_resets pr 
                JOIN users u ON pr.user_id = u.id_user 
                WHERE u.email = ? AND pr.token = ? AND pr.expires > NOW() AND pr.used = 0");
            $stmt->execute([$email, $hashed_token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$reset) {
                return ['success' => false, 'message' => 'Token invalide ou expiré.'];
            }
            
            // Mettre à jour le mot de passe
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = self::$pdo->prepare("UPDATE users SET mot_de_passe = ? WHERE id_user = ?");
            $stmt->execute([$hash, $reset['id_user']]);
            
            // Marquer le token comme utilisé
            $stmt = self::$pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
            $stmt->execute([$reset['id']]);
            
            // Supprimer les tokens remember me existants
            self::deleteAllRememberMeTokens($reset['id_user']);
            
            return ['success' => true, 'message' => 'Mot de passe réinitialisé avec succès.'];
            
        } catch (PDOException $e) {
            error_log("Erreur reset password: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la réinitialisation.'];
        }
    }
    
    // ============================================
    // CHANGEMENT DE MOT DE PASSE
    // ============================================
    
    /**
     * Permet à un utilisateur de changer son mot de passe
     */
    public static function changePassword($user_id, $current_password, $new_password) {
        try {
            // Vérifier le mot de passe actuel
            $stmt = self::$pdo->prepare("SELECT mot_de_passe FROM users WHERE id_user = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($current_password, $user['mot_de_passe'])) {
                return ['success' => false, 'message' => 'Mot de passe actuel incorrect.'];
            }
            
            // Vérifier que le nouveau mot de passe est différent
            if (password_verify($new_password, $user['mot_de_passe'])) {
                return ['success' => false, 'message' => 'Le nouveau mot de passe doit être différent de l\'actuel.'];
            }
            
            // Mettre à jour le mot de passe
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = self::$pdo->prepare("UPDATE users SET mot_de_passe = ? WHERE id_user = ?");
            $stmt->execute([$hash, $user_id]);
            
            // Enregistrer l'activité
            self::recordPasswordChange($user_id);
            
            return ['success' => true, 'message' => 'Mot de passe modifié avec succès.'];
            
        } catch (PDOException $e) {
            error_log("Erreur change password: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors du changement de mot de passe.'];
        }
    }
    
    /**
     * Enregistre un changement de mot de passe
     */
    private static function recordPasswordChange($user_id) {
        try {
            $stmt = self::$pdo->prepare("INSERT INTO password_changes (user_id, changed_at, ip_address) VALUES (?, NOW(), ?)");
            $stmt->execute([$user_id, self::getClientIP()]);
        } catch (PDOException $e) {
            error_log("Erreur enregistrement changement mot de passe: " . $e->getMessage());
        }
    }
    
    // ============================================
    // PROTECTION CSRF
    // ============================================
    
    /**
     * Génère un token CSRF
     */
    public static function csrfToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = self::generateCSRFToken();
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Vérifie un token CSRF
     */
    public static function verifyCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Génère un token CSRF aléatoire
     */
    private static function generateCSRFToken() {
        return bin2hex(random_bytes(self::CSRF_TOKEN_LENGTH));
    }
    
    // ============================================
    // UTILITAIRES
    // ============================================
    
    /**
     * Obtient l'adresse IP du client
     */
    private static function getClientIP() {
        $ip = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return $ip;
    }
    
    /**
     * Retourne les informations de l'utilisateur connecté
     */
    public static function user() {
        if (!self::check()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'name' => $_SESSION['user_name'] ?? null,
            'email' => $_SESSION['user_email'] ?? null,
            'role' => $_SESSION['user_role'] ?? null,
            'login_time' => $_SESSION['login_time'] ?? null
        ];
    }
}
