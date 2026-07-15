<?php
// Page Mon Compte - Conversion en PHP
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Vérifier si l'utilisateur est authentifié
Auth::requireAuth();

// Récupérer les données de l'utilisateur depuis la session
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'] ?? 'Non disponible';
$user_role = $_SESSION['user_role'] ?? 'student';
$login_time = isset($_SESSION['login_time']) ? $_SESSION['login_time'] : time();

// Formater le nom pour les initiales
$names = explode(' ', trim($user_name));
$initials = (isset($names[0]) && $names[0] ? $names[0][0] : 'U') . (isset($names[1]) && $names[1] ? $names[1][0] : 'S');
$initials = strtoupper($initials);

// Obtenir la date actuelle formatée
$current_date = date('d F Y - H:i', $login_time);
$current_date_fr = strtr($current_date, [
  'January' => 'janvier',
  'February' => 'février',
  'March' => 'mars',
  'April' => 'avril',
  'May' => 'mai',
  'June' => 'juin',
  'July' => 'juillet',
  'August' => 'août',
  'September' => 'septembre',
  'October' => 'octobre',
  'November' => 'novembre',
  'December' => 'décembre'
]);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mon Compte - Educator</title>

  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/media_queries.css">
  <link rel="stylesheet" href="../css/animation.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700;800;900&family=Roboto:wght@400;500&display=swap" rel="stylesheet">

  <style>
    .account-section {
      min-height: 100vh;
      padding: 60px 20px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .account-container {
      max-width: 900px;
      margin: 0 auto;
      background: white;
      border-radius: 12px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.15);
      overflow: hidden;
    }

    .account-header {
      background: linear-gradient(135deg, #0056b3 0%, #003d82 100%);
      color: white;
      padding: 40px;
      text-align: center;
    }
    .account-header h1 {
      font-size: 28px;
      margin-bottom: 10px;
      font-weight: bold;
    }

    .account-header p {
      font-size: 16px;
      opacity: 0.9;
    }

    .success-message {
      background: #d4edda;
      color: #155724;
      padding: 20px;
      margin: 20px;
      border-radius: 8px;
      border-left: 4px solid #28a745;
      text-align: center;
      font-weight: 500;
    }

    .account-content {
      padding: 40px;
    }

    .profile-section {
      margin-bottom: 40px;
    }

    .profile-section h2 {
      color: #1d3557;
      font-size: 20px;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #667eea;
    }

    .profile-info {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 20px;
    }

    .info-row {
      display: flex;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px solid #e6e6e6;
    }

    .info-row:last-child {
      border-bottom: none;
    }

    .info-label {
      color: #666;
      font-weight: 600;
      flex: 0 0 30%;
    }

    .info-value {
      color: #333;
      flex: 1;
    }

    .action-buttons {
      display: flex;
      gap: 15px;
      flex-wrap: wrap;
    }

    .btn-action {
      padding: 12px 24px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      display: inline-block;
      transition: all 0.3s ease;
    }

    .btn-action.primary {
      background: #667eea;
      color: white;
    }

    .btn-action.primary:hover {
      background: #5568d3;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .btn-action.secondary {
      background: #f0f0f0;
      color: #333;
      border: 2px solid #e0e0e0;
    }

    .btn-action.secondary:hover {
      background: #e0e0e0;
      border-color: #d0d0d0;
    }

    .btn-action.danger {
      background: #dc3545;
      color: white;
    }

    .btn-action.danger:hover {
      background: #c82333;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
    }

    .welcome-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 30px;
      border-radius: 8px;
      margin-bottom: 30px;
    }

    .welcome-card h3 {
      font-size: 24px;
      margin-bottom: 10px;
    }

    .welcome-card p {
      font-size: 16px;
      opacity: 0.95;
      line-height: 1.6;
    }

    @media (max-width: 768px) {
      .account-section {
        padding: 40px 15px;
      }

      .account-header {
        padding: 30px;
      }

      .account-header h1 {
        font-size: 22px;
      }

      .account-content {
        padding: 20px;
      }

      .info-row {
        flex-direction: column;
      }

      .info-label {
        flex: 1;
        margin-bottom: 5px;
      }

      .action-buttons {
        flex-direction: column;
      }

      .btn-action {
        width: 100%;
        text-align: center;
      }
    }
  </style>
</head>

