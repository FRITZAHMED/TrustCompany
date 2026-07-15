<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO (requis pour certaines fonctionnalités)
Auth::init($pdo);

// Synchroniser le rôle pour la compatibilité
if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

// Vérifier l'authentification et le rôle
Auth::requireRole('student');

// Récupérer informations utilisateur
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Étudiant';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : (isset($_SESSION['role']) ? $_SESSION['role'] : 'student');

// Préparer rôle affiché
$role_map = [
    'student' => 'Étudiant',
    'teacher' => 'Enseignant',
    'admin' => 'Administrateur'
];
$user_role_display = isset($role_map[$user_role]) ? $role_map[$user_role] : ucfirst($user_role);

// Calculer initiales
$parts = preg_split('/\\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
}
$initials = substr($initials, 0, 2);

// Préparer salutation courte (prénom si possible)
$first_name = explode(' ', trim($user_name))[0];

// Gestion de l'inscription à un cours (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'enroll') {
    $id_cours = intval($_POST['id_cours'] ?? 0);
    
    if ($id_cours > 0) {
        try {
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$user_id]);
            $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
            $id_etudiant = $etudiant ? $etudiant['id_etudiant'] : 0;
            
            if ($id_etudiant > 0) {
                // Vérifier si déjà inscrit
                $stmt = $pdo->prepare("SELECT id_inscription FROM inscriptions WHERE id_etudiant = ? AND id_cours = ?");
                $stmt->execute([$id_etudiant, $id_cours]);
                
                if (!$stmt->fetch()) {
                    // Inscrire l'étudiant
                    $stmt = $pdo->prepare("INSERT INTO inscriptions (id_etudiant, id_cours, date_inscription) VALUES (?, ?, CURDATE())");
                    $stmt->execute([$id_etudiant, $id_cours]);
                    $enrollment_success = true;
                }
            }
        } catch (PDOException $e) {
            $enrollment_error = $e->getMessage();
        }
    }
}

// Gestion de la désinscription (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'unenroll') {
    $id_cours = intval($_POST['id_cours'] ?? 0);
    
    if ($id_cours > 0) {
        try {
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$user_id]);
            $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
            $id_etudiant = $etudiant ? $etudiant['id_etudiant'] : 0;
            
            if ($id_etudiant > 0) {
                $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id_etudiant = ? AND id_cours = ?");
                $stmt->execute([$id_etudiant, $id_cours]);
                $unenrollment_success = true;
            }
        } catch (PDOException $e) {
            $unenrollment_error = $e->getMessage();
        }
    }
}

