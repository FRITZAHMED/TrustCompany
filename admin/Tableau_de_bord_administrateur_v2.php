<?php
/**
 * Tableau de bord administrateur - Version améliorée
 * Améliorations: Analytics avancé, Graphiques, Gestion utilisateurs améliorée
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO (requis pour certaines fonctionnalités)
Auth::init($pdo);

if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

Auth::requireRole('admin');

$user_name = $_SESSION['user_name'] ?? 'Admin';
$user_email = $_SESSION['user_email'] ?? 'admin@example.com';

// Calculer les initiales
$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
}
$initials = substr($initials, 0, 2);

// Traitement des actions
$message = '';
$message_type = '';

// Suppression d'utilisateur
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    if ($id == $_SESSION['user_id']) {
        $message = "Vous ne pouvez pas supprimer votre propre compte.";
        $message_type = 'error';
    } else {
        try {
            $pdo->prepare("DELETE FROM etudiants WHERE id_user = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM enseignants WHERE id_user = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM users WHERE id_user = ?")->execute([$id]);
            
            $message = "Utilisateur supprimé avec succès.";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur lors de la suppression.";
            $message_type = 'error';
        }
    }
}

// Activation/Désactivation d'utilisateur
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    $id = intval($_GET['toggle_status']);
    $status = isset($_GET['status']) && $_GET['status'] === 'active' ? 1 : 0;
    
    try {
        // Note: Cette colonne doit être ajoutée à la base de données
        // $pdo->prepare("UPDATE users SET actif = ? WHERE id_user = ?")->execute([$status, $id]);
        $message = "Statut mis à jour.";
        $message_type = 'success';
    } catch (PDOException $e) {
        $message = "Erreur lors de la mise à jour du statut.";
        $message_type = 'error';
    }
}

// Affectation automatique aléatoire
if (isset($_POST['action']) && $_POST['action'] === 'auto_affect') {
    $affectations_data = $_POST['affectations'] ?? [];
    $date_debut = date('Y-m-d');
    
    if (!empty($affectations_data)) {
        try {
            $pdo->beginTransaction();
            $stmt_disable = $pdo->prepare("UPDATE affectations_enseignants SET actif = 0 WHERE id_etudiant = ? AND actif = 1");
            $stmt_insert = $pdo->prepare("INSERT INTO affectations_enseignants (id_etudiant, id_enseignant, date_debut, date_fin, actif) VALUES (?, ?, ?, ?, 1)");
            
            foreach ($affectations_data as $affect) {
                $id_etudiant = intval($affect['id_etudiant']);
                $id_enseignant = intval($affect['id_enseignant']);
                
                if ($id_etudiant > 0 && $id_enseignant > 0) {
                    // Désactiver les anciennes affectations actives
                    $stmt_disable->execute([$id_etudiant]);
                    // Ajouter la nouvelle affectation
                    $stmt_insert->execute([$id_etudiant, $id_enseignant, $date_debut, null]);
                }
            }
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Affectations créées avec succès!']);
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            exit;
        }
    }
}

// Modification d'affectation
if (isset($_POST['edit_affectation_id'])) {
    $id_affectation = intval($_POST['edit_affectation_id']);
    $id_etudiant = intval($_POST['id_etudiant']);
    $id_enseignant = intval($_POST['id_enseignant']);
    $date_debut = $_POST['date_debut'];
    $date_fin = !empty($_POST['date_fin']) ? $_POST['date_fin'] : null;
    
    if ($id_affectation > 0 && $id_etudiant > 0 && $id_enseignant > 0 && !empty($date_debut)) {
        try {
            // Désactiver les anciennes affectations actives pour cet étudiant
            $stmt = $pdo->prepare("UPDATE affectations_enseignants SET actif = 0 WHERE id_etudiant = ? AND actif = 1");
            $stmt->execute([$id_etudiant]);
            
            // Mettre à jour l'affectation existante
            $stmt = $pdo->prepare("UPDATE affectations_enseignants SET id_enseignant = ?, date_debut = ?, date_fin = ?, actif = 1 WHERE id_affectation = ?");
            $stmt->execute([$id_enseignant, $date_debut, $date_fin, $id_affectation]);
            
            $message = "Affectation modifiée avec succès!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur lors de la modification.";
            $message_type = 'error';
        }
    }
}

// Impression d'affectation
if (isset($_GET['imprimer_affectation'])) {
    $id_affectation = intval($_GET['imprimer_affectation']);
    
    if ($id_affectation > 0) {
        try {
            $stmt = $pdo->query("SELECT a.*, 
                CONCAT(u1.prenom, ' ', u1.nom) as etudiant_nom, 
                et.matricule, et.niveau, et.filiere,
                CONCAT(u2.prenom, ' ', u2.nom) as enseignant_nom,
                u2.email as enseignant_email
                FROM affectations_enseignants a
                JOIN etudiants et ON a.id_etudiant = et.id_etudiant
                JOIN users u1 ON et.id_user = u1.id_user
                JOIN enseignants ens ON a.id_enseignant = ens.id_enseignant
                JOIN users u2 ON ens.id_user = u2.id_user
                WHERE a.id_affectation = $id_affectation");
            $affect = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($affect) {
                // Afficher la page d'impression
                ?>
                <!DOCTYPE html>
                <html lang="fr">
                <head>
                    <meta charset="UTF-8">
                    <title>Impression - Affectation</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #1A2B6D; padding-bottom: 10px; }
                        .info { margin: 20px 0; }
                        .info-row { display: flex; justify-content: space-between; margin: 10px 0; border-bottom: 1px solid #eee; padding: 5px 0; }
                        .label { font-weight: bold; color: #1A2B6D; }
                        .btn-print { position: fixed; top: 20px; right: 20px; }
                        @media print { .btn-print { display: none; } }
                    </style>
                </head>
                <body>
                    <button class="btn-print" onclick="window.print()">Imprimer</button>
                    <div class="header">
                        <h1>Educator</h1>
                        <h2>Fiche d'Affectation Étudiant-Enseignant</h2>
                    </div>
                    <div class="info">
                        <div class="info-row"><span class="label">Étudiant:</span> <span><?php echo htmlspecialchars($affect['etudiant_nom']); ?></span></div>
                        <div class="info-row"><span class="label">Matricule:</span> <span><?php echo htmlspecialchars($affect['matricule']); ?></span></div>
                        <div class="info-row"><span class="label">Niveau:</span> <span><?php echo htmlspecialchars($affect['niveau'] ?? '-'); ?></span></div>
                        <div class="info-row"><span class="label">Filière:</span> <span><?php echo htmlspecialchars($affect['filiere'] ?? '-'); ?></span></div>
                        <div class="info-row"><span class="label">Enseignant:</span> <span><?php echo htmlspecialchars($affect['enseignant_nom']); ?></span></div>
                        <div class="info-row"><span class="label">Email Enseignant:</span> <span><?php echo htmlspecialchars($affect['enseignant_email']); ?></span></div>
                        <div class="info-row"><span class="label">Date de début:</span> <span><?php echo date('d/m/Y', strtotime($affect['date_debut'])); ?></span></div>
                        <div class="info-row"><span class="label">Date de fin:</span> <span><?php echo !empty($affect['date_fin']) ? date('d/m/Y', strtotime($affect['date_fin'])) : 'Non définie'; ?></span></div>
                    </div>
                    <div style="margin-top: 40px; text-align: center;">
                        <p>Document généré le <?php echo date('d/m/Y à H:i'); ?></p>
                    </div>
                </body>
                </html>
                <?php
                exit;
            }
        } catch (PDOException $e) {}
    }
}

// Récupérer les statistiques
try {
    // Statistiques globales
    $stats = [
        'total_users' => 0,
        'total_students' => 0,
        'total_teachers' => 0,
        'total_courses' => 0,
        'total_quiz' => 0,
        'total_inscriptions' => 0,
        'active_courses' => 0,
        'completed_quiz' => 0
    ];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'ETUDIANT'");
    $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'ENSEIGNANT'");
    $stats['total_teachers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cours");
    $stats['total_courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cours WHERE statut = 'ACTIF'");
    $stats['active_courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM quiz");
    $stats['total_quiz'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inscriptions");
    $stats['total_inscriptions'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM resultats");
    $stats['completed_quiz'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Utilisateurs récents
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
    
    // Activités récentes
    $stmt = $pdo->query("SELECT 'inscription' as type, i.date_inscription as date, 
                         CONCAT(u.prenom, ' ', u.nom) as user_name, c.titre as course_title
                         FROM inscriptions i
                         JOIN etudiants e ON i.id_etudiant = e.id_etudiant
                         JOIN users u ON e.id_user = u.id_user
                         JOIN cours c ON i.id_cours = c.id_cours
                         ORDER BY i.date_inscription DESC LIMIT 10");
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cours les plus populaires
    $stmt = $pdo->query("SELECT c.titre, 
                         (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits,
                         (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz
                         FROM cours c
                         ORDER BY nb_inscrits DESC LIMIT 5");
    $popular_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Performance des étudiants (top 10)
    $stmt = $pdo->query("SELECT 
                         CONCAT(u.prenom, ' ', u.nom) as student_name,
                         AVG(r.note) as moyenne,
                         COUNT(DISTINCT t.id_tentative) as nb_quiz_passes
                         FROM etudiants e
                         JOIN users u ON e.id_user = u.id_user
                         LEFT JOIN tentatives t ON e.id_etudiant = t.id_etudiant
                         LEFT JOIN resultats r ON t.id_tentative = r.id_tentative
                         GROUP BY e.id_etudiant
                         HAVING nb_quiz_passes > 0
                         ORDER BY moyenne DESC, nb_quiz_passes DESC LIMIT 10");
    $top_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques mensuelles (inscriptions)
    $stmt = $pdo->query("SELECT 
                         DATE_FORMAT(date_inscription, '%Y-%m') as mois,
                         COUNT(*) as nb_inscriptions
                         FROM inscriptions
                         WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                         GROUP BY mois
                         ORDER BY mois ASC");
    $monthly_inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $recent_users = [];
    $recent_activities = [];
    $popular_courses = [];
    $top_students = [];
    $monthly_inscriptions = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrateur - Educator</title>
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
            --success: #22c55e;
            --warning: #ff5c28;
            --light: #f8f9fa;
            --dark: #1f2937;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --border-radius: 8px;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --sidebar-width: 280px;
            --white: #ffffff;
            --bg: #f9fafb;
            --card-shadow: 0 1px 3px rgba(0,0,0,0.1), 0 1px 2px rgba(0,0,0,0.06);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--dark);
            line-height: 1.5;
        }
        
        .dashboard-layout {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar - Updated to match teacher dashboard */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }
        .logo-img { max-width:50px; }
        
        
        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }
        
        .logo-text h2 {
            font-size: 20px;
            font-weight: 700;
        }
        
        .logo-text p {
            font-size: 12px;
            opacity: 0.7;
        }
        
        .sidebar-nav {
            padding: 16px 12px;
        }
        
        .nav-section {
            margin-bottom: 24px;
        }
        
        .nav-section-title {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255,255,255,0.5);
            padding: 0 12px;
            margin-bottom: 8px;
        }
        
        .nav-item {
            margin-bottom: 4px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 8px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 14px;
            font-weight: 500;
        }
        
        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .nav-link.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left: 4px solid var(--success);
        }
        
        .nav-link i {
            width: 20px;
            text-align: center;
        }
        
        .nav-badge {
            margin-left: auto;
            background: var(--danger);
            color: white;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
        }
        
        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
        }
        
        .user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }
        
        .user-info h4 {
            font-size: 14px;
            font-weight: 600;
        }
        
        .user-info p {
            font-size: 12px;
            opacity: 0.7;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 24px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .page-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .page-title p {
            color: var(--gray);
            font-size: 14px;
        }
        
        .header-actions {
            display: flex;
            gap: 12px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }
        
        .btn-primary {
            background: var(--gradient);
            color: white;
        }
        
        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(255, 107, 126, 0.4);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .btn-danger:hover {
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
        }
        
        .btn-success:hover {
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .btn-sm {
            padding: 8px 14px;
            font-size: 13px;
            border-radius: 8px;
        }
        
        .btn-icon {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }
        
        /* Alerts */
        .alert {
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-icon.users { background: var(--primary); }
        .stat-icon.students { background: var(--success); }
        .stat-icon.teachers { background: var(--warning); }
        .stat-icon.courses { background: var(--secondary); }
        .stat-icon.quiz { background: var(--accent); }
        .stat-icon.inscriptions { background: var(--info); }
        
        .stat-content h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
            color: var(--dark);
        }
        
        .stat-content p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .stat-trend {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            margin-top: 8px;
        }
        
        .stat-trend.up { color: var(--success); }
        .stat-trend.down { color: var(--danger); }
        
        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }
        
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            padding: 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control, select, input[type="text"], input[type="email"], input[type="password"], input[type="date"], input[type="number"] {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius);
            font-size: 14px;
            transition: var(--transition);
            background-color: white;
        }
        
        .form-control:focus, select:focus, input[type="text"]:focus, input[type="email"]:focus, input[type="password"]:focus, input[type="date"]:focus, input[type="number"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        select {
            cursor: pointer;
        }
        
        /* Table */
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        th {
            font-weight: 600;
            background-color: var(--light-gray);
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .role-badge.admin {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .role-badge.teacher {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .role-badge.student {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-badge.active {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-badge.inactive {
            background: #f3f4f6;
            color: #6b7280;
        }
        
        /* Activity List */
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .activity-icon.enrollment { background: #dcfce7; color: #16a34a; }
        .activity-icon.quiz { background: #dbeafe; color: #2563eb; }
        .activity-icon.course { background: #fef3c7; color: #d97706; }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-content p {
            font-size: 14px;
            color: var(--dark);
            margin-bottom: 4px;
        }
        
        .activity-content span {
            font-size: 12px;
            color: var(--gray);
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        
        .quick-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.2s;
        }
        
        .quick-action:hover {
            background: var(--light);
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .quick-action i {
            font-size: 24px;
        }
        
        .quick-action span {
            font-size: 13px;
            font-weight: 500;
        }
        
        /* Search & Filter */
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 16px;
            flex-wrap: wrap;
        }
        
        .search-box {
            position: relative;
            flex: 1;
            max-width: 400px;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px 16px 10px 44px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .filter-group {
            display: flex;
            gap: 12px;
        }
        
        .filter-select {
            padding: 10px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            cursor: pointer;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 20px;
        }
        
        .pagination button {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .pagination button:hover:not(:disabled) {
            background: var(--light);
        }
        
        .pagination button.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Section Display */
        .section-content { display: none; }
        .section-content.active { display: block; }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .quick-action {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: var(--primary);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        .quick-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .quick-action i {
            font-size: 28px;
            margin-bottom: 10px;
            color: var(--secondary);
        }
        .quick-action span {
            display: block;
            font-weight: 600;
            font-size: 14px;
        }

        /* Section Header */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title i { color: var(--secondary); }

        /* Courses Grid */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .course-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        .course-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .course-title {
            color: var(--primary);
            font-size: 16px;
            font-weight: 600;
        }
        .course-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .course-description {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 12px;
        }
        .course-stats {
            display: flex;
            gap: 15px;
            font-size: 13px;
            color: var(--gray);
            margin-bottom: 15px;
        }
        .course-stats i { margin-right: 5px; }
        .course-actions { display: flex; gap: 10px; }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                max-width: none;
            }
            
            .filter-group {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <img src="../assets/images/logo1.jpeg" alt="Educator Logo" class="logo-img">
                    <div class="logo-text">
                        <h2>Educator</h2>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Principal</div>
                    <div class="nav-item">
                        <a href="#" class="nav-link active" data-section="dashboard">
                            <i class="fas fa-th-large"></i>
                            Dashboard
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="Cours_admin.php" class="nav-link" target="_blank">
                            <i class="fas fa-book"></i>
                            Cours
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="Quiz_admin.php" class="nav-link" target="_blank">
                            <i class="fas fa-clipboard-check"></i>
                            Évaluations
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="Users_admin.php" class="nav-link" target="_blank">
                            <i class="fas fa-users"></i>
                            Utilisateurs
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="Cours_pdf_admin.php" class="nav-link" target="_blank">
                            <i class="fas fa-file-pdf"></i>
                            Cours PDF
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="Resultats_admin.php" class="nav-link" target="_blank">
                            <i class="fas fa-chart-line"></i>
                            Résultats
                        </a>
                    </div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Gestion</div>
                    <div class="nav-item">
                        <a href="affectations.php" class="nav-link" target="_blank">
                            <i class="fas fa-users-cog"></i>
                            Affectations
                        </a>
                    </div>
                </div>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-card">
                    <div class="user-avatar"><?php echo htmlspecialchars($initials); ?></div>
                    <div class="user-info">
                        <h4><?php echo htmlspecialchars($user_name); ?></h4>
                        <p>Administrateur</p>
                    </div>
                </div>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">

            <!-- Header -->
            <div class="page-header">
                <div class="page-title">
                    <h1>Dashboard Administrateur</h1>
                    <p>Bienvenue, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?> - Voici un aperçu de votre plateforme</p>
                </div>
                <div class="header-actions">
                    <a href="logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>
            
            <!-- Alert Message -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_users']); ?></h3>
                            <p>Total utilisateurs</p>
                        </div>
                        <div class="stat-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> +12% ce mois
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_students']); ?></h3>
                            <p>Étudiants</p>
                        </div>
                        <div class="stat-icon students">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> +8% ce mois
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_teachers']); ?></h3>
                            <p>Enseignants</p>
                        </div>
                        <div class="stat-icon teachers">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['active_courses']); ?>/<?php echo $stats['total_courses']; ?></h3>
                            <p>Cours actifs</p>
                        </div>
                        <div class="stat-icon courses">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_quiz']); ?></h3>
                            <p>Évaluations</p>
                        </div>
                        <div class="stat-icon quiz">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_inscriptions']); ?></h3>
                            <p>Inscriptions</p>
                        </div>
                        <div class="stat-icon inscriptions">
                            <i class="fas fa-user-plus"></i>
                        </div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> +15% ce mois
                    </div>
                </div>
            </div>
            
            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Users -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Utilisateurs récents</h3>
                        <a href="Users_admin.php" class="btn btn-sm btn-outline">Voir tout</a>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Utilisateur</th>
                                        <th>Rôle</th>
                                        <th>Date inscription</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_users)): ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; padding: 40px; color: var(--gray);">
                                               Aucun utilisateur trouvé
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_users as $user): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 12px;">
                                                    <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px;">
                                                        <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div style="font-weight: 500;"><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></div>
                                                        <div style="font-size: 12px; color: var(--gray);"><?php echo htmlspecialchars($user['email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="role-badge <?php echo strtolower($user['role']); ?>">
                                                    <?php 
                                                        $role_map = ['ADMIN' => 'Admin', 'ENSEIGNANT' => 'Enseignant', 'ETUDIANT' => 'Étudiant'];
                                                        echo $role_map[$user['role']] ?? $user['role'];
                                                    ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($user['date_creation'])); ?></td>
                                            
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Activités récentes</h3>
                    </div>
                    <div class="card-body">
                        <ul class="activity-list">
                            <?php if (empty($recent_activities)): ?>
                                <li style="text-align: center; padding: 20px; color: var(--gray);">
                                    Aucune activité récente
                                </li>
                            <?php else: ?>
                                <?php foreach ($recent_activities as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-icon enrollment">
                                        <i class="fas fa-user-plus"></i>
                                    </div>
                                    <div class="activity-content">
                                        <p><?php echo htmlspecialchars($activity['user_name']); ?> s'est inscrit à <strong><?php echo htmlspecialchars($activity['course_title']); ?></strong></p>
                                        <span><?php echo date('d/m/Y', strtotime($activity['date'])); ?></span>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Courses Section -->
            <div class="section-content" id="courses">
                <div class="page-header">
                    <h1>Gestion des Cours</h1>
                    <p>Gérez tous les cours de la plateforme</p>
                </div>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-book"></i> Liste des cours</div>
                    <a href="ajouter_cours.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouveau cours</a>
                </div>
                
                <?php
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
                ?>
                
                <?php if (empty($all_courses)): ?>
                    <div class="card" style="text-align: center; padding: 50px;">
                        <i class="fas fa-book-open" style="font-size: 50px; color: var(--gray); margin-bottom: 20px;"></i>
                        <p style="color: var(--gray);">Aucun cours créé</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($courses_by_teacher as $teacher => $courses): ?>
                        <div class="section-header" style="margin-top: 20px;">
                            <div class="section-title"><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($teacher); ?> (<?php echo count($courses); ?> cours)</div>
                        </div>
                        <div class="courses-grid">
                            <?php foreach ($courses as $course): ?>
                                <div class="course-card">
                                    <div class="course-header">
                                        <h3 class="course-title"><?php echo htmlspecialchars($course['titre']); ?></h3>
                                        <span class="course-badge badge-<?php echo $course['statut'] === 'ACTIF' ? 'success' : 'warning'; ?>"><?php echo $course['statut']; ?></span>
                                    </div>
                                    <p class="course-description"><?php echo htmlspecialchars($course['description'] ?? 'Aucune description'); ?></p>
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
            
            <!-- Quiz Section -->
            <div class="section-content" id="quiz">
                <div class="page-header">
                    <h1>Gestion des Évaluations</h1>
                    <p>Gérez tous les quiz et évaluations</p>
                </div>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-clipboard-check"></i> Liste des évaluations</div>
                    <a href="ajouter_quiz.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle évaluation</a>
                </div>
                
                <?php
                try {
                    $stmt = $pdo->query("SELECT q.*, c.titre as course_title FROM quiz q JOIN cours c ON q.id_cours = c.id_cours ORDER BY q.date_debut DESC LIMIT 20");
                    $all_quiz = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $all_quiz = [];
                }
                ?>
                
                <div class="card">
                    <?php if (empty($all_quiz)): ?>
                        <p style="color: var(--gray); text-align: center; padding: 30px;">Aucune évaluation créée</p>
                    <?php else: ?>
                        <table>
                            <thead><tr><th>Titre</th><th>Cours</th><th>Date</th><th>Statut</th></tr></thead>
                            <tbody>
                                <?php foreach ($all_quiz as $quiz): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($quiz['titre']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($quiz['course_title']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($quiz['date_debut'])); ?></td>
                                        <td><span class="badge badge-<?php echo strtotime($quiz['date_fin']) > time() ? 'success' : 'warning' ; ?>"><?php echo strtotime($quiz['date_fin']) > time() ? 'Actif' : 'Terminé'; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Users Section -->
            <div class="section-content" id="users">
                <div class="page-header">
                    <h1>Gestion des Utilisateurs</h1>
                    <p>Gérez tous les utilisateurs</p>
                </div>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-users"></i> Liste des utilisateurs</div>
                    <a href="register.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvel utilisateur</a>
                </div>
                
                <div class="card">
                    <table>
                        <thead><tr><th>Utilisateur</th><th>Email</th><th>Rôle</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><span class="badge badge-<?php echo $user['role'] === 'ENSEIGNANT' ? 'info' : 'success'; ?>"><?php echo $user['role']; ?></span></td>
                                    <td>
                                        <?php if ($user['role'] === 'ETUDIANT'): ?>
                                        <a href="generate_certificate.php?student=<?php echo $user['id_user']; ?>" class="btn btn-sm btn-success" title="Generer certificat" target="_blank">
                                            <i class="fas fa-certificate"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="?edit=<?php echo $user['id_user']; ?>" class="btn btn-sm btn-outline" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($user['id_user'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?php echo $user['id_user']; ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- PDF Courses Section -->
            <div class="section-content" id="pdf-courses">
                <div class="page-header">
                    <h1>Cours PDF</h1>
                    <p>Gérez les documents PDF</p>
                </div>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-file-pdf"></i> Documents PDF</div>
                    <a href="ajouter_cours_pdf.php" class="btn btn-primary"><i class="fas fa-plus"></i> Ajouter PDF</a>
                </div>
                
                <?php
                try {
                    $stmt = $pdo->query("SELECT c.* FROM cours c WHERE c.pdf_path IS NOT NULL AND c.pdf_path != '' ORDER BY c.date_creation DESC");
                    $pdf_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $pdf_list = [];
                }
                ?>
                
                <?php if (empty($pdf_list)): ?>
                    <div class="card" style="text-align: center; padding: 50px;">
                        <i class="fas fa-file-pdf" style="font-size: 50px; color: var(--gray); margin-bottom: 20px;"></i>
                        <p style="color: var(--gray);">Aucun document PDF</p>
                    </div>
                <?php else: ?>
                    <div class="courses-grid">
                        <?php foreach ($pdf_list as $pdf): ?>
                            <div class="course-card">
                                <div class="course-header"><h3 class="course-title"><i class="fas fa-file-pdf" style="color: #dc2626;"></i> <?php echo htmlspecialchars($pdf['titre']); ?></h3></div>
                                <p class="course-description"><?php echo htmlspecialchars($pdf['description'] ?? ''); ?></p>
                                <div class="course-actions">
                                    <a href="voir_cours_pdf.php?file=<?php echo urlencode($pdf['pdf_path']); ?>&title=<?php echo urlencode($pdf['titre']); ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> Voir</a>
                                    <a href="<?php echo htmlspecialchars($pdf['pdf_path']); ?>" download class="btn btn-sm btn-outline"><i class="fas fa-download"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Results Section -->
            <div class="section-content" id="results">
                <div class="page-header">
                    <h1>Résultats</h1>
                    <p>Visualisez les performances</p>
                </div>
                
                <?php
                try {
                    $stmt = $pdo->query("SELECT CONCAT(u.prenom, ' ', u.nom) as student_name, AVG(r.note) as moyenne, COUNT(t.id_tentative) as nb_quiz FROM etudiants e JOIN users u ON e.id_user = u.id_user LEFT JOIN tentatives t ON e.id_etudiant = t.id_etudiant LEFT JOIN resultats r ON t.id_tentative = r.id_tentative GROUP BY e.id_etudiant HAVING nb_quiz > 0 ORDER BY moyenne DESC LIMIT 20");
                    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) { $results = []; }
                ?>
                
                <div class="card">
                    <table>
                        <thead><tr><th>Rang</th><th>Étudiant</th><th>Moyenne</th><th>Quiz</th></tr></thead>
                        <tbody>
                            <?php foreach ($results as $index => $r): ?>
                                <tr><td><span class="badge badge-<?php echo $index < 3 ? 'success' : 'info'; ?>">#<?php echo $index + 1; ?></span></td><td><strong><?php echo htmlspecialchars($r['student_name']); ?></strong></td><td><?php echo number_format($r['moyenne'], 1); ?>/20</td><td><?php echo $r['nb_quiz']; ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Settings Section -->
            <!-- Affectations Section -->
            <div class="section-content" id="affectations">
                <div class="page-header">
                    <h1>Gestion des Affectations</h1>
                    <p>Assignation des étudiants aux enseignants (Salles/Classes)</p>
                </div>
                
                <?php
                // Get stats for affectations
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM affectations_enseignants WHERE actif = 1");
                    $total_affectations = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM etudiants");
                    $total_etudiants = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM enseignants");
                    $total_enseignants = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                } catch (PDOException $e) {
                    $total_affectations = 0;
                    $total_etudiants = 0;
                    $total_enseignants = 0;
                }
                ?>
                
                <!-- Stats Cards -->
                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div class="stat-card" style="background: linear-gradient(135deg, #1A2B6D 0%, #FF8C58 100%); padding: 20px; border-radius: 12px; color: white;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <i class="fas fa-link" style="font-size: 32px; opacity: 0.9;"></i>
                            <div>
                                <h3 style="margin: 0; font-size: 28px;"><?php echo $total_affectations; ?></h3>
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Affectations actives</p>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%); padding: 20px; border-radius: 12px; color: white;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <i class="fas fa-user-graduate" style="font-size: 32px; opacity: 0.9;"></i>
                            <div>
                                <h3 style="margin: 0; font-size: 28px;"><?php echo $total_etudiants; ?></h3>
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Total étudiants</p>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #FF6B7E 0%, #1A2B6D 100%); padding: 20px; border-radius: 12px; color: white;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <i class="fas fa-chalkboard-teacher" style="font-size: 32px; opacity: 0.9;"></i>
                            <div>
                                <h3 style="margin: 0; font-size: 28px;"><?php echo $total_enseignants; ?></h3>
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Total enseignants</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-user-plus"></i> Nouvelle affectation</div>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <!-- Bouton d'affectation automatique -->
                        <div style="margin-bottom: 20px; padding: 15px; background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%); border-radius: 10px; border: 1px solid #0ea5e9;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                <div>
                                    <h4 style="margin: 0 0 5px 0; color: #0369a1; font-size: 16px;"><i class="fas fa-magic"></i> Affectation automatique aléatoire</h4>
                                    <p style="margin: 0; color: #075985; font-size: 13px;">Attribuez aléatoirement tous les étudiants non affectés aux enseignants</p>
                                </div>
                                <button type="button" id="btnAutoAffect" class="btn btn-success" onclick="effectuerAffectationAuto()">
                                    <i class="fas fa-random"></i> Affecter automatiquement
                                </button>
                            </div>
                            <div id="autoAffectProgress" style="display: none; margin-top: 15px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-spinner fa-spin" style="color: #0ea5e9;"></i>
                                    <span id="autoAffectStatus" style="color: #0369a1;">Traitement en cours...</span>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST" action="?" style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Étudiant</label>
                                <select name="id_etudiant" id="id_etudiant" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT e.id_etudiant, u.prenom, u.nom, e.matricule FROM etudiants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom, u.prenom");
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo '<option value="' . $row['id_etudiant'] . '">' . htmlspecialchars($row['prenom'] . ' ' . $row['nom'] . ' - ' . $row['matricule']) . '</option>';
                                        }
                                    } catch (PDOException $e) {}
                                    ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Enseignant</label>
                                <select name="id_enseignant" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT e.id_enseignant, u.prenom, u.nom, e.specialite FROM enseignants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom, u.prenom");
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo '<option value="' . $row['id_enseignant'] . '">' . htmlspecialchars($row['prenom'] . ' ' . $row['nom']) . '</option>';
                                        }
                                    } catch (PDOException $e) {}
                                    ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Date de début</label>
                                <input type="date" name="date_debut" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Date de fin (optionnel)</label>
                                <input type="date" name="date_fin">
                            </div>
                            <button type="submit" name="add_affectation" class="btn btn-primary"><i class="fas fa-plus"></i> Affecter</button>
                        </form>
                    </div>
                </div>
                
                <?php
                // Traitement de l'ajout d'affectation
                if (isset($_POST['add_affectation'])) {
                    $id_etudiant = intval($_POST['id_etudiant']);
                    $id_enseignant = intval($_POST['id_enseignant']);
                    $date_debut = $_POST['date_debut'];
                    $date_fin = !empty($_POST['date_fin']) ? $_POST['date_fin'] : null;
                    
                    if ($id_etudiant > 0 && $id_enseignant > 0 && !empty($date_debut)) {
                        try {
                            // Désactiver les anciennes affectations actives
                            $stmt = $pdo->prepare("UPDATE affectations_enseignants SET actif = 0 WHERE id_etudiant = ? AND actif = 1");
                            $stmt->execute([$id_etudiant]);
                            
                            // Ajouter la nouvelle affectation
                            $stmt = $pdo->prepare("INSERT INTO affectations_enseignants (id_etudiant, id_enseignant, date_debut, date_fin, actif) VALUES (?, ?, ?, ?, 1)");
                            $stmt->execute([$id_etudiant, $id_enseignant, $date_debut, $date_fin]);
                            echo '<div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;"><i class="fas fa-check-circle"></i> Affectation créée avec succès!</div>';
                        } catch (PDOException $e) {
                            echo '<div class="alert alert-error" style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;"><i class="fas fa-exclamation-circle"></i> Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
                        }
                    }
                }
                
                // Suppression d'affectation
                if (isset($_GET['delete_affectation'])) {
                    $id_affectation = intval($_GET['delete_affectation']);
                    try {
                        $stmt = $pdo->prepare("DELETE FROM affectations_enseignants WHERE id_affectation = ?");
                        $stmt->execute([$id_affectation]);
                        echo '<div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;"><i class="fas fa-check-circle"></i> Affectation supprimée!</div>';
                    } catch (PDOException $e) {}
                }
                ?>
                
                <div class="section-header">
                    <div class="section-title"><i class="fas fa-list"></i> Affectations actuelles</div>
                </div>
                
                <?php
                try {
                    $stmt = $pdo->query("SELECT a.*, 
                        CONCAT(u1.prenom, ' ', u1.nom) as etudiant_nom, 
                        et.matricule, et.niveau, et.filiere,
                        CONCAT(u2.prenom, ' ', u2.nom) as enseignant_nom,
                        u2.email as enseignant_email
                        FROM affectations_enseignants a
                        JOIN etudiants et ON a.id_etudiant = et.id_etudiant
                        JOIN users u1 ON et.id_user = u1.id_user
                        JOIN enseignants ens ON a.id_enseignant = ens.id_enseignant
                        JOIN users u2 ON ens.id_user = u2.id_user
                        WHERE a.actif = 1
                        ORDER BY a.date_affectation DESC");
                    $affectations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $affectations = [];
                }
                
                // Get all students for the "without affectation" section
                try {
                    $stmt = $pdo->query("SELECT e.id_etudiant, u.prenom, u.nom, e.matricule, e.niveau, e.filiere FROM etudiants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom, u.prenom");
                    $all_etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $all_etudiants = [];
                }
                
                // Get IDs of students with active affectations
                $affectes = array_column($affectations, 'id_etudiant');
                $etud_sans_affect = [];
                foreach ($all_etudiants as $etud) {
                    if (!in_array($etud['id_etudiant'], $affectes)) {
                        $etud_sans_affect[] = $etud;
                    }
                }
                ?>
                
                <div class="card">
                    <?php if (empty($affectations)): ?>
                        <p style="color: var(--gray); text-align: center; padding: 30px;">Aucune affectation active</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Matricule</th>
                                    <th>Niveau</th>
                                    <th>Filière</th>
                                    <th>Enseignant</th>
                                    <th>Date début</th>
                                    <th>Date fin</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($affectations as $aff): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($aff['etudiant_nom']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($aff['matricule']); ?></td>
                                        <td><?php echo htmlspecialchars($aff['niveau'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($aff['filiere'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($aff['enseignant_nom']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($aff['date_debut'])); ?></td>
                                        <td><?php echo !empty($aff['date_fin']) ? date('d/m/Y', strtotime($aff['date_fin'])) : '-'; ?></td>
                                        <td>
                                            <div style="display: flex; gap: 5px;">
                                                <button type="button" class="btn btn-sm btn-outline" title="Imprimer" onclick="imprimerAffectation(<?php echo $aff['id_affectation']; ?>)"><i class="fas fa-print"></i></button>
                                                <button type="button" class="btn btn-sm btn-primary" title="Modifier" onclick="modifierAffectation(<?php echo $aff['id_affectation']; ?>, <?php echo $aff['id_etudiant']; ?>, <?php echo $aff['id_enseignant']; ?>)"><i class="fas fa-edit"></i></button>
                                                <a href="?delete_affectation=<?php echo $aff['id_affectation']; ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer cette affectation?')"><i class="fas fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <!-- Students without affectation section -->
                <div class="section-header" style="margin-top: 30px;">
                    <div class="section-title"><i class="fas fa-user-plus"></i> Étudiants sans affectation (<?php echo count($etud_sans_affect); ?>)</div>
                </div>
                
                <div class="card">
                    <?php if (empty($etud_sans_affect)): ?>
                        <div style="text-align: center; padding: 30px; color: #065f46;">
                            <i class="fas fa-check-circle" style="font-size: 40px; margin-bottom: 10px;"></i>
                            <p>Tous les étudiants sont affectés!</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Matricule</th>
                                    <th>Niveau</th>
                                    <th>Filière</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($etud_sans_affect as $etud): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($etud['prenom'] . ' ' . $etud['nom']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($etud['matricule']); ?></td>
                                        <td><?php echo htmlspecialchars($etud['niveau'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($etud['filiere'] ?? '-'); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="selectStudent(<?php echo $etud['id_etudiant']; ?>)">
                                                <i class="fas fa-plus"></i> Affecter
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <script>
                function selectStudent(id) {
                    document.getElementById('id_etudiant').value = id;
                    document.querySelector('form').scrollIntoView({behavior: 'smooth'});
                }
                
                // Données pour l'affectation automatique
                var etudiantsSansAffect = <?php echo json_encode($etud_sans_affect); ?>;
                var enseignants = [];
                
                // Charger les enseignants
                <?php
                try {
                    $stmt = $pdo->query("SELECT e.id_enseignant, u.prenom, u.nom, e.specialite FROM enseignants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom, u.prenom");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "enseignants.push({id_enseignant: " . $row['id_enseignant'] . ", nom: '" . addslashes($row['prenom'] . ' ' . $row['nom']) . "', specialite: '" . addslashes($row['specialite'] ?? '') . "'});\n";
                    }
                } catch (PDOException $e) {}
                ?>;
                
                function effectuerAffectationAuto() {
                    if (etudiantsSansAffect.length === 0) {
                        alert('Aucun étudiant à affecter!');
                        return;
                    }
                    
                    if (enseignants.length === 0) {
                        alert('Aucun enseignant disponible!');
                        return;
                    }
                    
                    if (!confirm('Voulez-vous affecter aléatoirement ' + etudiantsSansAffect.length + ' étudiants aux ' + enseignants.length + ' enseignants?')) {
                        return;
                    }
                    
                    var progressDiv = document.getElementById('autoAffectProgress');
                    var statusSpan = document.getElementById('autoAffectStatus');
                    var btn = document.getElementById('btnAutoAffect');
                    
                    progressDiv.style.display = 'block';
                    btn.disabled = true;
                    
                    // Créer les affectations aléatoires
                    var affectations = [];
                    etudiantsSansAffect.forEach(function(etudiant) {
                        // Sélection aléatoire d'un enseignant
                        var randomIndex = Math.floor(Math.random() * enseignants.length);
                        var enseignant = enseignants[randomIndex];
                        
                        affectations.push({
                            id_etudiant: etudiant.id_etudiant,
                            id_enseignant: enseignant.id_enseignant
                        });
                    });
                    
                    // Envoyer les données au serveur
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', '?', true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    
                    xhr.onreadystatechange = function() {
                        if (xhr.readyState === 4) {
                            btn.disabled = false;
                            progressDiv.style.display = 'none';
                            
                            if (xhr.status === 200) {
                                try {
                                    var response = JSON.parse(xhr.responseText);
                                    if (response.success) {
                                        alert('Affectations créées avec succès!\n\n' + affectations.length + ' étudiant(s) ont été affectés aléatoirement aux enseignants.');
                                        // Recharger la page pour voir les nouvelles affectations
                                        location.reload();
                                    } else {
                                        alert('Erreur: ' + response.message);
                                    }
                                } catch(e) {
                                    // Si ce n'est pas du JSON, la page s'est reloadée
                                    location.reload();
                                }
                            } else {
                                alert('Erreur lors de la communication avec le serveur');
                            }
                        }
                    };
                    
                    statusSpan.textContent = 'Affectation de ' + affectations.length + ' étudiants...';
                    
                    var postData = 'action=auto_affect&affectations=' + encodeURIComponent(JSON.stringify(affectations));
                    xhr.send(postData);
                }
                </script>
            </div>
        </main>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // Search functionality
        document.querySelector('.search-box input').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
        
        // Filter functionality
        document.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('change', function() {
                const role = document.getElementById('roleFilter')?.value || 'all';
                const rows = document.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    if (role === 'all') {
                        row.style.display = '';
                    } else {
                        const rowRole = row.querySelector('.role-badge')?.textContent.toLowerCase() || '';
                        row.style.display = rowRole.includes(role) ? '' : 'none';
                    }
                });
            });
        });

        // Section Navigation
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.section-content').forEach(s => s.classList.remove('active'));
            // Show target section
            const target = document.getElementById(sectionId);
            if (target) {
                target.classList.add('active');
            }
            // Update nav
            document.querySelectorAll('.nav-link').forEach(n => n.classList.remove('active'));
            document.querySelector(`.nav-link[data-section="${sectionId}"]`)?.classList.add('active');
        }

        // Add click handlers to nav links
        document.querySelectorAll('.nav-link[data-section]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.getAttribute('data-section');
                // Rediriger vers la page avec le paramètre section
                window.location.href = '?section=' + section;
            });
        });
        
        // Vérifier si une section est spécifiée dans l'URL et l'afficher
        const urlParams = new URLSearchParams(window.location.search);
        const sectionParam = urlParams.get('section');
        if (sectionParam) {
            showSection(sectionParam);
        } else {
            // Afficher la section dashboard par défaut
            showSection('dashboard');
        }
        
        // Fonction pour imprimer une affectation
        function imprimerAffectation(idAffectation) {
            window.open('?imprimer_affectation=' + idAffectation, '_blank');
        }
        
        // Fonction pour modifier une affectation
        function modifierAffectation(idAffectation, idEtudiant, idEnseignant) {
            // Remplir le formulaire de modification
            document.getElementById('id_etudiant').value = idEtudiant;
            document.querySelector('select[name="id_enseignant"]').value = idEnseignant;
            
            // Faire défiler vers le formulaire
            document.querySelector('form').scrollIntoView({behavior: 'smooth'});
            
            // Ajouter un champ caché pour l'ID de l'affectation
            let inputId = document.getElementById('affectation_id');
            if (!inputId) {
                inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'edit_affectation_id';
                inputId.id = 'affectation_id';
                document.querySelector('form').appendChild(inputId);
            }
            inputId.value = idAffectation;
            
            // Changer le texte du bouton
            const btn = document.querySelector('button[name="add_affection"]');
            if (btn) {
                btn.innerHTML = '<i class="fas fa-save"></i> Modifier';
            }
            
            alert('Modifiez les informations et cliquez sur "Modifier" pour enregistrer les changements.');
        }
    </script>
</body>
</html>
