<?php
/**
 * Page des Affectations - Educator
 * Gestion des affectations étudiants-enseignants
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

$message = '';
$message_type = '';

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
            
            $message = "Affectation créée avec succès!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Affectation automatique
if (isset($_POST['action']) && $_POST['action'] === 'auto_affect') {
    $affectations_data = json_decode($_POST['affectations'] ?? '[]', true);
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
                    $stmt_disable->execute([$id_etudiant]);
                    $stmt_insert->execute([$id_etudiant, $id_enseignant, $date_debut, null]);
                }
            }
            
            $pdo->commit();
            $message = "Affectations automatiques créées avec succès!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Erreur: " . $e->getMessage();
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
        $message = "Affectation supprimée!";
        $message_type = 'success';
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression.";
        $message_type = 'error';
    }
}

// Récupérer les statistiques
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

// Récupérer les affectations actives (créées automatiquement)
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
        WHERE a.actif = 1 AND a.date_affectation >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY a.date_affectation DESC");
    $affectations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $affectations = [];
}

// Récupérer tous les étudiants
try {
    $stmt = $pdo->query("SELECT e.id_etudiant, u.prenom, u.nom, e.matricule, e.niveau, e.filiere FROM etudiants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom, u.prenom");
    $all_etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_etudiants = [];
}

// Récupérer tous les enseignants
try {
    $stmt = $pdo->query("SELECT e.id_enseignant, u.prenom, u.nom, e.specialite FROM enseignants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom, u.prenom");
    $all_enseignants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_enseignants = [];
}

// Étudiants sans affectation
$affectes = array_column($affectations, 'id_etudiant');
$etud_sans_affect = [];
foreach ($all_etudiants as $etud) {
    if (!in_array($etud['id_etudiant'], $affectes)) {
        $etud_sans_affect[] = $etud;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Affectations - Educator</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 700;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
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
        
        .btn-primary {
            background: var(--gradient);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
        }
        
        .card-header {
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            font-size: 18px;
            color: var(--primary);
        }
        
        .card-body {
            padding: 20px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr) auto;
            gap: 15px;
            align-items: end;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .auto-affect-box {
            background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%);
            border: 1px solid #0ea5e9;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .auto-affect-box h4 {
            color: #0369a1;
            margin-bottom: 5px;
        }
        
        .auto-affect-box p {
            color: #075985;
            font-size: 13px;
            margin-bottom: 10px;
        }
        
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
            color: var(--primary);
            font-size: 13px;
            text-transform: uppercase;
        }
        
        tr:hover {
            background: #f9fafb;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 6px 10px;
            font-size: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 10px;
            color: var(--success-color);
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <a href="Tableau_de_bord_administrateur_v2.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Retour au Dashboard
            </a>
            <h1 style="margin-top: 10px;">Gestion des Affectations</h1>
            <p>Assignation des étudiants aux enseignants</p>
        </div>
        <div class="header-actions">
            <a href="Tableau_de_bord_administrateur_v2.php?section=affectations" class="btn btn-outline">
                <i class="fas fa-columns"></i> Vue Tableau de Bord
            </a>
        </div>
    </div>
    
    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_affectations; ?></h3>
                <p>Affectations actives</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_etudiants; ?></h3>
                <p>Total étudiants</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_enseignants; ?></h3>
                <p>Total enseignants</p>
            </div>
        </div>
        
        <!-- Bouton d'affectation automatique -->
        <div class="auto-affect-box" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <div>
                <h4 style="margin: 0 0 5px 0; color: #0369a1; font-size: 16px;"><i class="fas fa-magic"></i> Affectation automatique aléatoire</h4>
                <p style="margin: 0; color: #075985; font-size: 13px;">Attribuez aléatoirement tous les étudiants non affectés aux enseignants</p>
            </div>
            <button type="button" id="btnAutoAffect" class="btn btn-success" onclick="effectuerAffectationAuto()">
                <i class="fas fa-random"></i> Affecter automatiquement
            </button>
        </div>
        <div id="autoAffectProgress" style="display: none; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; gap: 10px; color: #0ea5e9;">
                <i class="fas fa-spinner fa-spin"></i>
                <span id="autoAffectStatus">Traitement en cours...</span>
            </div>
        </div>
        
        <!-- Liste des affectations -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Affectations actives (<?php echo count($affectations); ?>)</h3>
            </div>
            <div class="card-body">
                <?php if (empty($affectations)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <p>Aucune affectation active</p>
                    </div>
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
                                    <td class="action-buttons">
                                        <a href="?imprimer=<?php echo $aff['id_affectation']; ?>" target="_blank" class="btn btn-sm btn-primary" title="Imprimer">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        <a href="?delete=<?php echo $aff['id_affectation']; ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer cette affectation?')">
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
                <h3><i class="fas fa-user-plus"></i> Étudiants sans affectation (<?php echo count($etud_sans_affect); ?>)</h3>
            </div>
            <div class="card-body">
                <?php if (empty($etud_sans_affect)): ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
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
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($etud_sans_affect as $etud): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($etud['prenom'] . ' ' . $etud['nom']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($etud['matricule']); ?></td>
                                    <td><?php echo htmlspecialchars($etud['niveau'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($etud['filiere'] ?? '-'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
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
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    </body>
</html>
