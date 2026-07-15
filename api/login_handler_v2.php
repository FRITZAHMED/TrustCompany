<?php
/**
 * Gestionnaire de connexion - Version améliorée
 * Améliorations: Rate limiting, remember me tokenisé, gestion d'erreurs améliorée
 */

// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../includes/Auth_v2.php';
require_once __DIR__ . '/../includes/db.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Vérifier le token CSRF
$csrf_token = $_POST['csrf_token'] ?? '';
if (!Auth::verifyCSRF($csrf_token)) {
    $_SESSION['login_errors'] = ["Erreur de sécurité. Veuillez réessayer."];
    header('Location: ../auth/login.php');
    exit();
}

// Récupération et nettoyage des données
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);
$redirect = $_POST['redirect'] ?? '';

// Validation des champs
if (empty($email) || empty($password)) {
    $_SESSION['login_errors'] = ["L'email et le mot de passe sont requis"];
    header('Location: ../auth/login.php');
    exit();
}

// Validation du format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['login_errors'] = ["Format d'email invalide"];
    header('Location: ../auth/login.php');
    exit();
}

// Tenter la connexion
$result = Auth::attempt($email, $password, $remember);

// Si la connexion réussit, Auth::attempt() redirige automatiquement
// Si elle échoue, on récupère le message d'erreur
if (!$result['success']) {
    $_SESSION['login_errors'] = [$result['message']];
    // Préserver l'email pour ne pas avoir à le ressaisir
    $_SESSION['remember_email'] = $email;
    header('Location: ../auth/login.php');
    exit();
}

// Si on arrive ici, c'est qu'il y a un problème (redirect n'a pas fonctionné)
// getDashboardUrl() inclut maintenant le préfixe approprié selon la position du script
header('Location: ' . Auth::getDashboardUrl());
exit();
