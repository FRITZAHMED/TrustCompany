<?php
/**
 * Déconnexion utilisateur
 * Détruit la session et redirige vers la page de connexion
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Déconnexion avec la classe Auth (gère automatiquement la redirection)
Auth::logout();

// Si la redirection ne fonctionne pas, rediriger manuellement
header('Location: ../auth/login.php?success=logout');
exit();
