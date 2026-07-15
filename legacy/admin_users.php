<?php
session_start();

// Vérifier la session
if (!isset($_SESSION['id'])) {
    header('Location: ../login_alt.php');
    exit();
}

// Vérifier le rôle : seul admin peut accéder
if ($_SESSION['role'] !== 'admin') {
    if ($_SESSION['role'] === 'teacher') {
        header('Location: ../teacher/Home_prof.php');
    } else {
        header('Location: ../student/Home_student.php');
    }
    exit();
}

require_once __DIR__ . '/../includes/db.php';

// Récupérer informations utilisateur connecté
$user_name = isset($_SESSION['nom']) ? $_SESSION['nom'] : 'Admin';

// Calculer initiales
$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
}
$initials = substr($initials, 0, 2);

// Message de succès/erreur
$success_message = '';
$error_message = '';
if (session_status() === PHP_SESSION_ACTIVE) {
    if (!empty($_SESSION['user_created'])) {
        $success_message = $_SESSION['user_created'];
        unset($_SESSION['user_created']);
    }
    if (!empty($_SESSION['user_error'])) {
        $error_message = $_SESSION['user_error'];
        unset($_SESSION['user_error']);
    }
}

// Récupérer tous les utilisateurs si demandé
$all_users = [];
try {
    $stmt = $pdo->query('SELECT id, name, email, role, created_at FROM utilisateurs ORDER BY created_at DESC');
    $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des utilisateurs: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --secondary: #4f46e5;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --light: #f9fafb;
            --dark: #1f2937;
            --gray: #6b7280;
            --light-gray: #e5e7eb;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f3f4f6; color: var(--dark); display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 0;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }
        
        .logo { padding: 0 20px 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.15); text-align: center; margin-bottom: 10px; }
        .logo h1 { font-size: 1.8rem; font-weight: 800; margin-bottom: 4px; }
        .logo span { font-size: 0.95rem; opacity: 0.9; display: block; }
        
        .nav-links { list-style: none; padding: 20px 0; flex-grow: 1; }
        .nav-links li { padding: 12px 20px; transition: all 0.3s; cursor: pointer; border-left: 4px solid transparent; }
        .nav-links li:hover { background-color: rgba(255, 255, 255, 0.1); }
        .nav-links li.active { background-color: rgba(255, 255, 255, 0.2); border-left: 4px solid #10b981; }
        .nav-links a { color: white; text-decoration: none; display: flex; align-items: center; gap: 12px; }
        .nav-links i { width: 20px; text-align: center; }
        
        .user-info { padding: 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background-color: white; color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: bold; }
        
        /* Main content */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; margin-left: 280px; }
        
        .top-bar { background-color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        
        .content { flex: 1; padding: 30px; overflow-y: auto; }
        
        .card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 25px; }
        .card h2 { color: var(--dark); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #374151; }
        .form-group input, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid var(--light-gray); border-radius: 8px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1); }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--secondary); }
        .btn-secondary { background: var(--light-gray); color: var(--dark); }
        .btn-secondary:hover { background: #d1d5db; }
        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #059669; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-danger:hover { background: #dc2626; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid var(--success); }
        .alert-danger { background: #fee2e2; color: #7f1d1d; border-left: 4px solid var(--danger); }
        .alert-info { background: #dbeafe; color: #0c2340; border-left: 4px solid #3b82f6; }
        
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: var(--light); }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--light-gray); }
        th { font-weight: 600; color: var(--dark); }
        tr:hover { background: #f9fafb; }
        
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-student { background: #dbeafe; color: #0c2340; }
        .badge-teacher { background: #fce7f3; color: #831843; }
        .badge-admin { background: #fef2f2; color: #7f1d1d; }
        
        .action-btns { display: flex; gap: 8px; }
        .action-btn { padding: 6px 12px; font-size: 12px; border: none; border-radius: 5px; cursor: pointer; transition: all 0.3s; }
        .action-btn-danger { background: #fee2e2; color: var(--danger); }
        .action-btn-danger:hover { background: var(--danger); color: white; }
        
        .back-btn { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; padding: 10px 15px; background: var(--light-gray); color: var(--dark); text-decoration: none; border-radius: 8px; }
        .back-btn:hover { background: #d1d5db; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="logo">
            <h1>Langue<span>Master</span></h1>
            <span>Admin Panel</span>
        </div>
        
        <ul class="nav-links">
            <li>
                <a href="../admin/Home_admin.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </a>
            </li>
            <li class="active">
                <a href="../legacy/admin_users.php">
                    <i class="fas fa-users"></i>
                    <span>Gestion des utilisateurs</span>
                </a>
            </li>
            <li>
                <a href="admin_reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
            </li>
        </ul>
        
        <div class="user-info">
            <div class="avatar"><?php echo htmlspecialchars($initials); ?></div>
            <div>
                <div style="font-size: 13px; font-weight: 600;"><?php echo htmlspecialchars($user_name); ?></div>
                <div style="font-size: 12px; opacity: 0.8;">Administrateur</div>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <h2>Gestion des utilisateurs</h2>
            <form method="POST" action="../auth/logout.php" style="display:inline;">
                <button type="submit" class="btn btn-secondary" style="padding: 8px 15px;">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </button>
            </form>
        </div>
        
        <!-- Content -->
        <div class="content">
            <a href="../admin/Home_admin.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour au dashboard
            </a>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Formulaire d'ajout utilisateur -->
            <div class="card">
                <h2>
                    <i class="fas fa-user-plus"></i>
                    Ajouter un nouvel utilisateur
                </h2>
                
                <form method="POST" action="../api/add_user_handler_v2.php">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Nom complet *</label>
                            <input type="text" id="name" name="name" required placeholder="Ex: Jean Dupont">
                        </div>
                        <div class="form-group">
                            <label for="email">Adresse e-mail *</label>
                            <input type="email" id="email" name="email" required placeholder="Ex: jean@example.com">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Mot de passe *</label>
                            <input type="password" id="password" name="password" required placeholder="Minimum 6 caractères">
                        </div>
                        <div class="form-group">
                            <label for="role">Rôle *</label>
                            <select id="role" name="role" required>
                                <option value="">-- Sélectionnez un rôle --</option>
                                <option value="student">Étudiant</option>
                                <option value="teacher">Professeur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Ajouter l'utilisateur
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </button>
                    </div>
                </form>
            </div>

            <!-- Liste des utilisateurs -->
            <div class="card">
                <h2>
                    <i class="fas fa-list"></i>
                    Liste des utilisateurs (<?php echo count($all_users); ?>)
                </h2>
                
                <?php if (empty($all_users)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Aucun utilisateur trouvé.
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom</th>
                                    <th>Email</th>
                                    <th>Rôle</th>
                                    <th>Date création</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo htmlspecialchars($user['role']); ?>">
                                                <?php 
                                                    $role_labels = ['student' => 'Étudiant', 'teacher' => 'Professeur', 'admin' => 'Admin'];
                                                    echo htmlspecialchars($role_labels[$user['role']] ?? $user['role']);
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <form method="POST" action="../api/add_user_handler_v2.php" style="display:inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                                                    <button type="submit" class="action-btn action-btn-danger">
                                                        <i class="fas fa-trash"></i> Supprimer
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

</body>
</html>
