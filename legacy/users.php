<?php
ob_start();
require_once __DIR__ . '/bd.php';

// charger les identifiants par défaut (optionnel)
if (file_exists(__DIR__ . '/config.php')) {
  require_once __DIR__ . '/config.php';
}

// Fonction de connexion (vérifie la base de données)
function connexion($email, $mot_de_passe) {
  global $pdo;
  $requete = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
  $requete->execute([':email' => $email]);
  $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

  if ($utilisateur) {
    // supporte les colonnes "mot_de_passe" ou "password"
    $hash = null;
    if (!empty($utilisateur['mot_de_passe'])) $hash = $utilisateur['mot_de_passe'];
    elseif (!empty($utilisateur['password'])) $hash = $utilisateur['password'];

    if ($hash && password_verify($mot_de_passe, $hash)) {
      if (session_status() !== PHP_SESSION_ACTIVE)  
        session_start();
      $_SESSION['password'] = $utilisateur['password'] ?? null;
      $_SESSION['email'] = $utilisateur['email'] ?? $email;
      return true;
    }
  }

  return false;
}

// Traitement du formulaire de connexion
if (isset($_POST['connexion'])) {
  $email = $_POST['email'] ?? '';
  $mot_de_passe = $_POST['password'] ?? '';

  // Si des identifiants par défaut sont définis et correspondent, rediriger vers index.php
  if (!empty($default_email) && !empty($default_password) && $email === $default_email && $mot_de_passe === $default_password) {
    if (session_status() !== PHP_SESSION_ACTIVE) 
      session_start();
    $_SESSION['password'] = $default_password;
    $_SESSION['email'] = $default_email;
    ob_end_clean();
    header('Location: ../index.html');
    exit;
  }

  // Sinon vérifier dans la base de données
  if (connexion($email, $mot_de_passe)) {
    ob_end_clean();
    header('Location: ../index2.html');
    exit;
  } else {
    // rediriger vers le formulaire avec une erreur simple
    ob_end_clean();
    header('Location: ../login_alt.php?error=1');
    exit;
  }
}
?>
