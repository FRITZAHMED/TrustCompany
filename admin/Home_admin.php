<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Vérifier l'authentification et le rôle
Auth::requireRole('admin');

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

// Récupérer les statistiques admin détaillées
try {
    // Nombre total d'utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre d'enseignants
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM enseignants");
    $total_teachers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre d'étudiants
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM etudiants");
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre de cours
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cours");
    $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre de quiz
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM quiz");
    $total_quiz = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Utilisateurs récents (derniers 5)
    $stmt = $pdo->query("SELECT u.id_user, u.nom, u.prenom, u.email, u.role, u.date_creation,
                         CASE 
                             WHEN e.id_enseignant IS NOT NULL THEN 'Enseignant'
                             WHEN et.id_etudiant IS NOT NULL THEN 'Etudiant'
                             ELSE 'Administrateur'
                         END as type_user
                         FROM users u
                         LEFT JOIN enseignants e ON u.id_user = e.id_user
                         LEFT JOIN etudiants et ON u.id_user = et.id_user
                         ORDER BY u.date_creation DESC LIMIT 5");
    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cours récents (derniers 3)
    $stmt = $pdo->query("SELECT c.*, u.nom as nom_enseignant, u.prenom as prenom_enseignant 
                         FROM cours c 
                         JOIN users u ON c.id_enseignant = u.id_user 
                         ORDER BY c.date_creation DESC LIMIT 3");
    $recent_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Utilisateurs actifs ce mois
    $stmt = $pdo->query("SELECT COUNT(DISTINCT id_user) as total FROM sessions WHERE date_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $active_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
} catch (PDOException $e) {
    $total_users = 0;
    $total_teachers = 0;
    $total_students = 0;
    $total_courses = 0;
    $total_quiz = 0;
    $recent_users = [];
    $recent_courses = [];
    $active_users = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Marelle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <style>
        :root {
            --primary: #1A2B6D;
            --primary-light: #2d4a9e;
            --secondary: #FF8C58;
            --accent: #FF6B7E;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1e293b;
            --gradient: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            --white: #ffffff;
            --gray-light: #f8fafc;
            --gray: #64748b;
            --shadow: 0 10px 40px rgba(26, 43, 109, 0.15);
            --shadow-hover: 0 20px 60px rgba(26, 43, 109, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gray-light);
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Header */
        .main-header {
            background: var(--gradient-primary);
            padding: 0;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            color: white;
        }

        .brand-logo {
            width: 55px;
            height: 55px;
            background: var(--gradient);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            box-shadow: 0 4px 15px rgba(255, 107, 126, 0.4);
        }

        .brand-text h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .brand-text span {
            font-size: 12px;
            opacity: 0.85;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-btn {
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-btn:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-2px);
        }

        .nav-btn-primary {
            background: var(--gradient);
            box-shadow: 0 4px 15px rgba(255, 107, 126, 0.4);
        }

        .nav-btn-primary:hover {
            box-shadow: 0 6px 25px rgba(255, 107, 126, 0.5);
        }

        /* Main Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 30px;
        }

        /* Welcome Hero */
        .welcome-hero {
            background: var(--gradient-primary);
            border-radius: 30px;
            padding: 60px;
            color: white;
            position: relative;
            overflow: hidden;
            margin-bottom: 50px;
            box-shadow: 0 20px 60px rgba(26, 43, 109, 0.3);
        }

        .welcome-hero::before {
            content: '';
            position: absolute;
            top: -100px;
            right: -100px;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        .welcome-hero::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,140,88,0.2) 0%, transparent 70%);
            pointer-events: none;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            max-width: 600px;
        }

        .welcome-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.2);
            padding: 8px 18px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .welcome-title {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .welcome-desc {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 30px;
        }

        .welcome-stats {
            display: flex;
            gap: 40px;
        }

        .welcome-stat {
            text-align: center;
        }

        .welcome-stat-num {
            font-size: 36px;
            font-weight: 800;
        }

        .welcome-stat-label {
            font-size: 14px;
            opacity: 0.85;
        }

        .welcome-visual {
            position: relative;
            z-index: 1;
        }

        .welcome-visual i {
            font-size: 200px;
            opacity: 0.25;
            color: white;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 50px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient);
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon-wrap {
            width: 65px;
            height: 65px;
            background: var(--gradient);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .stat-icon-wrap i {
            font-size: 28px;
            color: white;
        }

        .stat-value {
            font-size: 40px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-weight: 600;
            font-size: 14px;
        }

        /* Section Title */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: var(--secondary);
        }

        /* Quick Actions */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }

        .action-card {
            background: var(--white);
            border-radius: 24px;
            padding: 35px;
            box-shadow: var(--shadow);
            transition: all 0.4s ease;
            text-decoration: none;
            display: block;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            background: var(--gray-light);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: var(--primary);
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .action-card:hover .action-icon {
            background: var(--gradient);
            color: white;
        }

        .action-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .action-desc {
            color: var(--gray);
            font-size: 14px;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 50px;
        }

        .content-card {
            background: var(--white);
            border-radius: 24px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .card-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-title i {
            color: var(--secondary);
        }

        /* User List */
        .user-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .user-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px;
            background: var(--gray-light);
            border-radius: 16px;
            transition: all 0.3s;
        }

        .user-item:hover {
            background: #eef2f7;
            transform: translateX(8px);
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            font-size: 18px;
        }

        .user-avatar.admin { background: var(--danger); }
        .user-avatar.teacher { background: var(--warning); }
        .user-avatar.student { background: var(--info); }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 700;
            color: var(--dark);
            font-size: 15px;
        }

        .user-email {
            font-size: 13px;
            color: var(--gray);
        }

        .user-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .user-badge.admin { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .user-badge.teacher { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .user-badge.student { background: rgba(59, 130, 246, 0.1); color: var(--info); }

        /* Course List */
        .course-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .course-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px;
            background: var(--gray-light);
            border-radius: 16px;
            transition: all 0.3s;
        }

        .course-item:hover {
            background: #eef2f7;
            transform: translateX(8px);
        }

        .course-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .course-info {
            flex: 1;
        }

        .course-name {
            font-weight: 700;
            color: var(--dark);
            font-size: 15px;
        }

        .course-teacher {
            font-size: 13px;
            color: var(--gray);
        }

        /* Profile Section */
        .profile-card {
            background: var(--white);
            border-radius: 24px;
            padding: 35px;
            box-shadow: var(--shadow);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--gray-light);
        }

        .profile-avatar {
            width: 90px;
            height: 90px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 36px;
            font-weight: 700;
            box-shadow: 0 8px 25px rgba(255, 107, 126, 0.4);
        }

        .profile-info h3 {
            font-size: 24px;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .profile-info p {
            color: var(--gray);
        }

        .profile-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .profile-item {
            background: var(--gray-light);
            padding: 18px;
            border-radius: 14px;
        }

        .profile-label {
            font-size: 12px;
            color: var(--gray);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .profile-value {
            font-weight: 700;
            color: var(--primary);
            font-size: 15px;
        }

        .profile-value.success { color: var(--success); }
        .profile-value.danger { color: var(--danger); }

        /* Footer */
        .main-footer {
            background: var(--dark);
            color: white;
            padding: 30px;
            text-align: center;
            margin-top: 50px;
        }

        .main-footer p {
            opacity: 0.7;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .welcome-content {
                flex-direction: column;
                text-align: center;
            }
            
            .welcome-stats {
                justify-content: center;
            }
            
            .welcome-visual {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .container {
                padding: 20px;
            }
            
            .welcome-hero {
                padding: 30px;
            }
            
            .welcome-title {
                font-size: 32px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-content">
            <a href="Home_admin.php" class="brand">
                <div class="brand-logo">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="brand-text">
                    <h1>Marelle</h1>
                    <span>Administration</span>
                </div>
            </a>
            
            <nav class="header-nav">
                <a href="Tableau_de_bord_administrateur_v2.php" class="nav-btn nav-btn-primary">
                    <i class="fas fa-cogs"></i>
                    Dashboard
                </a>
                <a href="logout.php" class="nav-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Welcome Hero -->
        <section class="welcome-hero">
            <div class="welcome-content">
                <div class="welcome-text">
                    <div class="welcome-badge">
                        <i class="fas fa-shield-alt"></i>
                        Administration Marelle
                    </div>
                    <h1 class="welcome-title">Bienvenue, <?php echo htmlspecialchars($prenom); ?> !</h1>
                    <p class="welcome-desc">Gérez la plateforme, surveillez les activités et maintenez le système éducat</p>
                    
                    <div class="welcome-stats">
                        <div class="welcome-stat">
                            <div class="welcome-stat-num"><?php echo $total_users; ?></div>
                            <div class="welcome-stat-label">Utilisateurs</div>
                        </div>
                        <div class="welcome-stat">
                            <div class="welcome-stat-num"><?php echo $total_courses; ?></div>
                            <div class="welcome-stat-label">Cours</div>
                        </div>
                        <div class="welcome-stat">
                            <div class="welcome-stat-num"><?php echo $total_quiz; ?></div>
                            <div class="welcome-stat-label">Évaluations</div>
                        </div>
                    </div>
                </div>
                <div class="welcome-visual">
                    <i class="fas fa-crown"></i>
                </div>
            </div>
        </section>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon-wrap">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Utilisateurs</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon-wrap">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-value"><?php echo $total_teachers; ?></div>
                <div class="stat-label">Enseignants</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon-wrap">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-value"><?php echo $total_students; ?></div>
                <div class="stat-label">Étudiants</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon-wrap">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-value"><?php echo $total_courses; ?></div>
                <div class="stat-label">Cours</div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Users -->
            <div class="content-card">
                <h3 class="card-title">
                    <i class="fas fa-user-clock"></i>
                    Utilisateurs Récents
                </h3>
                
                <div class="user-list">
                    <?php foreach ($recent_users as $user): ?>
                    <div class="user-item">
                        <div class="user-avatar <?php echo strtolower($user['type_user']); ?>">
                            <?php echo strtoupper(substr($user['prenom'] ?? 'U', 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')); ?></div>
                            <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        <span class="user-badge <?php echo strtolower($user['type_user']); ?>">
                            <?php echo htmlspecialchars($user['type_user']); ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($recent_users)): ?>
                    <p style="color: var(--gray); text-align: center; padding: 30px;">Aucun utilisateur récent</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Courses -->
            <div class="content-card">
                <h3 class="card-title">
                    <i class="fas fa-book-open"></i>
                    Cours Récents
                </h3>
                
                <div class="course-list">
                    <?php foreach ($recent_courses as $course): ?>
                    <div class="course-item">
                        <div class="course-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="course-info">
                            <div class="course-name"><?php echo htmlspecialchars($course['titre']); ?></div>
                            <div class="course-teacher"><?php echo htmlspecialchars(($course['prenom_enseignant'] ?? '') . ' ' . ($course['nom_enseignant'] ?? '')); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($recent_courses)): ?>
                    <p style="color: var(--gray); text-align: center; padding: 30px;">Aucun cours récent</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Profile Section -->
        <div class="profile-card">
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
                    <div class="profile-label">Statut</div>
                    <div class="profile-value success">
                        <i class="fas fa-check-circle"></i> Actif
                    </div>
                </div>
                
                <div class="profile-item">
                    <div class="profile-label">Dernière connexion</div>
                    <div class="profile-value"><?php echo htmlspecialchars($current_date_fr); ?></div>
                </div>
                
                <div class="profile-item">
                    <div class="profile-label">Rôle</div>
                    <div class="profile-value danger">
                        Administrateur
                    </div>
                </div>
                
                <div class="profile-item">
                    <div class="profile-label">Plateforme</div>
                    <div class="profile-value">
                        Marelle v1.0
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="main-footer">
        <p>&copy; 2026 Marelle Administration. Tous droits réservés. | Système de gestion éducatif</p>
    </footer>
</body>
</html>
