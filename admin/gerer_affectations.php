<?php
/**
 * Gestion des affectations étudiants-enseignants (Salles/Classes)
 * Page dédiée pour l'administrateur
 */

require_once __DIR__ . '/../includes/bootstrap.php';

Auth::init($pdo);
Auth::requireRole('admin');

$user_name = $_SESSION['user_name'] ?? 'Admin';

// Calculer les initiales
$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') $initials .= mb_strtoupper(mb_substr($p, 0, 1));
}
$initials = substr($initials, 0, 2);

$message = '';
$message_type = '';

// Traitement de l'ajout d'affectation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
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
            
            $message = 'Affectation créée avec succès!';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Erreur: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Suppression d'affectation
if (isset($_GET['delete'])) {
    $id_affectation = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM affectations_enseignants WHERE id_affectation = ?");
        $stmt->execute([$id_affectation]);
        $message = 'Affectation supprimée!';
        $message_type = 'success';
    } catch (PDOException $e) {
        $message = 'Erreur: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Récupérer tous les étudiants
try {
    $stmt = $pdo->query("SELECT e.id_etudiant, u.prenom, u.nom, e.matricule, e.niveau, e.filiere 
        FROM etudiants e 
        JOIN users u ON e.id_user = u.id_user 
        ORDER BY u.nom, u.prenom");
    $etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $etudiants = [];
}

// Récupérer tous les enseignants
try {
    $stmt = $pdo->query("SELECT e.id_enseignant, u.prenom, u.nom, e.specialite 
        FROM enseignants e 
        JOIN users u ON e.id_user = u.id_user 
        ORDER BY u.nom, u.prenom");
    $enseignants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $enseignants = [];
}

// Récupérer les affectations actives
try {
    $stmt = $pdo->query("SELECT a.*, 
        CONCAT(u1.prenom, ' ', u1.nom) as etudiant_nom, 
        e.matricule, e.niveau, e.filiere,
        CONCAT(u2.prenom, ' ', u2.nom) as enseignant_nom,
        u2.email as enseignant_email
        FROM affectations_enseignants a
        JOIN etudiants e ON a.id_etudiant = e.id_etudiant
        JOIN users u1 ON e.id_user = u1.id_user
        JOIN enseignants ens ON a.id_enseignant = ens.id_enseignant
        JOIN users u2 ON ens.id_user = u2.id_user
        WHERE a.actif = 1
        ORDER BY a.date_affectation DESC");
    $affectations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $affectations = [];
}

// Statistiques
$total_affectations = count($affectations);
$total_etudiants = count($etudiants);
$total_enseignants = count($enseignants);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Affectations - Educator</title>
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
            --sidebar-width: 260px;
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
        
        /* Main Layout */
        .main-container {
            display: flex;
            min-height: calc(100vh - 90px);
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            position: fixed;
            top: 90px;
            bottom: 0;
            left: 0;
            overflow-y: auto;
            padding: 20px 0;
        }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 25px;
            color: var(--gray);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: linear-gradient(90deg, rgba(255,140,88,0.1) 0%, transparent 100%);
            color: var(--primary);
            border-left-color: var(--secondary);
        }
        
        /* Content */
        .content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px 40px;
        }
        
        .page-header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .page-header h1 {
            color: var(--primary);
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .stat-icon {
            width: 50px; height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        .stat-icon.affectations { background: var(--primary); }
        .stat-icon.etudiants { background: var(--secondary); }
        .stat-icon.enseignants { background: var(--success); }
        .stat-info h3 { font-size: 24px; color: var(--dark); }
        .stat-info p { font-size: 14px; color: var(--gray); }
        
        /* Card */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%);
            padding: 20px 25px;
            color: white;
        }
        .card-header h3 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-body { padding: 25px; }
        
        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }
        .form-group { margin-bottom: 0; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 600;
            font-size: 14px;
        }
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
        }
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(255, 140, 88, 0.1);
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 107, 126, 0.4);
        }
        .btn-sm {
            padding: 8px 12px;
            font-size: 13px;
        }
        .btn-outline {
            background: transparent;
            border: 1px solid var(--gray);
            color: var(--gray);
        }
        .btn-outline:hover {
            background: var(--light);
            color: var(--dark);
        }
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        /* Message */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #f9fafb;
            font-weight: 600;
            color: var(--dark);
        }
        tr:hover { background: #f9fafb; }
        
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }
        .empty-state i {
            font-size: 50px;
            margin-bottom: 15px;
            opacity: 0.3;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header { padding: 15px 20px; }
            .sidebar { transform: translateX(-100%); }
            .content { margin-left: 0; padding: 20px; }
            .page-header { flex-direction: column; gap: 15px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo-container">
                <img src="../assets/images/Logo1.jpeg" alt="Logo" class="logo-img">
                <span class="logo-text">Marelle</span>
            </div>
        </div>
        <div class="header-right">
            <div class="user-profile">
                <div class="user-avatar"><?php echo htmlspecialchars($initials); ?></div>
                <div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user_name); ?></div>
                    <div style="font-size: 12px; opacity: 0.8;">Administrateur</div>
                </div>
            </div>
            <a href="logout.php" class="btn" style="background: rgba(255,255,255,0.15); color: white;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
    
    <div class="main-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <ul class="sidebar-menu">
                <li>
                    <a href="Tableau_de_bord_administrateur_v2.php">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="gerer_affectations.php" class="active">
                        <i class="fas fa-users-cog"></i> Affectations
                    </a>
                </li>
                <li>
                    <a href="Tableau_de_bord_administrateur_v2.php#courses">
                        <i class="fas fa-book"></i> Cours
                    </a>
                </li>
                <li>
                    <a href="Tableau_de_bord_administrateur_v2.php#users">
                        <i class="fas fa-users"></i> Utilisateurs
                    </a>
                </li>
                <li>
                    <a href="generate_certificate.php">
                        <i class="fas fa-certificate"></i> Certificats
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Content -->
        <main class="content">
            <div class="page-header">
                <h1><i class="fas fa-users-cog"></i> Gestion des Affectations</h1>
                <a href="Tableau_de_bord_administrateur_v2.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon affectations"><i class="fas fa-link"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_affectations; ?></h3>
                        <p>Affectations actives</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon etudiants"><i class="fas fa-user-graduate"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_etudiants; ?></h3>
                        <p>Total étudiants</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon enseignants"><i class="fas fa-chalkboard-teacher"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_enseignants; ?></h3>
                        <p>Total enseignants</p>
                    </div>
                </div>
            </div>
            
            <!-- Formulaire d'ajout -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-plus-circle"></i> Nouvelle Affectation</h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="form-grid">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="form-group">
                            <label for="id_etudiant"><i class="fas fa-user-graduate"></i> Étudiant</label>
                            <select id="id_etudiant" name="id_etudiant" required>
                                <option value="">-- Sélectionner un étudiant --</option>
                                <?php foreach ($etudiants as $etud): ?>
                                    <option value="<?php echo $etud['id_etudiant']; ?>">
                                        <?php echo htmlspecialchars($etud['prenom'] . ' ' . $etud['nom'] . ' - ' . $etud['matricule']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_enseignant"><i class="fas fa-chalkboard-teacher"></i> Enseignant</label>
                            <select id="id_enseignant" name="id_enseignant" required>
                                <option value="">-- Sélectionner un enseignant --</option>
                                <?php foreach ($enseignants as $ens): ?>
                                    <option value="<?php echo $ens['id_enseignant']; ?>">
                                        <?php echo htmlspecialchars($ens['prenom'] . ' ' . $ens['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_debut"><i class="fas fa-calendar"></i> Date de début</label>
                            <input type="date" id="date_debut" name="date_debut" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_fin"><i class="fas fa-calendar-check"></i> Date de fin (optionnel)</label>
                            <input type="date" id="date_fin" name="date_fin">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Créer l'affectation
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Liste des affectations -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Affectations Actives (<?php echo count($affectations); ?>)</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($affectations)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users-slash"></i>
                            <p>Aucune affectation active</p>
                            <p>Créez une nouvelle affectation ci-dessus</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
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
                                <?php foreach ($affectations as $index => $aff): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><strong><?php echo htmlspecialchars($aff['etudiant_nom']); ?></strong></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($aff['matricule']); ?></span></td>
                                        <td><?php echo htmlspecialchars($aff['niveau'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($aff['filiere'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($aff['enseignant_nom']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($aff['date_debut'])); ?></td>
                                        <td><?php echo !empty($aff['date_fin']) ? date('d/m/Y', strtotime($aff['date_fin'])) : '-'; ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $aff['id_affectation']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette affectation?')"
                                               title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Étudiants sans affectation -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user-plus"></i> Étudiants sans affectation</h3>
                </div>
                <div class="card-body">
                    <?php
                    // Récupérer les étudiants sans affectation active
                    $etud_sans_affect = [];
                    $affectes = array_column($affectations, 'id_etudiant');
                    foreach ($etudiants as $etud) {
                        if (!in_array($etud['id_etudiant'], $affectes)) {
                            $etud_sans_affect[] = $etud;
                        }
                    }
                    ?>
                    <?php if (empty($etud_sans_affect)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle" style="color: var(--success); opacity: 1;"></i>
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
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($etud['matricule']); ?></span></td>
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
            </div>
        </main>
    </div>
    
    <script>
        function selectStudent(id) {
            document.getElementById('id_etudiant').value = id;
            document.getElementById('id_etudiant').scrollIntoView({behavior: 'smooth'});
        }
    </script>
</body>
</html>
