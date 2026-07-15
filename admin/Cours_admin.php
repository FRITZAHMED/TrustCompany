<?php
/**
 * Page des Cours - Educator
 * Liste des cours par enseignant
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

Auth::requireRole('admin');

$user_name = $_SESSION['user_name'] ?? 'Admin';

// Calculer les initiales
$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
}
$initials = substr($initials, 0, 2);

// Récupérer tous les cours avec le nom de l'enseignant
try {
    $stmt = $pdo->query("SELECT c.*, CONCAT(u.prenom, ' ', u.nom) as instructor_name, e.id_enseignant,
        (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_students
        FROM cours c 
        LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
        LEFT JOIN users u ON e.id_user = u.id_user
        ORDER BY u.nom, u.prenom, c.date_creation DESC");
    $all_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_courses = [];
}

// Grouper les cours par enseignant
$courses_by_teacher = [];
foreach ($all_courses as $course) {
    $teacher = $course['instructor_name'] ?? 'Non assigné';
    if (!isset($courses_by_teacher[$teacher])) {
        $courses_by_teacher[$teacher] = [];
    }
    $courses_by_teacher[$teacher][] = $course;
}

// Statistiques
$total_cours = count($all_courses);
$total_enseignants = count($courses_by_teacher);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Cours - Educator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1A2B6D;
            --primary-color: #1A2B6D;
            --secondary: #FF8C58;
            --secondary-color: #FF8C58;
            --accent: #FF6B7E;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --gradient: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            --light: #f8f9fa;
            --dark: #1f2937;
            --gray: #6c757d;
            --border-radius: 8px;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f9fafb;
            color: var(--dark);
            line-height: 1.5;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 30px;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 700;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .header-links {
            margin-top: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .btn-outline:hover {
            background: white;
            color: var(--primary);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            padding: 20px;
            border-radius: 12px;
            color: white;
        }
        
        .stat-card:nth-child(1) {
            background: linear-gradient(135deg, #1A2B6D 0%, #FF8C58 100%);
        }
        
        .stat-card:nth-child(2) {
            background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%);
        }
        
        .stat-card:nth-child(3) {
            background: linear-gradient(135deg, #FF6B7E 0%, #1A2B6D 100%);
        }
        
        .stat-card h3 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
            margin: 30px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .course-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .course-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .course-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            flex: 1;
        }
        
        .course-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-success {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .badge-warning {
            background: #fef3c7;
            color: #d97706;
        }
        
        .course-description {
            color: var(--gray);
            font-size: 13px;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .course-stats {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: var(--gray);
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
        }
        
        .course-stats span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 50px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="max-width: 1400px; margin: 0 auto;">
            <a href="Tableau_de_bord_administrateur_v2.php" class="btn btn-outline" style="margin-bottom: 15px;">
                <i class="fas fa-arrow-left"></i> Retour au Dashboard
            </a>
            <h1>Gestion des Cours</h1>
            <p>Liste des cours par enseignant</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_cours; ?></h3>
                <p>Total des cours</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_enseignants; ?></h3>
                <p>Enseignants</p>
            </div>
            <div class="stat-card">
                <h3><?php echo array_sum(array_column($all_courses, 'nb_students')); ?></h3>
                <p>Total étudiants inscrits</p>
            </div>
        </div>
        
        <?php if (empty($all_courses)): ?>
            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <p>Aucun cours créé</p>
            </div>
        <?php else: ?>
            <?php foreach ($courses_by_teacher as $teacher => $courses): ?>
                <div class="section-title">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <?php echo htmlspecialchars($teacher); ?>
                    <span style="font-size: 14px; color: var(--gray); font-weight: normal;">
                        (<?php echo count($courses); ?> cours)
                    </span>
                </div>
                
                <div class="courses-grid">
                    <?php foreach ($courses as $course): ?>
                        <div class="course-card">
                            <div class="course-header">
                                <h3 class="course-title"><?php echo htmlspecialchars($course['titre']); ?></h3>
                                <span class="course-badge badge-<?php echo $course['statut'] === 'ACTIF' ? 'success' : 'warning'; ?>">
                                    <?php echo $course['statut']; ?>
                                </span>
                            </div>
                            <p class="course-description">
                                <?php echo htmlspecialchars($course['description'] ?? 'Aucune description'); ?>
                            </p>
                            <div class="course-stats">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($course['instructor_name'] ?? 'Non assigné'); ?></span>
                                <span><i class="fas fa-user-graduate"></i> <?php echo $course['nb_students']; ?> étudiants</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
