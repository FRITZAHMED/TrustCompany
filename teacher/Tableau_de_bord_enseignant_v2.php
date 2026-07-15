<?php
require_once __DIR__ . '/../includes/bootstrap.php';

Auth::init($pdo);

if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

Auth::requireRole('teacher');

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Enseignant';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'teacher';

$role_map = ['teacher' => 'Enseignant', 'student' => 'Étudiant', 'admin' => 'Administrateur'];
$user_role_display = isset($role_map[$user_role]) ? $role_map[$user_role] : ucfirst($user_role);

$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') $initials .= mb_strtoupper(mb_substr($p, 0, 1));
}
$initials = substr($initials, 0, 2);
$first_name = explode(' ', trim($user_name))[0];

try {
    $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
    $stmt->execute([$user_id]);
    $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
    $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : 0;
    
    $stats = [];
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cours WHERE id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $stats['total_courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM quiz q JOIN cours c ON q.id_cours = c.id_cours WHERE c.id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $stats['total_quiz'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT i.id_etudiant) as total FROM inscriptions i JOIN cours c ON i.id_cours = c.id_cours WHERE c.id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("SELECT c.*, COUNT(DISTINCT i.id_etudiant) as nb_etudiants FROM cours c LEFT JOIN inscriptions i ON c.id_cours = i.id_cours WHERE c.id_enseignant = ? GROUP BY c.id_cours ORDER BY c.date_creation DESC");
    $stmt->execute([$id_enseignant]);
    $my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT q.*, c.titre as course_title, (SELECT COUNT(DISTINCT t.id_etudiant) FROM tentatives t WHERE t.id_quiz = q.id_quiz) as nb_participants FROM quiz q JOIN cours c ON q.id_cours = c.id_cours WHERE c.id_enseignant = ? ORDER BY q.date_debut DESC LIMIT 10");
    $stmt->execute([$id_enseignant]);
    $recent_quiz = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT DISTINCT u.nom, u.prenom, u.email, c.titre as cours_titre, i.date_inscription FROM inscriptions i JOIN etudiants e ON i.id_etudiant = e.id_etudiant JOIN users u ON e.id_user = u.id_user JOIN cours c ON i.id_cours = c.id_cours WHERE c.id_enseignant = ? ORDER BY i.date_inscription DESC LIMIT 20");
    $stmt->execute([$id_enseignant]);
    $recent_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT r.*, q.titre as quiz_titre, c.titre as cours_titre, CONCAT(u.prenom, ' ', u.nom) as student_name FROM resultats r JOIN tentatives t ON r.id_tentative = t.id_tentative JOIN quiz q ON t.id_quiz = q.id_quiz JOIN cours c ON q.id_cours = c.id_cours JOIN etudiants e ON t.id_etudiant = e.id_etudiant JOIN users u ON e.id_user = u.id_user WHERE c.id_enseignant = ? ORDER BY r.id_resultat DESC LIMIT 20");
    $stmt->execute([$id_enseignant]);
    $recent_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT c.* FROM cours c WHERE c.pdf_path IS NOT NULL AND c.pdf_path != '' ORDER BY c.date_creation DESC");
    $pdf_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $id_enseignant = 0;
    $stats = ['total_courses' => 0, 'total_quiz' => 0, 'total_students' => 0];
    $my_courses = [];
    $recent_quiz = [];
    $recent_students = [];
    $recent_results = [];
    $pdf_courses = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Enseignant - Marelle</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #1A2B6D;
            --secondary: #FF8C58;
            --accent: #FF6B7E;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #1f2937;
            --gray: #6b7280;
            --light: #f3f4f6;
            --white: #ffffff;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8ec 100%);
            min-height: 100vh;
            color: var(--dark);
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(26, 43, 109, 0.15);
        }
        .header-left { display: flex; align-items: center; gap: 20px; }
        .logo-container { display: flex; align-items: center; gap: 15px; }
        .logo-img { width: 50px; height: 50px; border-radius: 12px; object-fit: cover; }
        .logo-text { color: white; font-size: 24px; font-weight: 700; }
        .header-right { display: flex; align-items: center; gap: 20px; }
        .user-profile { display: flex; align-items: center; gap: 12px; color: white; }
        .user-avatar {
            width: 45px; height: 45px;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
        }
        .logout-btn {
            background: rgba(255,255,255,0.15);
            border: none;
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .logout-btn:hover { background: rgba(255,255,255,0.25); }
        
        /* Main Layout */
        .main-container {
            display: flex;
            min-height: calc(100vh - 90px);
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: white;
            padding: 30px 0;
            box-shadow: 4px 0 15px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
        }
        .nav-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--gray);
            text-decoration: none;
            transition: all 0.3s;
            cursor: pointer;
            border-left: 4px solid transparent;
        }
        .nav-item:hover, .nav-item.active {
            background: linear-gradient(135deg, rgba(255,140,88,0.1), rgba(255,107,126,0.1));
            color: var(--secondary);
            border-left-color: var(--secondary);
        }
        .nav-item i { font-size: 18px; width: 24px; }
        .nav-item span { font-weight: 500; }
        
        /* Content */
        .content {
            flex: 1;
            padding: 30px 40px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        .page-subtitle { color: var(--gray); font-size: 15px; }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon {
            width: 60px; height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .stat-icon.courses { background: linear-gradient(135deg, #fef3c7, #fde68a); color: #d97706; }
        .stat-icon.quiz { background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #2563eb; }
        .stat-icon.students { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #059669; }
        .stat-icon.pdf { background: linear-gradient(135deg, #fee2e2, #fecaca); color: #dc2626; }
        .stat-info h3 { font-size: 28px; font-weight: 700; color: var(--dark); }
        .stat-info p { color: var(--gray); font-size: 14px; margin-top: 3px; }
        
        /* Section */
        .section { margin-bottom: 40px; }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        /* Table */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        th { color: var(--gray); font-weight: 600; font-size: 13px; text-transform: uppercase; }
        tr:hover { background: #fafafa; }
        
        /* Buttons */
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255,107,126,0.4);
        }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary);
            color: var(--secondary);
        }
        .btn-outline:hover { background: var(--secondary); color: white; }
        .btn-sm { padding: 8px 16px; font-size: 13px; }
        
        /* Badges */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success { background: #d1fae5; color: #059669; }
        .badge-warning { background: #fef3c7; color: #d97706; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: #dbeafe; color: #2563eb; }
        
        /* Course Cards Grid */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }
        .course-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .course-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            flex: 1;
        }
        .course-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .course-description {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        .course-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        .course-stat {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--gray);
            font-size: 13px;
        }
        .course-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }
        .quick-action {
            background: white;
            border-radius: 14px;
            padding: 25px;
            text-align: center;
            text-decoration: none;
            color: var(--dark);
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        .quick-action:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
            color: var(--secondary);
        }
        .quick-action i {
            width: 50px; height: 50px;
            background: linear-gradient(135deg, rgba(255,140,88,0.15), rgba(255,107,126,0.15));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: var(--secondary);
        }
        .quick-action span { font-weight: 600; }
        
        /* Activity */
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .activity-icon.student { background: #d1fae5; color: #059669; }
        .activity-icon.quiz { background: #dbeafe; color: #2563eb; }
        .activity-icon.course { background: #fef3c7; color: #d97706; }
        .activity-content { flex: 1; }
        .activity-content p { font-size: 14px; color: var(--dark); }
        .activity-content span { font-size: 12px; color: var(--gray); }
        
        /* Section Display */
        .section-content { display: none; }
        .section-content.active { display: block; }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .quick-actions { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .stats-grid { grid-template-columns: 1fr; }
            .quick-actions { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <div class="logo-container">
                <img src="../assets/images/Logo1.jpeg" alt="Marelle" class="logo-img">
                <span class="logo-text">Marelle</span>
            </div>
        </div>
        <div class="header-right">
            <div class="user-profile">
                <div class="user-avatar"><?php echo $initials; ?></div>
                <div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user_name); ?></div>
                    <div style="font-size: 12px; opacity: 0.8;"><?php echo htmlspecialchars($user_role_display); ?></div>
                </div>
            </div>
            <form method="POST" action="logout.php">
                <button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i></button>
            </form>
        </div>
    </header>

    <div class="main-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <a class="nav-item active" data-section="dashboard">
                <i class="fas fa-tachometer-alt"></i>
                <span>Tableau de bord</span>
            </a>
            <a class="nav-item" data-section="courses">
                <i class="fas fa-book"></i>
                <span>Mes Cours</span>
            </a>
            <a class="nav-item" data-section="quiz">
                <i class="fas fa-clipboard-check"></i>
                <span>Évaluations</span>
            </a>
            <a class="nav-item" data-section="students">
                <i class="fas fa-user-graduate"></i>
                <span>Étudiants</span>
            </a>
            <a class="nav-item" data-section="pdf-courses">
                <i class="fas fa-file-pdf"></i>
                <span>Cours PDF</span>
            </a>
            <a class="nav-item" href="ajouter_cours.php">
                <i class="fas fa-plus"></i>
                <span>Nouveau cours</span>
            </a>
            <a class="nav-item" data-section="results">
                <i class="fas fa-chart-line"></i>
                <span>Résultats</span>
            </a>
        </nav>

        <!-- Content -->
        <main class="content">
            <!-- Dashboard Section -->
            <div class="section-content active" id="dashboard">
                <div class="page-header">
                    <h1 class="page-title">Bienvenue, <?php echo htmlspecialchars($first_name); ?> !</h1>
                    <p class="page-subtitle">Gérez vos cours, évaluations et suivez vos étudiants</p>
                </div>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon courses"><i class="fas fa-book"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_courses']; ?></h3>
                            <p>Cours créés</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon quiz"><i class="fas fa-clipboard-check"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_quiz']; ?></h3>
                            <p>Évaluations</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon students"><i class="fas fa-user-graduate"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_students']; ?></h3>
                            <p>Étudiants</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon pdf"><i class="fas fa-file-pdf"></i></div>
                        <div class="stat-info">
                            <h3><?php echo count($pdf_courses); ?></h3>
                            <p>Documents PDF</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="ajouter_cours.php" class="quick-action">
                        <i class="fas fa-plus-circle"></i>
                        <span>Nouveau cours</span>
                    </a>
                    <a href="ajouter_quiz.php" class="quick-action">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Nouveau quiz</span>
                    </a>
                    <a href="ajouter_quiz.php" class="quick-action">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Nouveau quiz</span>
                    </a>
                    <a href="#" class="quick-action" onclick="showSection('courses')">
                        <i class="fas fa-book"></i>
                        <span>Mes Cours</span>
                    </a>
                    <a href="#" class="quick-action" onclick="showSection('quiz')">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Créer Évaluation</span>
                    </a>
                    <a href="#" class="quick-action" onclick="showSection('students')">
                        <i class="fas fa-user-graduate"></i>
                        <span>Voir Étudiants</span>
                    </a>
                </div>

                <!-- Recent Activity -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <div class="card">
                        <div class="section-title">
                            <i class="fas fa-user-plus"></i> Inscriptions récentes
                        </div>
                        <div style="margin-top: 20px;">
                            <?php if (empty($recent_students)): ?>
                                <p style="color: var(--gray); text-align: center; padding: 20px;">Aucune inscription récente</p>
                            <?php else: ?>
                                <?php foreach (array_slice($recent_students, 0, 5) as $student): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon student"><i class="fas fa-user"></i></div>
                                        <div class="activity-content">
                                            <p><strong><?php echo htmlspecialchars($student['prenom'] . ' ' . $student['nom']); ?></strong></p>
                                            <span>Inscrit à <?php echo htmlspecialchars($student['cours_titre']); ?> - <?php echo date('d/m/Y', strtotime($student['date_inscription'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="section-title">
                            <i class="fas fa-clipboard-check"></i> Évaluations récentes
                        </div>
                        <div style="margin-top: 20px;">
                            <?php if (empty($recent_quiz)): ?>
                                <p style="color: var(--gray); text-align: center; padding: 20px;">Aucune évaluation récente</p>
                            <?php else: ?>
                                <?php foreach (array_slice($recent_quiz, 0, 5) as $quiz): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon quiz"><i class="fas fa-file-alt"></i></div>
                                        <div class="activity-content">
                                            <p><strong><?php echo htmlspecialchars($quiz['titre']); ?></strong></p>
                                            <span><?php echo htmlspecialchars($quiz['course_title']); ?> - <?php echo $quiz['nb_participants']; ?> participants</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Courses Section -->
            <div class="section-content" id="courses">
                <div class="page-header">
                    <h1 class="page-title">Mes Cours</h1>
                    <p class="page-subtitle">Gérez vos cours et formations</p>
                </div>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-book"></i> Liste des cours</div>
                    <a href="ajouter_cours_pdf.php" class="btn btn-primary"><i class="fas fa-plus"></i> Ajouter un cours</a>
                </div>

                <?php if (empty($my_courses)): ?>
                    <div class="card" style="text-align: center; padding: 50px;">
                        <i class="fas fa-book-open" style="font-size: 50px; color: var(--gray); margin-bottom: 20px;"></i>
                        <p style="color: var(--gray);">Vous n'avez pas encore créé de cours</p>
                    </div>
                <?php else: ?>
                    <div class="courses-grid">
                        <?php foreach ($my_courses as $course): ?>
                            <div class="course-card">
                                <div class="course-header">
                                    <h3 class="course-title"><?php echo htmlspecialchars($course['titre']); ?></h3>
                                    <span class="course-badge badge-<?php echo $course['statut'] === 'ACTIF' ? 'success' : 'warning'; ?>"><?php echo $course['statut']; ?></span>
                                </div>
                                <p class="course-description"><?php echo htmlspecialchars($course['description'] ?? 'Aucune description'); ?></p>
                                <div class="course-stats">
                                    <span class="course-stat"><i class="fas fa-user-graduate"></i> <?php echo $course['nb_etudiants']; ?> étudiants</span>
                                    <span class="course-stat"><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($course['date_creation'])); ?></span>
                                </div>
                                <div class="course-actions">
                                    <button class="btn btn-sm btn-outline"><i class="fas fa-edit"></i> Modifier</button>
                                    <button class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> Voir</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quiz Section -->
            <div class="section-content" id="quiz">
                <div class="page-header">
                    <h1 class="page-title">Évaluations</h1>
                    <p class="page-subtitle">Gérez vos quiz et évaluations</p>
                </div>

                <div class="card">
                    <div class="section-title"><i class="fas fa-clipboard-list"></i> Liste des évaluations</div>
                    <div class="table-container" style="margin-top: 20px;">
                        <?php if (empty($recent_quiz)): ?>
                            <p style="color: var(--gray); text-align: center; padding: 30px;">Aucune évaluation créée</p>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Cours</th>
                                        <th>Participants</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_quiz as $quiz): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($quiz['titre']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($quiz['course_title']); ?></td>
                                            <td><span class="badge badge-info"><?php echo $quiz['nb_participants']; ?></span></td>
                                            <td><?php echo date('d/m/Y', strtotime($quiz['date_debut'])); ?></td>
                                            <td>
                                                <?php if (strtotime($quiz['date_fin']) > time()): ?>
                                                    <span class="badge badge-success">Actif</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Terminé</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline"><i class="fas fa-eye"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Students Section -->
            <div class="section-content" id="students">
                <div class="page-header">
                    <h1 class="page-title">Étudiants</h1>
                    <p class="page-subtitle">Suivez vos étudiants et leurs progressions</p>
                </div>

                <div class="card">
                    <div class="section-title"><i class="fas fa-users"></i> Étudiants inscrits à vos cours</div>
                    <div class="table-container" style="margin-top: 20px;">
                        <?php if (empty($recent_students)): ?>
                            <p style="color: var(--gray); text-align: center; padding: 30px;">Aucun étudiant inscrit</p>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Cours</th>
                                        <th>Date d'inscription</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_students as $student): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($student['prenom'] . ' ' . $student['nom']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars($student['cours_titre']); ?></span></td>
                                            <td><?php echo date('d/m/Y', strtotime($student['date_inscription'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- PDF Courses Section -->
            <div class="section-content" id="pdf-courses">
                <div class="page-header">
                    <h1 class="page-title">Cours PDF</h1>
                    <p class="page-subtitle">Gérez vos documents PDF</p>
                </div>

                <div class="section-header">
                    <div class="section-title"><i class="fas fa-file-pdf"></i> Documents PDF</div>
                    <a href="ajouter_cours_pdf.php" class="btn btn-primary"><i class="fas fa-plus"></i> Ajouter un PDF</a>
                </div>

                <?php if (empty($pdf_courses)): ?>
                    <div class="card" style="text-align: center; padding: 50px;">
                        <i class="fas fa-file-pdf" style="font-size: 50px; color: var(--gray); margin-bottom: 20px;"></i>
                        <p style="color: var(--gray);">Aucun document PDF disponible</p>
                        <a href="ajouter_cours_pdf.php" class="btn btn-primary" style="margin-top: 20px;">Ajouter un PDF</a>
                    </div>
                <?php else: ?>
                    <div class="courses-grid">
                        <?php foreach ($pdf_courses as $course): ?>
                            <div class="course-card">
                                <div class="course-header">
                                    <h3 class="course-title"><i class="fas fa-file-pdf" style="color: #dc2626;"></i> <?php echo htmlspecialchars($course['titre']); ?></h3>
                                </div>
                                <p class="course-description"><?php echo htmlspecialchars($course['description'] ?? 'Aucune description'); ?></p>
                                <div class="course-stats">
                                    <span class="course-stat"><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($course['date_creation'])); ?></span>
                                </div>
                                <div class="course-actions">
                                    <a href="voir_cours_pdf.php?file=<?php echo urlencode($course['pdf_path']); ?>&title=<?php echo urlencode($course['titre']); ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> Voir</a>
                                    <a href="<?php echo htmlspecialchars($course['pdf_path']); ?>" download class="btn btn-sm btn-outline"><i class="fas fa-download"></i> Télécharger</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Results Section -->
            <div class="section-content" id="results">
                <div class="page-header">
                    <h1 class="page-title">Résultats</h1>
                    <p class="page-subtitle"> Consultez les performances de vos étudiants</p>
                </div>

                <div class="card">
                    <div class="section-title"><i class="fas fa-chart-bar"></i> Résultats récents</div>
                    <div class="table-container" style="margin-top: 20px;">
                        <?php if (empty($recent_results)): ?>
                            <p style="color: var(--gray); text-align: center; padding: 30px;">Aucun résultat disponible</p>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Étudiant</th>
                                        <th>Évaluation</th>
                                        <th>Cours</th>
                                        <th>Note</th>
                                        <th>Mention</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_results as $result): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($result['student_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($result['quiz_titre']); ?></td>
                                            <td><?php echo htmlspecialchars($result['cours_titre']); ?></td>
                                            <td><strong><?php echo $result['note']; ?>/20</strong></td>
                                            <td><?php echo htmlspecialchars($result['mention']); ?></td>
                                            <td><span class="badge badge-<?php echo $result['statut'] === 'REUSSI' ? 'success' : 'danger'; ?>"><?php echo $result['statut']; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // Navigation
        document.querySelectorAll('.nav-item[data-section]').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                showSection(this.dataset.section);
            });
        });

        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.section-content').forEach(s => s.classList.remove('active'));
            // Show target section
            document.getElementById(sectionId).classList.add('active');
            // Update nav
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            document.querySelector(`.nav-item[data-section="${sectionId}"]`)?.classList.add('active');
        }
    </script>
</body>
</html>
