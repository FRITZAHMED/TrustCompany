<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO (requis pour certaines fonctionnalités)
Auth::init($pdo);

// Synchroniser le rôle pour la compatibilité
if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

Auth::requireRole('admin');

$user_name = $_SESSION['user_name'] ?? 'Admin';
$user_email = $_SESSION['user_email'] ?? 'admin@example.com';
$initials = strtoupper(substr($user_name, 0, 2));

// Récupérer les statistiques
try {
    // Total utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total étudiants
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'ETUDIANT'");
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total enseignants
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'ENSEIGNANT'");
    $total_teachers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total cours
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cours");
    $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total quiz
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM quiz");
    $total_quiz = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total inscriptions
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inscriptions");
    $total_inscriptions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Utilisateurs récents (10 derniers)
    $stmt = $pdo->query("SELECT u.*, 
                         CASE 
                            WHEN u.role = 'ETUDIANT' THEN e.matricule
                            WHEN u.role = 'ENSEIGNANT' THEN ens.specialite
                            ELSE NULL
                         END as extra_info
                         FROM users u
                         LEFT JOIN etudiants e ON u.id_user = e.id_user
                         LEFT JOIN enseignants ens ON u.id_user = ens.id_user
                         ORDER BY u.date_creation DESC LIMIT 10");
    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
/* =========================
   SUPPRESSION UTILISATEUR
========================= */
if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    if ($id == $user_id_session) {
        die("Vous ne pouvez pas supprimer votre propre compte.");
    }

    // Supprimer tables liées (si pas de CASCADE)
    $pdo->prepare("DELETE FROM etudiants WHERE id_user=?")->execute([$id]);
    $pdo->prepare("DELETE FROM enseignants WHERE id_user=?")->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM users WHERE id_user=?");
    $stmt->execute([$id]);

    header("Location: Tableau_de_bord_administrateur_v2.php");
    exit;
}


/* =========================
   MODIFICATION UTILISATEUR
========================= */
if (isset($_POST['update_user'])) {

    $id = intval($_POST['id_user']);
    $prenom = $_POST['prenom'];
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $role = $_POST['role'];

    $stmt = $pdo->prepare("UPDATE users 
                           SET prenom=?, nom=?, email=?, role=? 
                           WHERE id_user=?");
    $stmt->execute([$prenom, $nom, $email, $role, $id]);

    header("Location: Tableau_de_bord_administrateur_v2.php");
    exit;
}


/* =========================
   RECUP USER A MODIFIER
========================= */
$edit_user = null;

if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user=?");
    $stmt->execute([$id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

    // Activités récentes
    $stmt = $pdo->query("SELECT 'inscription' as type, i.date_inscription as date, 
                         CONCAT(u.prenom, ' ', u.nom) as user_name, c.titre as course_title
                         FROM inscriptions i
                         JOIN etudiants e ON i.id_etudiant = e.id_etudiant
                         JOIN users u ON e.id_user = u.id_user
                         JOIN cours c ON i.id_cours = c.id_cours
                         ORDER BY i.date_inscription DESC LIMIT 5");
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $total_users = 0;
    $total_students = 0;
    $total_teachers = 0;
    $total_courses = 0;
    $total_quiz = 0;
    $total_inscriptions = 0;
    $recent_users = [];
    $recent_activities = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrateur - Marelle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1A2B6D;
            --primary-color: #1A2B6D;
            --secondary: #FF8C58;
            --secondary-color: #FF8C58;
            --accent: #FF6B7E;
            --accent-color: #FF6B7E;
            --success-color: #22C55E;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --gradient: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            --gradient-admin: linear-gradient(135deg, #0f172a 0%, var(--primary) 100%);
            --success: #22C55E;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1f2937;
            --gray: #6B7280;
            --white: #FFFFFF;
            --bg: #F9FAFB;
            --text-dark: #111827;
            --text-light: #6B7280;
            /* auxiliary colors for existing patterns */
            --blue-light: #DDEBFF;
            --orange-light: #FFF1ED;
            --green: #22C55E;
            --purple: #7C3AED;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--white);
            border-right: 1px solid #E5E7EB;
            padding: 24px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid #E5E7EB;
        }

        .logo-img {
            max-width: 50px;
        }

        .logo-text h2 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .logo-text p {
            font-size: 12px;
            color: var(--gray);
        }

        .nav-menu {
            list-style: none;
        }

        .nav-section {
            margin-bottom: 24px;
        }

        .nav-section-title {
            font-size: 11px;
            font-weight: 600;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            padding-left: 12px;
        }

        .nav-item {
            margin-bottom: 4px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-radius: 8px;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 14px;
            font-weight: 500;
        }

        .nav-link:hover {
            background: var(--blue-light);
            color: var(--purple);
        }

        .nav-link.active {
            background: var(--purple);
            color: white;
        }

        .nav-link i {
            width: 20px;
            text-align: center;
        }

        .user-profile {
            margin-top: auto;
            padding-top: 24px;
            border-top: 1px solid #E5E7EB;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--purple), var(--green));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .user-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .user-info p {
            font-size: 12px;
            color: var(--gray);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 32px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .header-left h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .header-left p {
            color: var(--gray);
            font-size: 14px;
        }

        .header-right {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding: 10px 16px 10px 40px;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            width: 300px;
            font-size: 14px;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .icon-btn {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 1px solid #E5E7EB;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }

        .icon-btn:hover {
            background: var(--blue-light);
        }

        .icon-btn .badge {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 18px;
            height: 18px;
            background: var(--green);
            border-radius: 50%;
            color: white;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid #E5E7EB;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-icon.purple {
            background: var(--blue-light);
            color: var(--purple);
        }

        .stat-icon.green {
            background: #DCFCE7;
            color: var(--green);
        }

        .stat-icon.orange {
            background: var(--orange-light);
            color: #F97316;
        }

        .stat-icon.blue {
            background: var(--blue-light);
            color: #3B82F6;
        }

        .stat-title {
            font-size: 14px;
            color: var(--gray);
            font-weight: 500;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 500;
        }

        .stat-change.positive {
            color: var(--green);
        }

        .stat-change.negative {
            color: #EF4444;
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }

        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid #E5E7EB;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .chart-filter {
            display: flex;
            gap: 8px;
        }

        .filter-btn {
            padding: 6px 12px;
            border: 1px solid #E5E7EB;
            background: white;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .filter-btn.active {
            background: var(--purple);
            color: white;
            border-color: var(--purple);
        }

        .chart-placeholder {
            height: 300px;
            background: linear-gradient(180deg, var(--blue-light) 0%, transparent 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
        }

        /* Recent Activity */
        .activity-list {
            list-style: none;
        }

        .activity-item {
            display: flex;
            gap: 12px;
            padding: 16px 0;
            border-bottom: 1px solid #E5E7EB;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .activity-icon.purple {
            background: var(--blue-light);
            color: var(--purple);
        }

        .activity-icon.green {
            background: #DCFCE7;
            color: var(--green);
        }

        .activity-icon.orange {
            background: var(--orange-light);
            color: #F97316;
        }

        .activity-content h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .activity-content p {
            font-size: 13px;
            color: var(--gray);
        }

        .activity-time {
            font-size: 12px;
            color: var(--gray);
            margin-left: auto;
            flex-shrink: 0;
        }

        /* Table */
        .table-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid #E5E7EB;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .btn-primary {
            padding: 10px 20px;
            background: var(--purple);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-primary:hover {
            background: #6D28D9;
            transform: translateY(-2px);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            text-align: left;
            padding: 12px;
            font-size: 13px;
            font-weight: 600;
            color: var(--gray);
            border-bottom: 1px solid #E5E7EB;
        }

        tbody td {
            padding: 16px 12px;
            font-size: 14px;
            border-bottom: 1px solid #E5E7EB;
        }

        tbody tr:hover {
            background: var(--bg);
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-cell-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--purple);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 13px;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge.success {
            background: #DCFCE7;
            color: var(--green);
        }

        .badge.warning {
            background: var(--orange-light);
            color: #F97316;
        }

        .badge.info {
            background: var(--blue-light);
            color: var(--purple);
        }

        .action-btns {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid #E5E7EB;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .action-btn:hover {
            background: var(--blue-light);
            color: var(--purple);
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <img src="../assets/images/gon.jpeg" alt="Educator Logo" class="logo-img">
                <div class="logo-text">
                    <h2>Educator</h2>
                    <p>Admin Panel</p>
                </div>
            </div>

            <nav class="nav-menu">
                <div class="nav-section">
                    <div class="nav-section-title">Menu Principal</div>
                    <ul>
                        <li class="nav-item">
                            <a href="#" class="nav-link active">
                                <i class="fas fa-home"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_users.php" class="nav-link">
                                <i class="fas fa-users"></i>
                                <span>Utilisateurs</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="fas fa-book"></i>
                                <span>Cours</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="fas fa-chart-line"></i>
                                <span>Statistiques</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Paramètres</div>
                    <ul>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="fas fa-cog"></i>
                                <span>Configuration</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="logout.php" class="nav-link">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Déconnexion</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="user-profile">
                <div class="user-avatar"><?php echo $initials; ?></div>
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($user_name); ?></h4>
                    <p>Administrateur</p>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <h1>Tableau de Bord</h1>
                    <p>Bienvenue, <?php echo htmlspecialchars($user_name); ?> 👋</p>
                </div>
                <div class="header-right">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher...">
                    </div>
                    <button class="icon-btn">
                        <i class="fas fa-bell"></i>
                        <span class="badge">3</span>
                    </button>
                    <button class="icon-btn">
                        <i class="fas fa-envelope"></i>
                        <span class="badge">5</span>
                    </button>
                </div>
            </header>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Utilisateurs</div>
                        </div>
                        <div class="stat-icon purple">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($total_users); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-info-circle"></i>
                        <span><?php echo $total_students; ?> étudiants, <?php echo $total_teachers; ?> enseignants</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Cours Disponibles</div>
                        </div>
                        <div class="stat-icon green">
                            <i class="fas fa-book-open"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($total_courses); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-language"></i>
                        <span>Cours de langues</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Quiz Créés</div>
                        </div>
                        <div class="stat-icon orange">
                            <i class="fas fa-clipboard-question"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($total_quiz); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-check-circle"></i>
                        <span>Évaluations actives</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Inscriptions</div>
                        </div>
                        <div class="stat-icon blue">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($total_inscriptions); ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-chart-line"></i>
                        <span>Étudiants inscrits</span>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Inscriptions Mensuelles</h3>
                        <div class="chart-filter">
                            <button class="filter-btn active">7J</button>
                            <button class="filter-btn">30J</button>
                            <button class="filter-btn">90J</button>
                        </div>
                    </div>
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-area fa-3x"></i>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Activité Récente</h3>
                    </div>
                    <ul class="activity-list">
                        <?php if (empty($recent_activities)): ?>
                        <li class="activity-item" style="justify-content: center; text-align: center; padding: 40px 0;">
                            <div style="color: var(--gray);">
                                <i class="fas fa-clock fa-2x" style="margin-bottom: 12px; opacity: 0.3;"></i>
                                <p>Aucune activité récente</p>
                            </div>
                        </li>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity): 
                                $time_diff = time() - strtotime($activity['date']);
                                if ($time_diff < 3600) {
                                    $time_str = floor($time_diff / 60) . ' min';
                                } elseif ($time_diff < 86400) {
                                    $time_str = floor($time_diff / 3600) . ' h';
                                } else {
                                    $time_str = floor($time_diff / 86400) . ' j';
                                }
                            ?>
                        <li class="activity-item">
                            <div class="activity-icon green">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="activity-content">
                                <h4>Nouvelle inscription</h4>
                                <p><?php echo htmlspecialchars($activity['user_name']); ?> s'est inscrit à <?php echo htmlspecialchars($activity['course_title']); ?></p>
                            </div>
                            <span class="activity-time">Il y a <?php echo $time_str; ?></span>
                        </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Users Table -->
            <div class="table-card">
                <div class="table-header">
                    <h3 class="chart-title">Utilisateurs Récents</h3>
                    <button class="btn-primary">
                        <i class="fas fa-plus"></i>
                        Ajouter Utilisateur
                    </button>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_users)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: var(--gray);">
                                <i class="fas fa-users fa-3x" style="margin-bottom: 16px; opacity: 0.3;"></i>
                                <p>Aucun utilisateur enregistré</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($recent_users as $user): 
                                $user_initials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
                                $role_display = [
                                    'ADMIN' => 'Administrateur',
                                    'ENSEIGNANT' => 'Enseignant',
                                    'ETUDIANT' => 'Étudiant'
                                ];
                                $role_badge = [
                                    'ADMIN' => 'warning',
                                    'ENSEIGNANT' => 'info',
                                    'ETUDIANT' => 'success'
                                ];
                            ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-cell-avatar"><?php echo $user_initials; ?></div>
                                    <span><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="badge <?php echo $role_badge[$user['role']]; ?>"><?php echo $role_display[$user['role']]; ?></span></td>
                            <td><span class="badge success">Actif</span></td>
                            <td>
                             <div class="action-btns">
                                <a href="?edit=<?php echo $user['id_user']; ?>" 
                                class="action-btn" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($edit_user): ?>
                                <div class="table-card" style="margin-top: 30px;">
                                    <h3>Modifier Utilisateur</h3>

                                    <form method="POST">
                                        <input type="hidden" name="id_user" value="<?= $edit_user['id_user'] ?>">

                                        <label>Prénom</label><br>
                                        <input type="text" name="prenom"
                                            value="<?= htmlspecialchars($edit_user['prenom']) ?>" required><br><br>

                                        <label>Nom</label><br>
                                        <input type="text" name="nom"
                                            value="<?= htmlspecialchars($edit_user['nom']) ?>" required><br><br>

                                        <label>Email</label><br>
                                        <input type="email" name="email"
                                            value="<?= htmlspecialchars($edit_user['email']) ?>" required><br><br>

                                        <label>Rôle</label><br>
                                        <select name="role">
                                            <option value="ADMIN" <?= $edit_user['role']=="ADMIN"?'selected':'' ?>>Administrateur</option>
                                            <option value="ENSEIGNANT" <?= $edit_user['role']=="ENSEIGNANT"?'selected':'' ?>>Enseignant</option>
                                            <option value="ETUDIANT" <?= $edit_user['role']=="ETUDIANT"?'selected':'' ?>>Étudiant</option>
                                        </select><br><br>

                                        <button type="submit" name="update_user" class="btn-primary">
                                            Mettre à jour
                                        </button>

                                        <a href="admin_dashboard.php" style="margin-left:10px;">Annuler</a>
                                    </form>
                                </div>
                                <?php endif; ?>


                                <a href="?delete=<?php echo $user['id_user']; ?>" 
                                class="action-btn"
                                onclick="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?');"
                                title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                             </div>

                            </td>
                        </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