<body>

  <div class="container">
    <header>
      <nav class="navbar">
        <div class="big" style="display: flex; justify-content:space-between; gap: 20px;">
          <div class="navbar-brand">
            <img src="../assets/images/gon.jpeg" style="height: 40px; width: auto;" alt="Educator Logo">
          </div>
          <div class="nam">
            <strong style="color: #0056b3; font-size: 20px; font-weight: bold;">Educator</strong>
          </div>
        </div>

        <div class="header-btns" style="display: flex; align-items: center; gap: 15px;">
          <a href="./Home_student.php" class="btn-action secondary" style="text-decoration: none;">
            ← Retour
          </a>
          <div id="userProfile" style="display: flex; align-items: center; gap: 12px; padding: 8px 16px; background: #d4edda; border-radius: 8px; border: 2px solid #28a745;">
            <div style="position: relative;">
              <ion-icon name="person-circle" style="font-size: 32px; color: #28a745;"></ion-icon>
              <span style="position: absolute; bottom: 0; right: 0; width: 10px; height: 10px; background: #28a745; border-radius: 50%; border: 2px solid white;"></span>
            </div>
            <div>
              <p style="margin: 0; font-weight: 600; color: #155724; font-size: 14px;"><?php echo htmlspecialchars($user_name); ?></p>
              <p style="margin: 0; font-size: 12px; color: #28a745;">✓ Compte Actif</p>
            </div>
          </div>
          
          <a href="logout.php" class="btn-action danger">
            Déconnexion
          </a>
        </div>

        <button class="nav-toggle-btn">
          <span class="one"></span>
          <span class="two"></span>
          <span class="three"></span>
        </button>
      </nav>
    </header>

    <main>
      <section class="account-section">
        <div class="account-container">
          <div class="account-header">
            <h1>Bienvenue, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?> !</h1>
            <p style="font-size: 18px; margin-top: 10px;"><strong><?php echo htmlspecialchars($user_name); ?></strong> - <?php echo htmlspecialchars($user_email); ?></p>
            <p>Votre espace compte personnel</p>
          </div>

          <div class="success-message">
            ✓ Bienvenue sur votre espace compte Educator
          </div>

          <div class="account-content">
            <!-- Welcome Card -->
            <div class="welcome-card">
              <h3>Bienvenue, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?> !</h3>
              <p>Vous avez maintenant accès à nos cours en ligne, à nos ressources d'apprentissage et à notre communauté dynamique. Commencez votre parcours d'apprentissage dès maintenant.</p>
            </div>

            <!-- Profile Section -->
            <div class="profile-section">
              <h2> Informations du Compte</h2>
              <div class="profile-info">
                <div class="info-row">
                  <span class="info-label">Nom Complet:</span>
                  <span class="info-value"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
                <div class="info-row">
                  <span class="info-label">E-mail:</span>
                  <span class="info-value"><?php echo htmlspecialchars($user_email); ?></span>
                </div>
                <div class="info-row">
                  <span class="info-label">Rôle:</span>
                  <span class="info-value">
                    <?php 
                      $role_labels = [
                        'student' => 'Étudiant',
                        'teacher' => 'Enseignant',
                        'admin' => 'Administrateur'
                      ];
                      echo htmlspecialchars($role_labels[$user_role] ?? 'Utilisateur');
                    ?>
                  </span>
                </div>
                <div class="info-row">
                  <span class="info-label">Date d'accès:</span>
                  <span class="info-value"><?php echo htmlspecialchars($current_date_fr); ?></span>
                </div>
                <div class="info-row">
                  <span class="info-label">Statut du Compte:</span>
                  <span class="info-value" style="color: #28a745; font-weight: 600;">✓ Actif</span>
                </div>
              </div>
            </div>

            <!-- Next Steps -->
            <div class="profile-section">
              <h2> Prochaines Étapes</h2>
              <div class="profile-info">
                <p style="margin-bottom: 20px; color: #333;">Pour bien démarrer avec Educator:</p>
                <ul style="margin-left: 20px; color: #666; line-height: 1.8;">
                  <li>✓ Explorez nos cours disponibles dans votre domaine d'intérêt</li>
                  <li>✓ Rejoignez notre communauté d'apprenants dynamique</li>
                  <li>✓ Commencez votre premier cours dès aujourd'hui</li>
                  <li>✓ Suivez votre progression et vos résultats</li>
                </ul>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="profile-section">
              <h2>Actions</h2>
              <div class="action-buttons">
                <a href="index.php#course" class="btn-action primary">
                  Parcourir les Cours
                </a>
                <a href="etudiant.php" class="btn-action primary">
                  Dashboard Étudiant
                </a>
                <a href="index.php" class="btn-action secondary">
                  Retour à l'accueil
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer>
      <div class="footer-grid">
        <div class="grid-item">
          <div class="footer-logo">
            <img src="../assets/images/logo-footer.png" alt="educator logo white">
          </div>
          <p class="footer-text">
            Educator est une plateforme d'apprentissage en ligne leader qui offre des cours de qualité, des instructeurs expérimentés et une communauté d'apprenants dynamique.
          </p>
          <div class="social-link">
            <a href="#"><ion-icon name="logo-facebook"></ion-icon></a>
            <a href="#"><ion-icon name="logo-instagram"></ion-icon></a>
            <a href="#"><ion-icon name="logo-twitter"></ion-icon></a>
            <a href="#"><ion-icon name="logo-youtube"></ion-icon></a>
          </div>
        </div>

        <ul class="grid-item">
          <h4 class="item-heading">Nos liens</h4>
          <li class="list-item"><a href="index.php#home">Accueil</a></li>
          <li class="list-item"><a href="index.php#about">À propos</a></li>
          <li class="list-item"><a href="index.php#course">Cours</a></li>
          <li class="list-item"><a href="index.php#blog">Blog</a></li>
          <li class="list-item"><a href="index.php#contact">Nous contacter</a></li>
        </ul>

        <ul class="grid-item">
          <h4 class="item-heading">Autres liens</h4>
          <li class="list-item"><a href="#">Instructeur</a></li>
          <li class="list-item"><a href="#">FAQ</a></li>
          <li class="list-item"><a href="#">Événement</a></li>
          <li class="list-item"><a href="#">Politique de confidentialité</a></li>
          <li class="list-item"><a href="#">Conditions d'utilisation</a></li>
        </ul>

        <div class="grid-item">
          <h4 class="item-heading">S'abonner maintenant</h4>
          <div class="wrapper">
            <input type="text" name="subscribe" placeholder="Adresse e-mail">
            <button class="send-btn">
              <ion-icon name="paper-plane"></ion-icon>
            </button>
          </div>
        </div>
      </div>

      <p class="copyright">
        Droits d'auteur © 2022 <a href="#">coding team</a>. Tous les droits réservés.
      </p>
    </footer>
  </div>

  <script src="../assets/js/script.js"></script>
  <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
  <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>

</body>

</html>
