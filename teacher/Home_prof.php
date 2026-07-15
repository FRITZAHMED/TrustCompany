<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Vérifier l'authentification et le rôle
Auth::requireRole('teacher');

// Récupération des données de session
$user_name = $_SESSION['user_name'] ?? 'Utilisateur';
$user_email = $_SESSION['user_email'] ?? 'Non disponible';
$user_role = $_SESSION['user_role'] ?? 'student';
$login_time = $_SESSION['login_time'] ?? time();
$user_id = $_SESSION['user_id'] ?? 0;

// Initiale pour l'avatar
$prenom = explode(' ', trim($user_name))[0] ?? 'U';
$initiale = strtoupper(substr($prenom, 0, 1));

// Formatage de la date en français
$current_date = date('d F Y - H:i', $login_time);
$current_date_fr = strtr($current_date, [
    'January' => 'janvier', 'February' => 'février', 'March' => 'mars',
    'April' => 'avril', 'May' => 'mai', 'June' => 'juin',
    'July' => 'juillet', 'August' => 'août', 'September' => 'septembre',
    'October' => 'octobre', 'November' => 'novembre', 'December' => 'décembre'
]);

// Récupérer les statistiques de l'enseignant
try {
    $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
    $stmt->execute([$user_id]);
    $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
    $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : 0;
    
    // Nombre total d'étudiants inscrits aux cours de l'enseignant
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT i.id_etudiant) as total 
                          FROM inscriptions i 
                          JOIN cours c ON i.id_cours = c.id_cours 
                          WHERE c.id_enseignant = ? AND i.statut = 'ACTIF'");
    $stmt->execute([$id_enseignant]);
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre de cours créés
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cours WHERE id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre total de quiz
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT q.id_quiz) as total 
                          FROM quiz q 
                          JOIN cours c ON q.id_cours = c.id_cours 
                          WHERE c.id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $total_quiz = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Cours récents
    $stmt = $pdo->prepare("SELECT c.* FROM cours c 
                          WHERE c.id_enseignant = ? 
                          ORDER BY c.date_creation DESC LIMIT 3");
    $stmt->execute([$id_enseignant]);
    $recent_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $total_students = 0;
    $total_courses = 0;
    $total_quiz = 0;
    $recent_courses = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - Marelle Enseignant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --primary: #1A2B6D;
            --secondary: #FF8C58;
            --accent: #FF6B7E;
            --gradient: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%);
            --white: #ffffff;
            --gray-light: #f8f9fa;
            --gray: #6c757d;
            --shadow: 0 10px 40px rgba(26, 43, 109, 0.15);
            --shadow-hover: 0 15px 50px rgba(26, 43, 109, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gray-light);
            color: #333;
            line-height: 1.6;
        }

        /* Header */
        .header {
            background: var(--white);
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: var(--gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .nav-link:hover {
            background: rgba(26, 43, 109, 0.05);
        }

        .btn-dashboard {
            background: var(--gradient);
            color: white;
            padding: 12px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(255, 107, 126, 0.4);
        }

        .btn-dashboard:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 126, 0.5);
        }

        .btn-logout {
            color: var(--accent);
            padding: 12px 20px;
            border: 2px solid var(--accent);
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: var(--accent);
            color: white;
        }

        /* Main Content */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 30px;
        }

        /* Welcome Section */
        .welcome-section {
            background: var(--gradient-primary);
            border-radius: 24px;
            padding: 50px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
            margin-bottom: 40px;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 60%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
            max-width: 600px;
        }

        .welcome-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 20px;
        }

        .welcome-title {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .welcome-text {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 25px;
        }

        .welcome-stats {
            display: flex;
            gap: 40px;
        }

        .welcome-stat {
            text-align: center;
        }

        .welcome-stat-value {
            font-size: 32px;
            font-weight: 800;
        }

        .welcome-stat-label {
            font-size: 14px;
            opacity: 0.85;
        }

        .welcome-image {
            position: relative;
            z-index: 1;
        }

        .welcome-image img {
            width: 350px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 26px;
            margin-bottom: 20px;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-weight: 600;
        }

        /* Quick Actions */
        .section-title {
            font-size: 26px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: var(--secondary);
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .action-card {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            text-decoration: none;
            display: block;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .action-icon {
            width: 55px;
            height: 55px;
            background: var(--gray-light);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--primary);
            margin-bottom: 18px;
            transition: all 0.3s;
        }

        .action-card:hover .action-icon {
            background: var(--gradient);
            color: white;
        }

        .action-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .action-desc {
            color: var(--gray);
            font-size: 14px;
        }

        /* Recent Courses */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .course-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s;
        }

        .course-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .course-image {
            height: 150px;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 50px;
        }

        .course-content {
            padding: 25px;
        }

        .course-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .course-meta {
            display: flex;
            gap: 15px;
            color: var(--gray);
            font-size: 13px;
        }

        .course-meta i {
            color: var(--secondary);
        }

        /* Profile Card */
        .profile-section {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--gray-light);
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: 700;
        }

        .profile-info h3 {
            font-size: 22px;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .profile-info p {
            color: var(--gray);
        }

        .profile-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .profile-item {
            background: var(--gray-light);
            padding: 15px 20px;
            border-radius: 12px;
        }

        .profile-label {
            font-size: 13px;
            color: var(--gray);
            margin-bottom: 5px;
        }

        .profile-value {
            font-weight: 700;
            color: var(--primary);
        }

        /* Footer */
        .footer {
            background: var(--primary);
            color: white;
            padding: 30px;
            text-align: center;
            margin-top: 60px;
        }

        .footer p {
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .welcome-section {
                flex-direction: column;
                text-align: center;
                padding: 40px 30px;
            }

            .welcome-content {
                max-width: 100%;
                margin-bottom: 30px;
            }

            .welcome-stats {
                justify-content: center;
            }

            .welcome-image {
                display: none;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .header-container {
                padding: 15px 20px;
            }

            .header-nav {
                gap: 10px;
            }

            .nav-link {
                display: none;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .welcome-title {
                font-size: 28px;
            }

            .main-container {
                padding: 20px;
            }
        }
        .poto img{
            width: 65%;
            height: 35px;
        }
        .sabre{
            color:#FF8C58
        }
        .sabro{
            color:#ef4444;
        }
        .sabro{
             position: relative;
            right:11px;
        }

    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="Home_prof.php" class="logo">
                <div class="poto">
                    <img src="../assets/images/logo1.jpeg" alt="">
                </div>
                <strong classs="sabre">EDUC</strong><strong classs="sabro">ATOR</strong>
            </a>
            
            <nav class="header-nav">
                <a href="Tableau_de_bord_enseignant_v2.php" class="btn-dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    Tableau de bord
                </a>
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <!-- Welcome Section -->
        <section class="welcome-section">
            <div class="welcome-content">
                <div class="welcome-badge">
                    <i class="fas fa-chalkboard-teacher"></i> Espace Enseignant
                </div>
                <h1 class="welcome-title">Bienvenue, <?php echo htmlspecialchars($prenom); ?> !</h1>
                <p class="welcome-text">Gerez vos cours, evaluez vos etudiants etSuivez leur progression academique.</p>
                
                <div class="welcome-stats">
                    <div class="welcome-stat">
                        <div class="welcome-stat-value"><?php echo $total_courses; ?></div>
                        <div class="welcome-stat-label">Cours crees</div>
                    </div>
                    <div class="welcome-stat">
                        <div class="welcome-stat-value"><?php echo $total_students; ?></div>
                        <div class="welcome-stat-label">Etudiants inscrits</div>
                    </div>
                    <div class="welcome-stat">
                        <div class="welcome-stat-value"><?php echo $total_quiz; ?></div>
                        <div class="welcome-stat-label">Evaluations</div>
                    </div>
                </div>
            </div>
            
            <div class="welcome-image">
                <img src="../assets/images/banner-img.png" alt="Teacher">
            </div>
        </section>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-value"><?php echo $total_courses; ?></div>
                <div class="stat-label">Cours Crees</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-value"><?php echo $total_students; ?></div>
                <div class="stat-label">Etudiants Inscrits</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-value"><?php echo $total_quiz; ?></div>
                _quiz; ?><div class="stat-label">Evaluations Creees</div>
            </div>
        </div>

       
        <!-- Profile Section -->
        <div class="profile-section">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo $initiale; ?>
                </div>
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($user_name); ?></h3>
                    <p><?php echo htmlspecialchars($user_email); ?></p>
                </div>
            </div>
            
            <div class="profile-details">
                <div class="profile-item">
                    <div class="profile-label">Nom complet</div>
                    <div class="profile-value"><?php echo htmlspecialchars($user_name); ?></div>
                </div>
                
                <div class="profile-item">
                    <div class="profile-label">Email</div>
                    <div class="profile-value"><?php echo htmlspecialchars($user_email); ?></div>
                </div>
                
                <div class="profile-item">
                    <div class="profile-label">Statut du compte</div>
                    <div class="profile-value" style="color: #22c55e;">
                        <i class="fas fa-check-circle"></i> Actif
                    </div>
                </div>
                
                <div class="profile-item">
                    <div class="profile-label">Derniere connexion</div>
                    <div class="profile-value"><?php echo htmlspecialchars($current_date_fr); ?></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2026 Marelle - Espace Enseignant. Tous droits reserves.</p>
    </footer>
</body>
</html>
