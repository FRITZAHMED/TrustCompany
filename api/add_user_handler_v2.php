<?php
session_start();

// Vérifier que c'est un admin qui ajoute l'utilisateur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['user_error'] = 'Accès refusé. Seuls les administrateurs peuvent ajouter des utilisateurs.';
    header('Location: ../admin/Home_admin.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/Home_admin.php');
    exit();
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$role = isset($_POST['role']) ? $_POST['role'] : 'student';

// Validation
if ($name === '' || $email === '' || $password === '') {
    $_SESSION['user_error'] = 'Tous les champs sont requis.';
    header('Location: ../legacy/admin_users.php');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['user_error'] = 'Adresse e-mail invalide.';
    header('Location: ../admin/Home_admin.php');
    exit();
}

if (strlen($password) < 6) {
    $_SESSION['user_error'] = 'Le mot de passe doit contenir au moins 6 caractères.';
    header('Location: ../admin/Home_admin.php');
    exit();
}

require_once __DIR__ . '/../includes/db.php';

try {
    // Vérifier que la table existe
    $check_table = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($check_table->rowCount() === 0) {
        $_SESSION['user_error'] = 'Erreur BD: table users n\'existe pas.';
        header('Location: ../legacy/admin_users.php');
        exit();
    }
    
    // Vérifier que l'email n'existe pas
    $stmt = $pdo->prepare('SELECT id_user FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['user_error'] = 'Cette adresse e-mail est déjà utilisée.';
        header('Location: ../legacy/admin_users.php');
        exit();
    }

    // Séparer nom et prénom
    $parts = explode(' ', trim($name), 2);
    $nom = $parts[0] ?? '';
    $prenom = $parts[1] ?? '';
    
    // Convertir le rôle au format de la base de données
    $db_role_map = [
        'admin' => 'ADMIN',
        'teacher' => 'ENSEIGNANT',
        'student' => 'ETUDIANT'
    ];
    $db_role = $db_role_map[$role] ?? 'ETUDIANT';
    
    // Insérer l'utilisateur
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (:nom, :prenom, :email, :mot_de_passe, :role)');
    $insert->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':email' => $email,
        ':mot_de_passe' => $hash,
        ':role' => $db_role
    ]);

    $user_id = $pdo->lastInsertId();

    // Initialiser la session pour le nouvel utilisateur (connexion automatique)
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = trim(($nom . ' ' . $prenom));
    $_SESSION['user_email'] = $email;
    $_SESSION['role'] = $role; // role comes from the form

    // Rediriger vers le dashboard correspondant
    switch ($role) {
        case 'admin':
            header('Location: ../admin/Home_../admin/Home_admin.php');
            exit();
        case 'teacher':
            header('Location: ../teacher/Home_prof.php');
            exit();
        case 'student':
        default:
            header('Location: ../student/Home_student.php');
            exit();
    }

} catch (Exception $e) {
    $_SESSION['user_error'] = 'Erreur serveur: ' . $e->getMessage();
    header('Location: ../admin/Home_../admin/Home_admin.php');
    exit();
}
