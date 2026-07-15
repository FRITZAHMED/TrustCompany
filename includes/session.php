<?php
// Démarrage sécurisé de la session
if (session_status() === PHP_SESSION_NONE) {
    // Configuration sécurisée
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    
    session_start();
    
    // Regénérer l'ID de session périodiquement
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) { // 30 min
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}
?>