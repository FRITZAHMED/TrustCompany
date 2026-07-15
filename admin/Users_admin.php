<?php
/**
 * Page des Utilisateurs - Educator
 * Liste de tous les utilisateurs avec CRUD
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

// Mise à jour d'utilisateur
if (isset($_POST['update_user'])) {
    $id_user = intval($_POST['id_user']);
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    
    if ($id_user > 0 && !empty($nom) && !empty($prenom) && !empty($email)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, role = ? WHERE id_user = ?");
            $stmt->execute([$nom, $prenom, $email, $role, $id_user]);
            
            $message = "Utilisateur mis à jour avec succès!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur lors de la mise à jour.";
            $message_type = 'error';
        }
    }
}

// Récupérer tous les utilisateurs
try {
    $stmt = $pdo->query("SELECT u.*, 
        CASE 
            WHEN u.role = 'ETUDIANT' THEN e.matricule
            WHEN u.role = 'ENSEIGNANT' THEN ens.specialite
            ELSE NULL
        END as extra_info
        FROM users u
        LEFT JOIN etudiants e ON u.id_user = e.id_user
        LEFT JOIN enseignants ens ON u.id_user = ens.id_user
        ORDER BY u.date_creation DESC");
    $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_users = [];
}

// Grouper par rôle
$users_by_role = [];
foreach ($all_users as $user) {
    $role = $user['role'] ?? 'Inconnu';
    if (!isset($users_by_role[$role])) {
        $users_by_role[$role] = [];
    }
    $users_by_role[$role][] = $user;
}

// Statistiques
$total_users = count($all_users);
$total_etudiants = count($users_by_role['ETUDIANT'] ?? []);
$total_enseignants = count($users_by_role['ENSEIGNANT'] ?? []);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Educator</title>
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
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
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
        
        .users-table {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .users-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .users-table th, .users-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .users-table th {
            background: #f9fafb;
            font-weight: 600;
            color: var(--primary);
            font-size: 13px;
            text-transform: uppercase;
        }
        
        .users-table tr:hover {
            background: #f9fafb;
        }
        
        .role-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-admin {
            background: #1e293b;
            color: white;
        }
        
        .badge-enseignant {
            background: #3b82f6;
            color: white;
        }
        
        .badge-etudiant {
            background: #22c55e;
            color: white;
        }
        
        .user-info strong {
            display: block;
        }
        
        .user-info small {
            color: var(--gray);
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
            <h1>Gestion des Utilisateurs</h1>
            <p>Liste de tous les utilisateurs de la plateforme</p>
        </div>
    </div>
    
    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>" style="padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_users; ?></h3>
                <p>Total utilisateurs</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_etudiants; ?></h3>
                <p>Étudiants</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_enseignants; ?></h3>
                <p>Enseignants</p>
            </div>
        </div>
        
        <?php if (empty($all_users)): ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <p>Aucun utilisateur</p>
            </div>
        <?php else: ?>
            <?php foreach ($users_by_role as $role => $users): ?>
                <div class="section-title">
                    <i class="fas fa-<?php echo $role === 'ENSEIGNANT' ? 'chalkboard-teacher' : ($role === 'ETUDIANT' ? 'user-graduate' : 'user-shield'); ?>"></i>
                    <?php echo $role === 'ENSEIGNANT' ? 'Enseignants' : ($role === 'ETUDIANT' ? 'Étudiants' : 'Administrateurs'); ?>
                    <span style="font-size: 14px; color: var(--gray); font-weight: normal;">
                        (<?php echo count($users); ?>)
                    </span>
                </div>
                
                <div class="users-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Info</th>
                                <th>Date création</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <strong><?php echo htmlspecialchars(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                                    <td>
                                        <span class="role-badge badge-<?php echo strtolower($role); ?>">
                                            <?php echo $role; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['extra_info'] ?? '-'); ?></td>
                                    <td><?php echo !empty($user['date_creation']) ? date('d/m/Y', strtotime($user['date_creation'])) : '-'; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($user['role'] === 'ETUDIANT'): ?>
                                                <a href="generate_certificate.php?student=<?php echo $user['id_user']; ?>" target="_blank" class="btn btn-sm btn-success" title="Générer certificat">
                                                    <i class="fas fa-certificate"></i>
                                                </a>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="openEditModal(<?php echo $user['id_user']; ?>, '<?php echo addslashes($user['prenom']); ?>', '<?php echo addslashes($user['nom']); ?>', '<?php echo addslashes($user['email']); ?>', '<?php echo $user['role']; ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($user['id_user'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=<?php echo $user['id_user']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cet utilisateur?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    
    <!-- Modal de modification -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="background: white; max-width: 500px; margin: 100px auto; padding: 30px; border-radius: 12px; position: relative;">
            <h2 style="margin-bottom: 20px; color: var(--primary);">Modifier l'utilisateur</h2>
            <form method="POST" action="?">
                <input type="hidden" name="id_user" id="edit_id_user">
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Prénom</label>
                    <input type="text" name="prenom" id="edit_prenom" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Nom</label>
                    <input type="text" name="nom" id="edit_nom" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email</label>
                    <input type="email" name="email" id="edit_email" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Rôle</label>
                    <select name="role" id="edit_role" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="ETUDIANT">Étudiant</option>
                        <option value="ENSEIGNANT">Enseignant</option>
                        <option value="ADMIN">Administrateur</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditModal()" class="btn" style="background: #e5e7eb; color: var(--dark);">Annuler</button>
                    <button type="submit" name="update_user" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    function openEditModal(id, prenom, nom, email, role) {
        document.getElementById('edit_id_user').value = id;
        document.getElementById('edit_prenom').value = prenom;
        document.getElementById('edit_nom').value = nom;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_role').value = role;
        document.getElementById('editModal').style.display = 'block';
    }
    
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    // Fermer le modal en cliquant à l'extérieur
    window.onclick = function(event) {
        var modal = document.getElementById('editModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
</body>
</html>
