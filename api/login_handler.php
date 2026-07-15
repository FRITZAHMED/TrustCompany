<?php
/**
 * Gestionnaire de connexion - Version principale
 * Gère la connexion des utilisateurs et redirige vers le dashboard approprié
 */

// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login_alt.php');
    exit();
}

require_once __DIR__ . '/../includes/Auth.php'; // Inclut automatiquement Auth_v2.php via require
require_once __DIR__ . '/../includes/db.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Récupération des données
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);
$redirect = $_POST['redirect'] ?? '';

// Validation
if (empty($email) || empty($password)) {
    $_SESSION['login_errors'] = ["Email et mot de passe sont requis"];
    header('Location: login_alt.php');
    exit();
}

// Tenter la connexion avec Auth
$result = Auth::attempt($email, $password, $remember);

// Si la connexion réussit, Auth::attempt() redirige automatiquement
// Si elle échoue, on récupère le message d'erreur
if (!$result['success']) {
    $_SESSION['login_errors'] = [$result['message']];
    // Préserver l'email pour ne pas avoir à le ressaisir
    $_SESSION['remember_email'] = $email;
    header('Location: login_alt.php');
    exit();
}

// Si on arrive ici, c'est qu'il y a un problème (la redirection n'a pas fonctionné)
// Faire une dernière tentative de redirection
header('Location: ' . Auth::getDashboardUrl());
exit();
