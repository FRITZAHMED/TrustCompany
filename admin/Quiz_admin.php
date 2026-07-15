<?php
/**
 * Page des Évaluations - Educator
 * Liste des quiz/évaluations par cours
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

// Récupérer tous les quiz avec les informations du cours
try {
    $stmt = $pdo->query("SELECT q.*, c.titre as course_title, c.id_cours,
        (SELECT COUNT(*) FROM tentatives WHERE id_quiz = q.id_quiz) as nb_attempts
        FROM quiz q 
        JOIN cours c ON q.id_cours = c.id_cours
        ORDER BY q.date_debut DESC");
    $all_quiz = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_quiz = [];
}

// Grouper les quiz par cours
$quiz_by_course = [];
foreach ($all_quiz as $quiz) {
    $course = $quiz['course_title'] ?? 'Cours supprimé';
    if (!isset($quiz_by_course[$course])) {
        $quiz_by_course[$course] = [];
    }
    $quiz_by_course[$course][] = $quiz;
}

// Statistiques
$total_quiz = count($all_quiz);
$total_cours = count($quiz_by_course);
$total_attempts = array_sum(array_column($all_quiz, 'nb_attempts'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Évaluations - Educator</title>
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
        
        .quiz-table {
            width: 100%;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .quiz-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .quiz-table th, .quiz-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .quiz-table th {
            background: #f9fafb;
            font-weight: 600;
            color: var(--primary);
            font-size: 13px;
            text-transform: uppercase;
        }
        
        .quiz-table tr:hover {
            background: #f9fafb;
        }
        
        .quiz-badge {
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
        
        .badge-danger {
            background: #fee2e2;
            color: #dc2626;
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
            <h1>Gestion des Évaluations</h1>
            <p>Liste des quiz et évaluations par cours</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_quiz; ?></h3>
                <p>Total des évaluations</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_cours; ?></h3>
                <p>Cours avec évaluations</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_attempts; ?></h3>
                <p>Total des tentatives</p>
            </div>
        </div>
        
        <?php if (empty($all_quiz)): ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <p>Aucune évaluation créée</p>
            </div>
        <?php else: ?>
            <?php foreach ($quiz_by_course as $course => $quizzes): ?>
                <div class="section-title">
                    <i class="fas fa-book"></i>
                    <?php echo htmlspecialchars($course); ?>
                    <span style="font-size: 14px; color: var(--gray); font-weight: normal;">
                        (<?php echo count($quizzes); ?> évaluations)
                    </span>
                </div>
                
                <div class="quiz-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Date de début</th>
                                <th>Durée</th>
                                <th>Statut</th>
                                <th>Tentatives</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $quiz): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($quiz['titre']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($quiz['description'] ?? 'Aucune description'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($quiz['date_debut'])); ?></td>
                                    <td><?php echo $quiz['duree'] ?? '-'; ?> min</td>
                                    <td>
                                        <span class="quiz-badge badge-<?php echo strtotime($quiz['date_fin']) > time() ? 'success' : 'warning'; ?>">
                                            <?php echo strtotime($quiz['date_fin']) > time() ? 'Actif' : 'Terminé'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $quiz['nb_attempts']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
