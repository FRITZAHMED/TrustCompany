<?php
require_once __DIR__ . '/../includes/Auth_v2.php';
require_once __DIR__ . '/../includes/db.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Pas de Content-Type JSON pour permettre les redirections
// header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../auth/register.php');
    exit();
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$role = isset($_POST['role']) ? trim($_POST['role']) : 'student';
$birthday = isset($_POST['birthday']) ? trim($_POST['birthday']) : '';

// Validation basique
if (empty($name) || empty($email) || empty($password)) {
    $_SESSION['reg_error'] = 'Tous les champs sont requis.';
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    $_SESSION['old_birthday'] = $birthday;
    header('Location: ../auth/register.php');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['reg_error'] = 'Email invalide.';
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    $_SESSION['old_birthday'] = $birthday;
    header('Location: ../auth/register.php');
    exit();
}

if (strlen($password) < 6) {
    $_SESSION['reg_error'] = 'Le mot de passe doit contenir au moins 6 caractères.';
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    $_SESSION['old_birthday'] = $birthday;
    header('Location: ../auth/register.php');
    exit();
}

// Validation du rôle - Seuls student et teacher sont autorisés à s'inscrire
$allowed_roles = ['student', 'teacher'];
if (!in_array($role, $allowed_roles)) {
    $_SESSION['reg_error'] = 'Rôle invalide.';
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    $_SESSION['old_birthday'] = $birthday;
    header('Location: ../auth/register.php');
    exit();
}

try {
    // Vérifier si l'utilisateur existe déjà
    $stmt = $pdo->prepare('SELECT id_user FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['reg_error'] = 'Cette adresse e-mail est déjà utilisée.';
        $_SESSION['old_name'] = $name;
        $_SESSION['old_email'] = $email;
        $_SESSION['old_role'] = $role;
        $_SESSION['old_birthday'] = $birthday;
        header('Location: ../auth/register.php');
        exit();
    }

    // Insérer l'utilisateur avec mot de passe hashé
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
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
    
    $insert = $pdo->prepare('INSERT INTO users (nom, prenom, email, mot_de_passe, role, date_naissance) VALUES (:nom, :prenom, :email, :password, :role, :birthday)');
    $insert->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':email' => $email,
        ':password' => $hash,
        ':role' => $db_role,
        ':birthday' => !empty($birthday) ? $birthday : null
    ]);

    $user_id = $pdo->lastInsertId();

    // Créer l'enregistrement correspondant dans la table spécifique selon le rôle
    if ($db_role === 'ETUDIANT') {
        // Générer un matricule automatique
        $matricule = 'ETU' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        $insert_etudiant = $pdo->prepare('INSERT INTO etudiants (id_user, matricule) VALUES (?, ?)');
        $insert_etudiant->execute([$user_id, $matricule]);
        
        // Auto-affectation du nouvel étudiant à un enseignant
        $id_etudiant = $pdo->lastInsertId();
        
        // Récupérer tous les enseignants actifs
        $stmt_ens = $pdo->query("SELECT id_enseignant FROM enseignants");
        $enseignants = $stmt_ens->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($enseignants)) {
            // Sélection aléatoire d'un enseignant
            $id_enseignant = $enseignants[array_rand($enseignants)];
            $date_debut = date('Y-m-d');
            
            try {
                // Désactiver les anciennes affectations actives pour cet étudiant
                $stmt_disable = $pdo->prepare("UPDATE affectations_enseignants SET actif = 0 WHERE id_etudiant = ? AND actif = 1");
                $stmt_disable->execute([$id_etudiant]);
                
                // Insérer la nouvelle affectation
                $stmt_affect = $pdo->prepare("INSERT INTO affectations_enseignants (id_etudiant, id_enseignant, date_debut, date_fin, actif, source) VALUES (?, ?, ?, ?, 1, 'auto')");
                $stmt_affect->execute([$id_etudiant, $id_enseignant, $date_debut, null]);
            } catch (PDOException $e) {
                // Si la table n'existe pas, on ignore l'affectation
                error_log('Erreur affectation auto: ' . $e->getMessage());
            }
        }
    } elseif ($db_role === 'ENSEIGNANT') {
        $insert_enseignant = $pdo->prepare('INSERT INTO enseignants (id_user) VALUES (?)');
        $insert_enseignant->execute([$user_id]);
    }

    // Utiliser la classe Auth pour se connecter automatiquement (avec le rôle application)
    Auth::init($pdo);
    Auth::login($user_id, $name, $email, $role);
    // La redirection est gérée automatiquement par Auth::login()

} catch (PDOException $e) {
    $_SESSION['reg_error'] = 'Erreur lors de l\'inscription : ' . $e->getMessage();
    $_SESSION['old_name'] = $name;
    $_SESSION['old_email'] = $email;
    $_SESSION['old_role'] = $role;
    $_SESSION['old_birthday'] = $birthday;
    header('Location: ../auth/register.php');
    exit();
}
