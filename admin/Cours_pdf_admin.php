<?php
/**
 * Page des Cours PDF - Educator
 * Liste des documents PDF par cours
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

// Récupérer tous les cours PDF
try {
    $stmt = $pdo->query("SELECT c.*, CONCAT(u.prenom, ' ', u.nom) as instructor_name
        FROM cours c 
        LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
        LEFT JOIN users u ON e.id_user = u.id_user
        WHERE c.pdf_path IS NOT NULL AND c.pdf_path != ''
        ORDER BY c.date_creation DESC");
    $pdf_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pdf_courses = [];
}

// Statistiques
$total_pdf = count($pdf_courses);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Cours PDF - Educator</title>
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
        
        .btn-primary {
            background: var(--gradient);
            color: white;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(1, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            padding: 20px;
            border-radius: 12px;
            color: white;
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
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
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .course-description {
            color: var(--gray);
            font-size: 13px;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .course-actions {
            display: flex;
            gap: 10px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .btn-outline-dark {
            background: transparent;
            border: 1px solid #d1d5db;
            color: var(--dark);
        }
        
        .btn-outline-dark:hover {
            background: var(--dark);
            color: white;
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
            <h1>Gestion des Cours PDF</h1>
            <p>Liste des documents PDF</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_pdf; ?></h3>
                <p>Total des documents PDF</p>
            </div>
        </div>
        
        <?php if (empty($pdf_courses)): ?>
            <div class="empty-state">
                <i class="fas fa-file-pdf"></i>
                <p>Aucun document PDF</p>
            </div>
        <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($pdf_courses as $pdf): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3 class="course-title">
                                <i class="fas fa-file-pdf" style="color: #dc2626;"></i>
                                <?php echo htmlspecialchars($pdf['titre']); ?>
                            </h3>
                        </div>
                        <p class="course-description">
                            <?php echo htmlspecialchars($pdf['description'] ?? 'Aucune description'); ?>
                        </p>
                        <div class="course-actions">
                            <a href="voir_cours_pdf.php?file=<?php echo urlencode($pdf['pdf_path']); ?>&title=<?php echo urlencode($pdf['titre']); ?>" target="_blank" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> Voir
                            </a>
                            <a href="<?php echo htmlspecialchars($pdf['pdf_path']); ?>" download class="btn btn-sm btn-outline-dark">
                                <i class="fas fa-download"></i> Télécharger
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
