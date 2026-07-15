<?php
session_start();

// Vérifiez si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login_alt.php');
    exit();
}

// Récupérez les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Étudiant';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : 'user@example.com';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Étudiants - Educator</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/media_queries.css">
  <style>
    .dashboard-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 40px 20px;
      min-height: 80vh;
    }
    
    .dashboard-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 40px;
    }
    
    .dashboard-header h1 {
      font-size: 2.5rem;
      color: #1d3557;
      margin: 0;
    }
    
    .user-info {
      font-size: 0.95rem;
      color: #666;
    }
    
    .logout-btn {
      padding: 10px 20px;
      background-color: #e63946;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      text-decoration: none;
    }
    
    .logout-btn:hover {
      background-color: #d62828;
    }
    
    .dashboard-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 40px;
    }
    
    .dashboard-card {
      background: white;
      border-radius: 10px;
      padding: 30px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      border-left: 5px solid #457b9d;
    }
    
    .dashboard-card h3 {
      color: #1d3557;
      margin-top: 0;
      font-size: 1.5rem;
    }
    
    .dashboard-card p {
      color: #555;
      line-height: 1.6;
    }
    
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-bottom: 40px;
    }
    
    .stat-box {
      background: linear-gradient(135deg, #457b9d, #1d3557);
      color: white;
      padding: 30px;
      border-radius: 10px;
      text-align: center;
    }
    
    .stat-box .number {
      font-size: 2.5rem;
      font-weight: bold;
      margin-bottom: 10px;
    }
    
    .stat-box .label {
      font-size: 1rem;
      opacity: 0.9;
    }
    
    .courses-list {
      background: white;
      border-radius: 10px;
      padding: 30px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .courses-list h2 {
      color: #1d3557;
      margin-top: 0;
    }
    
    .course-item {
      border-bottom: 1px solid #eee;
      padding: 15px 0;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .course-item:last-child {
      border-bottom: none;
    }
    
    .course-info h4 {
      margin: 0 0 5px 0;
      color: #1d3557;
    }
    
    .course-info p {
      margin: 0;
      color: #999;
      font-size: 0.9rem;
    }
    
    .progress-bar {
      width: 150px;
      height: 8px;
      background-color: #eee;
      border-radius: 5px;
      overflow: hidden;
    }
    
    .progress-fill {
      height: 100%;
      background-color: #457b9d;
    }
    
    .back-btn {
      display: inline-block;
      padding: 10px 20px;
      background-color: #457b9d;
      color: white;
      text-decoration: none;
      border-radius: 5px;
      margin-bottom: 20px;
    }
    
    .back-btn:hover {
      background-color: #1d3557;
    }
    
    .logout-form {
      display: inline;
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <div class="dashboard-header">
      <div>
        <h1>Dashboard Étudiants</h1>
        <div class="user-info">Bienvenue, <strong><?php echo htmlspecialchars($user_name); ?></strong> (<?php echo htmlspecialchars($user_email); ?>)</div>
      </div>
      <form method="POST" action="../logout.php" class="logout-form">
        <button type="submit" class="logout-btn">Déconnexion</button>
      </form>
    </div>
    
    <a href="../index.html" class="back-btn">← Retour à l'accueil</a>
    
    <div class="stats-grid">
      <div class="stat-box">
        <div class="number">8</div>
        <div class="label">Cours inscrits</div>
      </div>
      <div class="stat-box">
        <div class="number">5</div>
        <div class="label">Cours complétés</div>
      </div>
      <div class="stat-box">
        <div class="number">72%</div>
        <div class="label">Progression moyenne</div>
      </div>
      <div class="stat-box">
        <div class="number">3</div>
        <div class="label">Certificats gagnés</div>
      </div>
    </div>
    
    <div class="dashboard-grid">
      <div class="dashboard-card">
        <h3>Profil</h3>
        <p>Gérez vos informations personnelles et vos préférences de compte.</p>
        <a href="#" class="logout-btn" style="display: inline-block; margin-top: 10px; background-color: #457b9d;">Modifier le profil</a>
      </div>
      
      <div class="dashboard-card">
        <h3>Notifications</h3>
        <p>Vous avez 3 nouvelles notifications de vos instructeurs.</p>
        <a href="#" class="logout-btn" style="display: inline-block; margin-top: 10px; background-color: #457b9d;">Voir les notifications</a>
      </div>
      
      <div class="dashboard-card">
        <h3>Téléchargements</h3>
        <p>Téléchargez les ressources pédagogiques et les certificats complétés.</p>
        <a href="#" class="logout-btn" style="display: inline-block; margin-top: 10px; background-color: #457b9d;">Voir les ressources</a>
      </div>
    </div>
    
    <div class="courses-list">
      <h2>Mes cours en cours</h2>
      
      <div class="course-item">
        <div class="course-info">
          <h4>Devenir responsable produit</h4>
          <p>Instructeur: Lillian Wals</p>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width: 75%;"></div>
        </div>
      </div>
      
      <div class="course-item">
        <div class="course-info">
          <h4>Mode et luxe dans un monde en mutation</h4>
          <p>Instructeur: Lillian Wals</p>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width: 60%;"></div>
        </div>
      </div>
      
      <div class="course-item">
        <div class="course-info">
          <h4>Apprendre à écrire comme un professionnel</h4>
          <p>Instructeur: Lillian Wals</p>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width: 85%;"></div>
        </div>
      </div>
      
      <div class="course-item">
        <div class="course-info">
          <h4>Améliorer l'accessibilité de votre contenu</h4>
          <p>Instructeur: Lillian Wals</p>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width: 45%;"></div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
