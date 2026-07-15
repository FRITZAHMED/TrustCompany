<?php
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../includes/db.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../auth/register.php');
    exit();
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$role = isset($_POST['role']) ? $_POST['role'] : 'student';

if ($name === '' || $email === '' || $password === '') {
    $_SESSION['reg_error'] = 'Tous les champs sont requis.';
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    header('Location: ../auth/register.php');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['reg_error'] = 'Email invalide.';
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    header('Location: ../auth/register.php');
    exit();
}

require_once __DIR__ . '/../includes/db.php';

try {
    // vérifier si la table users existe
    $check_table = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($check_table->rowCount() === 0) {
        $_SESSION['reg_error'] = 'Erreur BD: table users n\'existe pas. Contactez l\'admin.';
        $_SESSION['old_name'] = $name;
        $_SESSION['old_email'] = $email;
        $_SESSION['old_role'] = $role;
        header('Location: ../auth/register.php');
        exit();
    }
    
    // vérifier si l'email existe
    $stmt = $pdo->prepare('SELECT id_user FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['reg_error'] = 'Cette adresse e-mail est déjà utilisée.';
        $_SESSION['old_name'] = $name;
        $_SESSION['old_email'] = $email;
        $_SESSION['old_role'] = $role;
        header('Location: ../auth/register.php');
        exit();
    }

    // insérer utilisateur avec mot de passe hashé
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Séparer nom et prénom
    $parts = explode(' ', trim($name), 2);
    $nom = $parts[0] ?? '';
    $prenom = $parts[1] ?? '';
    
    $insert = $pdo->prepare('INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (:nom, :prenom, :email, :mot_de_passe, :role)');
    $insert->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':email' => $email,
        ':mot_de_passe' => $hash,
        ':role' => $role
    ]);

    $user_id = $pdo->lastInsertId();

    // clear old inputs
    unset($_SESSION['old_name'], $_SESSION['old_email'], $_SESSION['old_role'], $_SESSION['reg_error']);

    // Utiliser la classe Auth pour se connecter automatiquement
    Auth::init($pdo);
    Auth::login($user_id, $name, $email, $role);
    // La redirection est gérée automatiquement par Auth::login() vers Home_student.php, Home_prof.php ou Home_../admin/Home_admin.php

} catch (Exception $e) {
    $_SESSION['reg_error'] = 'Erreur serveur: ' . $e->getMessage();
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    header('Location: ../auth/register.php');
    exit();
}