// Récupérer l'ID étudiant
try {
    $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
    $stmt->execute([$user_id]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
    $id_etudiant = $etudiant ? $etudiant['id_etudiant'] : 0;
    
    // Statistiques de l'étudiant
    // Nombre de cours inscrits
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM inscriptions WHERE id_etudiant = ?");
    $stmt->execute([$id_etudiant]);
    $total_enrolled = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre de quiz passés
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tentatives WHERE id_etudiant = ?");
    $stmt->execute([$id_etudiant]);
    $total_attempts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Moyenne générale
    $stmt = $pdo->prepare("SELECT AVG(r.note) as moyenne FROM resultats r 
                          JOIN tentatives t ON r.id_tentative = t.id_tentative 
                          WHERE t.id_etudiant = ?");
    $stmt->execute([$id_etudiant]);
    $avg_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $average_score = $avg_result['moyenne'] ? round($avg_result['moyenne'], 1) : 0;
    
    // Mes cours inscrits
    $stmt = $pdo->prepare("SELECT c.*, i.date_inscription, 
                          (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz
                          FROM cours c
                          JOIN inscriptions i ON c.id_cours = i.id_cours
                          WHERE i.id_etudiant = ?
                          ORDER BY i.date_inscription DESC");
    $stmt->execute([$id_etudiant]);
    $my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cours disponibles (non inscrits)
    $stmt = $pdo->prepare("SELECT c.*, 
                          (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits
                          FROM cours c
                          WHERE c.id_cours NOT IN (
                              SELECT id_cours FROM inscriptions WHERE id_etudiant = ?
                          )
                          ORDER BY c.date_creation DESC");
    $stmt->execute([$id_etudiant]);
    $available_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cours PDF disponibles
    $stmt = $pdo->prepare("SELECT c.* FROM cours c WHERE c.pdf_path IS NOT NULL AND c.pdf_path != '' ORDER BY c.date_creation DESC");
    $stmt->execute();
    $pdf_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Quiz disponibles pour mes cours
    $stmt = $pdo->prepare("SELECT q.*, c.titre as course_title,
                          (SELECT COUNT(*) FROM tentatives WHERE id_quiz = q.id_quiz AND id_etudiant = ?) as nb_tentatives
                          FROM quiz q
                          JOIN cours c ON q.id_cours = c.id_cours
                          JOIN inscriptions i ON c.id_cours = i.id_cours
                          WHERE i.id_etudiant = ?
                          AND q.date_fin >= NOW()
                          ORDER BY q.date_debut ASC
                          LIMIT 10");
    $stmt->execute([$id_etudiant, $id_etudiant]);
    $available_quiz = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Quiz disponibles dans les cours non encore inscrits
    $stmt = $pdo->prepare("SELECT q.*, c.titre as course_title
                          FROM quiz q
                          JOIN cours c ON q.id_cours = c.id_cours
                          WHERE c.id_cours NOT IN (
                              SELECT id_cours FROM inscriptions WHERE id_etudiant = ?
                          )
                          AND q.date_fin >= NOW()
                          ORDER BY q.date_debut ASC
                          LIMIT 10");
    $stmt->execute([$id_etudiant]);
    $quiz_non_inscrits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mes résultats récents
    $stmt = $pdo->prepare("SELECT r.*, t.date_fin, q.titre as quiz_title, c.titre as course_title
                          FROM resultats r
                          JOIN tentatives t ON r.id_tentative = t.id_tentative
                          JOIN quiz q ON t.id_quiz = q.id_quiz
                          JOIN cours c ON q.id_cours = c.id_cours
                          WHERE t.id_etudiant = ?
                          ORDER BY t.date_fin DESC
                          LIMIT 10");
    $stmt->execute([$id_etudiant]);
    $my_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer le classement de l'étudiant
    $stmt = $pdo->query("SELECT 
                        e.id_etudiant,
                        CONCAT(u.prenom, ' ', u.nom) as nom_complet,
                        AVG(r.note) as moyenne,
                        COUNT(DISTINCT t.id_tentative) as nb_quiz_passes
                        FROM etudiants e
                        JOIN users u ON e.id_user = u.id_user
                        LEFT JOIN tentatives t ON e.id_etudiant = t.id_etudiant
                        LEFT JOIN resultats r ON t.id_tentative = r.id_tentative
                        GROUP BY e.id_etudiant
                        HAVING nb_quiz_passes > 0
                        ORDER BY moyenne DESC, nb_quiz_passes DESC");
    $classement_general = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Trouver la position de l'étudiant
    $position = 0;
    $total_etudiants = count($classement_general);
    foreach ($classement_general as $index => $etud) {
        if ($etud['id_etudiant'] == $id_etudiant) {
            $position = $index + 1;
            break;
        }
    }
    
} catch (PDOException $e) {
    $id_etudiant = 0;
    $total_enrolled = 0;
    $total_attempts = 0;
    $average_score = 0;
    $my_courses = [];
    $available_courses = [];
    $available_quiz = [];
    $my_results = [];
    $classement_general = [];
    $position = 0;
    $total_etudiants = 0;
    $pdf_courses = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Étudiant - Marelle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1A2B6D;
            --primary-color: #1A2B6D;
            --secondary: #FF8C58;
            --secondary-color: #FF8C58;
            --accent: #FF6B7E;
            --accent-color: #FF6B7E;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --gradient: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%);
            --white: #ffffff;
            --gray-light: #f8f9fa;
            --gray: #6c757d;
            --shadow: 0 10px 40px rgba(26, 43, 109, 0.15);
            --shadow-hover: 0 15px 50px rgba(26, 43, 109, 0.25);
            --sidebar-width: 250px;
            --header-height: 70px;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color:#f5f7fa; color:#333; line-height:1.6; display:flex; min-height:100vh; }
        .sidebar { width:var(--sidebar-width); background-color:var(--secondary-color); color:white; display:flex; flex-direction:column; box-shadow:2px 0 5px rgba(0,0,0,0.1); position:fixed; height:100vh; overflow-y:auto; }
        .logo{ padding:20px; text-align:center; border-bottom:1px solid rgba(255,255,255,0.1); }
        .logo-img{ max-width:80px; margin-bottom:10px; }
        .logo h1{ font-size:1.5rem; color:white; margin:0; }
        .logo span{ color:var(--primary); }
        .nav-menu{ flex-grow:1; padding:20px 0;} .menu-item{ display:flex; align-items:center; padding:15px 20px; color:#bdc3c7; text-decoration:none; transition:all .3s; border-left:4px solid transparent;} .menu-item:hover, .menu-item.active{ background-color: rgba(52,152,219,0.1); color:white; border-left-color:var(--primary);} .menu-item i{ margin-right:10px; width:20px; text-align:center; }
        .user-profile{ padding:20px; border-top:1px solid rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:space-between; }
        .user-avatar{ width:40px; height:40px; border-radius:50%; background-color:var(--primary); display:flex; align-items:center; justify-content:center; margin-right:10px; font-weight:bold; }
        .user-info{ flex:1; }
        .user-info h4{ font-size:.9rem; margin-bottom:5px; }
        .user-info p{ font-size:.8rem; color:#bdc3c7; }
        .logout-btn{ background:none; border:none; color:#bdc3c7; cursor:pointer; font-size:1.2rem; padding:5px; transition:color .3s; }
        .logout-btn:hover{ color:var(--accent-color); }
        .main-content{ flex-grow:1; display:flex; flex-direction:column; overflow:hidden; margin-left:var(--sidebar-width); width:calc(100% - var(--sidebar-width)); }
        .header{ height:var(--header-height); background-color:white; box-shadow:0 2px 5px rgba(0,0,0,0.05); display:flex; align-items:center; justify-content:space-between; padding:0 30px; position:sticky; top:0; z-index:99; }
        .header h2{ color:var(--secondary-color); }
        .header-actions{ display:flex; align-items:center; gap:15px; }
        .notification{ position:relative; cursor:pointer; }
        .notification-badge{ position:absolute; top:-5px; right:-5px; background-color:var(--accent-color); color:white; border-radius:50%; width:18px; height:18px; font-size:.7rem; display:flex; align-items:center; justify-content:center; }
        .content{ flex-grow:1; padding:30px; overflow-y:auto; }
        .welcome-banner{ background:var(--gradient-primary); color:white; padding:30px; border-radius:10px; margin-bottom:30px; }
        .welcome-banner h1{ font-size:2rem; margin-bottom:10px; }
        .stats-cards{ display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:20px; margin-bottom:30px; }
        .stat-card{ background:white; padding:20px; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); display:flex; align-items:center; gap:15px; transition:transform .3s; }
        .stat-card:hover{ transform:translateY(-5px); }
        .stat-icon{ width:60px; height:60px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.8rem; color:white; }
        .stat-icon.enrolled{ background-color:var(--primary); }
        .stat-icon.progress{ background-color:var(--success-color); }
        .stat-icon.completed{ background-color:#3b82f6; }
        .stat-icon.score{ background-color:var(--warning-color); }
        .stat-info h3{ font-size:1.8rem; margin-bottom:5px; }
        .stat-info p{ color:#6c757d; font-size:.9rem; }
        .section{ display:none; }
        .section.active{ display:block; }
        .course-card{ background:white; padding:20px; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); margin-bottom:20px; transition:transform .3s; }
        .course-card:hover{ transform:translateY(-3px); box-shadow:0 4px 10px rgba(0,0,0,0.15); }
        .course-header{ display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; }
        .course-title{ font-size:1.3rem; font-weight:600; color:var(--dark-color); }
        .course-badge{ padding:5px 15px; border-radius:20px; font-size:.8rem; font-weight:600; }
        .badge-primary{ background-color:#e3f2fd; color:var(--primary); }
        .badge-success{ background-color:#dcfce7; color:var(--success-color); }
        .badge-warning{ background-color:#fef3c7; color:#f59e0b; }
        .course-description{ color:#6c757d; margin-bottom:15px; }
        .course-footer{ display:flex; justify-content:space-between; align-items:center; }
        .btn{ padding:10px 20px; border:none; border-radius:8px; cursor:pointer; font-size:.9rem; transition:all .3s; display:inline-flex; align-items:center; gap:8px; }
        .btn-primary{ background-color:var(--primary); color:white; }
        .btn-primary:hover{ background-color:var(--secondary-color); }
        .btn-success{ background-color:var(--success-color); color:white; }
        .btn-success:hover{ background-color:#16a34a; }
        .btn-outline{ background-color:transparent; border:1px solid var(--primary); color:var(--primary); }
        .btn-outline:hover{ background-color:var(--primary); color:white; }
        .empty-state{ text-align:center; padding:60px 20px; color:#6c757d; }
        .empty-state i{ font-size:4rem; margin-bottom:20px; opacity:0.3; }
        .empty-state p{ font-size:1.1rem; margin-bottom:20px; }
        .search-input{ width:260px; padding:8px 12px; border-radius:8px; border:1px solid #e0e0e0; font-size:.95rem; }
        @media (max-width: 768px) {
            .sidebar{ transform:translateX(-100%); }
            .main-content{ margin-left:0; width:100%; }
            .stats-cards{ grid-template-columns:1fr; }
            .search-input{ width:100%; margin-top:8px; }
        }
    </style>
</head>
<body>
    <!-- Sidebar Statique -->
    <div class="sidebar">
        <div class="logo">
            <img src="../assets/images/Logo1.jpeg" alt="Educator Logo" class="logo-img">
            <h1>Educator</h1>
        </div>
        
        <div class="nav-menu">
            <a href="#" class="menu-item active" data-target="dashboard">
                <i class="fas fa-home"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="#" class="menu-item" data-target="available-courses">
                <i class="fas fa-user-plus"></i>
                <span>Cours disponibles</span>
            </a>
            <a href="#" class="menu-item" data-target="pdf-courses">
                <i class="fas fa-file-pdf"></i>
                <span>Mes Documents PDF</span>
            </a>
            <a href="#" class="menu-item" data-target="quiz">
                <i class="fas fa-clipboard-check"></i>
                <span>Mes évaluations</span>
            </a>
            <a href="#" class="menu-item" data-target="results">
                <i class="fas fa-chart-bar"></i>
                <span>Mes résultats</span>
            </a>
        </div>
        
        <div class="user-profile">
            <div style="display:flex; align-items:center; gap:10px;">
                <div class="user-avatar"><?php echo htmlspecialchars($initials); ?></div>
                <div class="user-info">
                    <h4><?php echo htmlspecialchars($user_name); ?></h4>
                    <p><?php echo htmlspecialchars($user_role_display); ?></p>
                </div>
            </div>
            <form method="POST" action="logout.php">
                <button class="logout-btn" id="logoutBtn" title="Déconnexion" type="submit">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h2>Tableau de Bord Étudiant</h2>
            <div class="header-actions">
                <div class="notification">
                    <i class="fas fa-bell"></i>
                    <div class="notification-badge">3</div>
                </div>
                <div class="current-date">
                    <i class="far fa-calendar"></i>
                    <span id="current-date"><?php echo date('d F Y'); ?></span>
                </div>
                <div style="margin-left:16px;">
                    <input id="searchInput" class="search-input" type="search" placeholder="Rechercher cours..." aria-label="Recherche">
                </div>
            </div>
        </div>
        
        <!-- Content -->
        <div class="content">
            
            <!-- Formulaires cachés pour inscription/désinscription -->
            <form id="enrollForm" method="POST" style="display:none;">
                <input type="hidden" name="action" value="enroll">
                <input type="hidden" name="id_cours" id="enroll_course_id" value="">
            </form>
            <form id="unenrollForm" method="POST" style="display:none;">
                <input type="hidden" name="action" value="unenroll">
                <input type="hidden" name="id_cours" id="unenroll_course_id" value="">
            </form>
            
            <!-- Dashboard Section -->
            <div class="section active" id="dashboard">
                
                <?php if (isset($enrollment_success)): ?>
                <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #bbf7d0;">
                    <i class="fas fa-check-circle"></i> <strong>Inscription réussie !</strong> Vous êtes maintenant inscrit à ce cours.
                </div>
                <?php endif; ?>
                
                <?php if (isset($unenrollment_success)): ?>
                <div style="background: #fef3c7; color: #92400e; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                    <i class="fas fa-info-circle"></i> <strong>Désinscription réussie.</strong> Vous avez été désinscrit de ce cours.
                </div>
                <?php endif; ?>
                
                <div class="welcome-banner">
                    <h1>Bonjour, <?php echo htmlspecialchars($first_name); ?> !</h1>
                    <p>Bienvenue sur votre tableau de bord. Continuez votre progression dans vos cours de langues !</p>
                </div>
                
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-icon enrolled">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="stat-info">
                            <h3 id="enrolled-courses"><?php echo $total_enrolled; ?></h3>
                            <p>Cours suivis</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon progress">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3 id="in-progress-courses"><?php echo $total_attempts; ?></h3>
                            <p>Évaluations complétées</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon completed">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-info">
                            <h3 id="completed-courses"><?php echo count($available_courses); ?></h3>
                            <p>Cours disponibles</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon score">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-info">
                            <h3 id="average-score"><?php echo $average_score; ?>/20</h3>
                            <p>Moyenne aux évaluations</p>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions for Students -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;">
                    <a href="#" onclick="showSection('available-courses')" style="background: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%); color: white; padding: 20px; border-radius: 12px; text-decoration: none; text-align: center; transition: all 0.3s;">
                        <i class="fas fa-search" style="font-size: 24px; margin-bottom: 10px;"></i>
                        <div style="font-weight: 600;">Découvrir des cours</div>
                    </a>
                    <a href="#" onclick="showSection('quiz')" style="background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%); color: white; padding: 20px; border-radius: 12px; text-decoration: none; text-align: center; transition: all 0.3s;">
                        <i class="fas fa-clipboard-check" style="font-size: 24px; margin-bottom: 10px;"></i>
                        <div style="font-weight: 600;">Faire une évaluation</div>
                    </a>
                    <a href="#" onclick="showSection('pdf-courses')" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); color: white; padding: 20px; border-radius: 12px; text-decoration: none; text-align: center; transition: all 0.3s;">
                        <i class="fas fa-file-pdf" style="font-size: 24px; margin-bottom: 10px;"></i>
                        <div style="font-weight: 600;">Mes Documents PDF</div>
                    </a>
                    <a href="#" onclick="showSection('results')" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; padding: 20px; border-radius: 12px; text-decoration: none; text-align: center; transition: all 0.3s;">
                        <i class="fas fa-chart-bar" style="font-size: 24px; margin-bottom: 10px;"></i>
                        <div style="font-weight: 600;">Voir mes résultats</div>
                    </a>
                </div>
            </div>

            <!-- Cours Disponibles Section -->
            <div class="section" id="available-courses">
                <h2 style="margin-bottom:20px;">Cours Disponibles</h2>
                <?php if (empty($available_courses)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>Vous êtes inscrit à tous les cours disponibles !</p>
                </div>
                <?php else: ?>
                    <?php foreach ($available_courses as $course): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3 class="course-title"><?php echo htmlspecialchars($course['titre']); ?></h3>
                            <span class="course-badge badge-primary"><?php echo $course['nb_inscrits']; ?> inscrits</span>
                        </div>
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                        <div class="course-footer">
                            <div>
                                <i class="fas fa-language"></i> Cours de langue
                            </div>
                            <button class="btn btn-success" onclick="enrollCourse(<?php echo $course['id_cours']; ?>)">
                                <i class="fas fa-user-plus"></i> S'inscrire
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Cours PDF Section -->
            <div class="section" id="pdf-courses">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h2 style="margin:0;"><i class="fas fa-file-pdf"></i> Mes Documents PDF</h2>
                    <?php if (in_array($user_role, ['admin', 'teacher'])): ?>
                    <a href="ajouter_cours_pdf.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Ajouter un cours PDF
                    </a>
                    <?php endif; ?>
                </div>
                <p style="color: #666; margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> Consultez vos cours au format PDF. Cliquez sur "Télécharger" pour ouvrir ou enregistrer le document.
                </p>
                <?php if (empty($pdf_courses)): ?>
                <div class="empty-state">
                    <i class="fas fa-file-pdf"></i>
                    <p>Aucun document PDF disponible pour le moment</p>
                </div>
                <?php else: ?>
                    <?php foreach ($pdf_courses as $course): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3 class="course-title"><i class="fas fa-file-pdf" style="color: #e53935;"></i> <?php echo htmlspecialchars($course['titre']); ?></h3>
                            <span class="course-badge badge-warning">PDF</span>
                        </div>
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                        <div class="course-footer">
                            <div>
                                <i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($course['date_creation'])); ?>
                            </div>
                            <?php if (!empty($course['pdf_path'])): ?>
                            <a href="voir_cours_pdf.php?file=<?php echo urlencode($course['pdf_path']); ?>&title=<?php echo urlencode($course['titre']); ?>" target="_blank" class="btn btn-outline">
                                <i class="fas fa-eye"></i> Voir
                            </a>
                            <a href="<?php echo htmlspecialchars($course['pdf_path']); ?>" download class="btn btn-primary">
                                <i class="fas fa-download"></i> Télécharger
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Quiz Section -->
            <div class="section" id="quiz">
                <h2 style="margin-bottom:20px;">Évaluations Disponibles</h2>
                
                <?php if (!empty($available_quiz)): ?>
                <h3 style="color: var(--primary); margin-bottom: 15px;"><i class="fas fa-book"></i> Mes évaluations (cours auxqu je suis inscrit)</h3>
                <p style="color: #666; margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> Voici les évaluations (quiz) disponibles pour vos cours inscrits. 
                    Cliquez sur "Commencer" pour démarrer une évaluation.
                </p>
                    <?php foreach ($available_quiz as $quiz): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3 class="course-title"><?php echo htmlspecialchars($quiz['titre']); ?></h3>
                            <span class="course-badge badge-warning"><?php echo $quiz['duree_minutes']; ?> min</span>
                        </div>
                        <p class="course-description">
                            <strong>Cours:</strong> <?php echo htmlspecialchars($quiz['course_title']); ?><br>
                            <?php echo htmlspecialchars($quiz['description']); ?>
                        </p>
                        <div class="course-footer">
                            <div>
                                <i class="fas fa-calendar"></i> 
                                <?php if (strtotime($quiz['date_debut']) > time()): ?>
                                    Disponible à partir du <?php echo date('d/m/Y H:i', strtotime($quiz['date_debut'])); ?>
                                <?php else: ?>
                                    Disponible jusqu'au <?php echo date('d/m/Y', strtotime($quiz['date_fin'])); ?>
                                <?php endif; ?>
                                <?php if ($quiz['nb_tentatives'] > 0): ?>
                                <span style="margin-left:15px;"><i class="fas fa-redo"></i> <?php echo $quiz['nb_tentatives']; ?> tentative(s)</span>
                                <?php endif; ?>
                            </div>
                            <?php if (strtotime($quiz['date_debut']) <= time() && strtotime($quiz['date_fin']) >= time()): ?>
                            <button class="btn btn-primary" onclick="startQuiz(<?php echo $quiz['id_quiz']; ?>)">
                                <i class="fas fa-play"></i> Commencer l'évaluation
                            </button>
                            <?php else: ?>
                            <button class="btn btn-outline" disabled style="opacity: 0.6; cursor: not-allowed;">
                                <i class="fas fa-clock"></i> Non disponible
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (!empty($quiz_non_inscrits)): ?>
                <h3 style="color: var(--primary); margin: 30px 0 15px 0;"><i class="fas fa-lock"></i> Évaluations d'autres cours</h3>
                <p style="color: #666; margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> Ces évaluations appartiennent à des cours auxquels vous n'êtes pas inscrit. 
                    Inscrivez-vous au cours pour accéder à ces évaluations.
                </p>
                    <?php foreach ($quiz_non_inscrits as $quiz): ?>
                    <div class="course-card" style="border-left: 4px solid var(--gray);">
                        <div class="course-header">
                            <h3 class="course-title"><?php echo htmlspecialchars($quiz['titre']); ?></h3>
                            <span class="course-badge badge-primary"><?php echo $quiz['duree_minutes']; ?> min</span>
                        </div>
                        <p class="course-description">
                            <strong>Cours:</strong> <?php echo htmlspecialchars($quiz['course_title']); ?><br>
                            <?php echo htmlspecialchars($quiz['description']); ?>
                        </p>
                        <div class="course-footer">
                            <div>
                                <i class="fas fa-calendar"></i> 
                                <?php if (strtotime($quiz['date_debut']) > time()): ?>
                                    Disponible à partir du <?php echo date('d/m/Y H:i', strtotime($quiz['date_debut'])); ?>
                                <?php else: ?>
                                    Disponible jusqu'au <?php echo date('d/m/Y', strtotime($quiz['date_fin'])); ?>
                                <?php endif; ?>
                            </div>
                            <button class="btn btn-primary" onclick="startQuiz(<?php echo $quiz['id_quiz']; ?>)">
                                <i class="fas fa-play"></i> Faire le quiz
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (empty($available_quiz) && empty($quiz_non_inscrits)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-question"></i>
                    <p>Aucune évaluation disponible pour le moment</p>
                    <p style="font-size:0.9rem;">Inscrivez-vous à des cours pour accéder aux évaluations</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Résultats Section -->
            <div class="section" id="results">
                <h2 style="margin-bottom:20px;">Mes Résultats aux Évaluations</h2>
                <p style="color: #666; margin-bottom: 20px;">
                    <i class="fas fa-chart-line"></i> Consultez vos performances aux évaluations passées.
                </p>
                
                <!-- Statistiques et Classement -->
                <?php if ($total_attempts > 0): ?>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:20px; margin-bottom:30px;">
                    <!-- Carte Moyenne -->
                    <div class="course-card" style="background:linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%); color:white;">
                        <div style="text-align:center; padding:20px;">
                            <i class="fas fa-star" style="font-size:3rem; margin-bottom:15px;"></i>
                            <h3 style="font-size:3rem; margin:10px 0;"><?php echo $average_score; ?>/20</h3>
                            <p style="font-size:1.2rem; opacity:0.9;">Moyenne Générale</p>
                            <p style="font-size:0.9rem; opacity:0.8; margin-top:10px;">
                                <?php echo $total_attempts; ?> quiz passé<?php echo $total_attempts > 1 ? 's' : ''; ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Carte Classement -->
                    <div class="course-card" style="background:linear-gradient(135deg, #1A2B6D 0%, #2d4a9e 100%); color:white;">
                        <div style="text-align:center; padding:20px;">
                            <i class="fas fa-trophy" style="font-size:3rem; margin-bottom:15px;"></i>
                            <h3 style="font-size:3rem; margin:10px 0;">
                                <?php if ($position > 0): ?>
                                    #<?php echo $position; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </h3>
                            <p style="font-size:1.2rem; opacity:0.9;">Classement</p>
                            <p style="font-size:0.9rem; opacity:0.8; margin-top:10px;">
                                Sur <?php echo $total_etudiants; ?> étudiant<?php echo $total_etudiants > 1 ? 's' : ''; ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Carte Taux de Réussite -->
                    <?php 
                    $nb_reussis = 0;
                    foreach ($my_results as $result) {
                        if ($result['statut'] == 'REUSSI') $nb_reussis++;
                    }
                    $taux_reussite = $total_attempts > 0 ? round(($nb_reussis / $total_attempts) * 100) : 0;
                    ?>
                    <div class="course-card" style="background:linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%); color:white;">
                        <div style="text-align:center; padding:20px;">
                            <i class="fas fa-check-circle" style="font-size:3rem; margin-bottom:15px;"></i>
                            <h3 style="font-size:3rem; margin:10px 0;"><?php echo $taux_reussite; ?>%</h3>
                            <p style="font-size:1.2rem; opacity:0.9;">Taux de Réussite</p>
                            <p style="font-size:0.9rem; opacity:0.8; margin-top:10px;">
                                <?php echo $nb_reussis; ?> / <?php echo $total_attempts; ?> quiz réussis
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Tableau de Classement -->
                <?php if (!empty($classement_general)): ?>
                <div class="course-card" style="margin-bottom:30px;">
                    <h3 style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                        <i class="fas fa-ranking-star"></i> Classement Général
                    </h3>
                    <table style="width:100%; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#f3f4f6;">
                                <th style="padding:12px; text-align:left; border-bottom:2px solid #e5e7eb;">Position</th>
                                <th style="padding:12px; text-align:left; border-bottom:2px solid #e5e7eb;">Étudiant</th>
                                <th style="padding:12px; text-align:center; border-bottom:2px solid #e5e7eb;">Moyenne</th>
                                <th style="padding:12px; text-align:center; border-bottom:2px solid #e5e7eb;">Quiz Passés</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classement_general as $index => $etud): 
                                $is_current = ($etud['id_etudiant'] == $id_etudiant);
                                $bg_color = $is_current ? 'background:#e0f2fe;' : '';
                                $medal = '';
                                if ($index == 0) $medal = '🥇';
                                elseif ($index == 1) $medal = '🥈';
                                elseif ($index == 2) $medal = '🥉';
                            ?>
                            <tr style="<?php echo $bg_color; ?>">
                                <td style="padding:12px; border-bottom:1px solid #e5e7eb; font-weight:<?php echo $is_current ? 'bold' : 'normal'; ?>;">
                                    <?php echo $medal; ?> #<?php echo $index + 1; ?>
                                </td>
                                <td style="padding:12px; border-bottom:1px solid #e5e7eb; font-weight:<?php echo $is_current ? 'bold' : 'normal'; ?>;">
                                    <?php echo htmlspecialchars($etud['nom_complet']); ?>
                                    <?php if ($is_current): ?>
                                        <span style="color:#3b82f6; font-size:0.9rem;"> (Vous)</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:12px; text-align:center; border-bottom:1px solid #e5e7eb; font-weight:<?php echo $is_current ? 'bold' : 'normal'; ?>;">
                                    <?php echo round($etud['moyenne'], 1); ?>/20
                                </td>
                                <td style="padding:12px; text-align:center; border-bottom:1px solid #e5e7eb;">
                                    <?php echo $etud['nb_quiz_passes']; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <!-- Historique des Résultats -->
                <h3 style="margin-bottom:20px;">Historique des Quiz</h3>
                <?php if (empty($my_results)): ?>
                <div class="empty-state">
                    <i class="fas fa-chart-bar"></i>
                    <p>Vous n'avez pas encore de résultats</p>
                    <p style="font-size:0.9rem;">Passez des quiz pour voir vos résultats ici</p>
                </div>
                <?php else: ?>
                    <?php foreach ($my_results as $result): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3 class="course-title"><?php echo htmlspecialchars($result['quiz_title']); ?></h3>
                            <span class="course-badge <?php echo $result['statut'] == 'REUSSI' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo $result['statut'] == 'REUSSI' ? 'Réussi' : 'Échoué'; ?>
                            </span>
                        </div>
                        <p class="course-description">
                            <strong>Cours:</strong> <?php echo htmlspecialchars($result['course_title']); ?><br>
                            <strong>Note:</strong> <?php echo $result['note']; ?>/20<br>
                            <strong>Mention:</strong> <?php echo htmlspecialchars($result['mention']); ?>
                        </p>
                        <div class="course-footer">
                            <div>
                                <i class="fas fa-calendar"></i> Passé le <?php echo date('d/m/Y H:i', strtotime($result['date_fin'])); ?>
                            </div>
                            <button class="btn btn-outline" onclick="viewDetails(<?php echo $result['id_resultat']; ?>)">
                                <i class="fas fa-eye"></i> Détails
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function(){
            // Tab navigation
            document.querySelectorAll('.menu-item').forEach(function(el){
                el.addEventListener('click', function(e){
                    e.preventDefault();
                    document.querySelectorAll('.menu-item').forEach(m=>m.classList.remove('active'));
                    el.classList.add('active');
                    const target = el.getAttribute('data-target');
                    showSection(target);
                });
            });

            // current date en français court
            const dateEl = document.getElementById('current-date');
            if(dateEl){
                const now = new Date();
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                dateEl.textContent = now.toLocaleDateString('fr-FR', options);
            }

            // Recherche en temps réel
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                const filterCards = () => {
                    const q = searchInput.value.trim().toLowerCase();
                    document.querySelectorAll('.course-card').forEach(card => {
                        const text = (card.textContent || '').toLowerCase();
                        if (q === '' || text.indexOf(q) !== -1) {
                            card.style.display = '';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                };

                searchInput.addEventListener('input', filterCards);
                searchInput.addEventListener('search', filterCards);
            }
        });

        function showSection(sectionId) {
            document.querySelectorAll('.section').forEach(s=>s.classList.remove('active'));
            const section = document.getElementById(sectionId);
            if(section) section.classList.add('active');
        }

        // Fonction pour s'inscrire à un cours
        function enrollCourse(id_cours) {
            if (confirm('Voulez-vous vous inscrire à ce cours ?')) {
                document.getElementById('enroll_course_id').value = id_cours;
                document.getElementById('enrollForm').submit();
            }
        }

        // Fonction pour continuer un cours (afficher les quiz)
        function continueCourse(id_cours) {
            showSection('quiz');
        }

        // Fonction pour se désinscrire d'un cours
        function unenrollCourse(id_cours) {
            if (confirm('Voulez-vous vraiment vous désinscrire de ce cours ?')) {
                document.getElementById('unenroll_course_id').value = id_cours;
                document.getElementById('unenrollForm').submit();
            }
        }

        // Fonction pour démarrer un quiz
        function startQuiz(id_quiz) {
            if (confirm('Voulez-vous commencer ce quiz ?')) {
                fetch('../api/quiz_handler.php?action=start_attempt', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id_quiz=' + id_quiz
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Rediriger vers une page de quiz ou ouvrir un modal
                        alert('Quiz démarré ! ID de tentative: ' + data.id_tentative);
                        // Ici on pourrait ouvrir un modal avec le quiz
                        window.location.href = 'quiz_attempt.php?tentative=' + data.id_tentative;
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Une erreur est survenue. Veuillez réessayer.');
                    console.error('Error:', error);
                });
            }
        }

        // Fonction pour voir les détails d'un résultat
        function viewDetails(id_resultat) {
            alert('Détails du résultat ID: ' + id_resultat);
            // Ici on pourrait ouvrir un modal avec les détails
        }
    </script>
</body>
</html>
