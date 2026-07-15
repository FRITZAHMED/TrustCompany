<?php
/**
 * Page des Résultats - Educator
 * Liste des résultats par étudiant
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

// Récupérer tous les résultats par étudiant
try {
    $stmt = $pdo->query("SELECT 
        e.id_etudiant,
        CONCAT(u.prenom, ' ', u.nom) as student_name,
        u.email as student_email,
        e.matricule,
        AVG(r.note) as moyenne,
        COUNT(DISTINCT t.id_tentative) as nb_tentatives,
        COUNT(DISTINCT q.id_quiz) as nb_quiz
        FROM etudiants e 
        JOIN users u ON e.id_user = u.id_user
        LEFT JOIN tentatives t ON e.id_etudiant = t.id_etudiant
        LEFT JOIN resultats r ON t.id_tentative = r.id_tentative
        LEFT JOIN quiz q ON t.id_quiz = q.id_quiz
        GROUP BY e.id_etudiant
        ORDER BY moyenne DESC");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $results = [];
}

// Statistiques
$total_etudiants = count($results);
$moyenne_generale = count($results) > 0 ? array_sum(array_column($results, 'moyenne')) / count($results) : 0;
$total_tentatives = array_sum(array_column($results, 'nb_tentatives'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Résultats - Educator</title>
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
        
        .results-table {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .results-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .results-table th, .results-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .results-table th {
            background: #f9fafb;
            font-weight: 600;
            color: var(--primary);
            font-size: 13px;
            text-transform: uppercase;
        }
        
        .results-table tr:hover {
            background: #f9fafb;
        }
        
        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            font-weight: 700;
            font-size: 14px;
        }
        
        .rank-1 {
            background: #fbbf24;
            color: #78350f;
        }
        
        .rank-2 {
            background: #9ca3af;
            color: #1f2937;
        }
        
        .rank-3 {
            background: #b45309;
            color: white;
        }
        
        .rank-default {
            background: #e5e7eb;
            color: #6b7280;
        }
        
        .score {
            font-weight: 600;
            font-size: 16px;
        }
        
        .score-high {
            color: #16a34a;
        }
        
        .score-medium {
            color: #f59e0b;
        }
        
        .score-low {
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
            <h1>Gestion des Résultats</h1>
            <p>Visualisez les performances des étudiants</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_etudiants; ?></h3>
                <p>Étudiants évalués</p>
            </div>
            <div class="stat-card">
                <h3><?php echo number_format($moyenne_generale, 1); ?>/20</h3>
                <p>Moyenne générale</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_tentatives; ?></h3>
                <p>Total des tentatives</p>
            </div>
        </div>
        
        <?php if (empty($results)): ?>
            <div class="empty-state">
                <i class="fas fa-chart-line"></i>
                <p>Aucun résultat disponible</p>
            </div>
        <?php else: ?>
            <div class="results-table">
                <table>
                    <thead>
                        <tr>
                            <th>Rang</th>
                            <th>Étudiant</th>
                            <th>Matricule</th>
                            <th>Moyenne</th>
                            <th>Tentatives</th>
                            <th>Quiz</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $index => $r): ?>
                            <tr>
                                <td>
                                    <span class="rank-badge rank-<?php echo $index < 3 ? $index + 1 : 'default'; ?>">
                                        <?php echo $index + 1; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($r['student_name']); ?></strong><br>
                                    <small style="color: var(--gray);"><?php echo htmlspecialchars($r['student_email'] ?? ''); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($r['matricule'] ?? '-'); ?></td>
                                <td>
                                    <span class="score <?php echo $r['moyenne'] >= 15 ? 'score-high' : ($r['moyenne'] >= 10 ? 'score-medium' : 'score-low'); ?>">
                                        <?php echo number_format($r['moyenne'], 1); ?>/20
                                    </span>
                                </td>
                                <td><?php echo $r['nb_tentatives']; ?></td>
                                <td><?php echo $r['nb_quiz']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
