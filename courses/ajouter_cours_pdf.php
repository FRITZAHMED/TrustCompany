<?php
require_once __DIR__ . '/../includes/bootstrap.php';

Auth::init($pdo);

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Synchroniser le rôle
if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Enseignant';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : (isset($_SESSION['role']) ? $_SESSION['role'] : '');

// Seul l'admin et les enseignants peuvent ajouter des cours
if (!in_array($user_role, ['admin', 'teacher'])) {
    die('Accès refusé. Vous devez être administrateur ou enseignant.');
}

$role_map = ['teacher' => 'Enseignant', 'admin' => 'Administrateur'];
$user_role_display = isset($role_map[$user_role]) ? $role_map[$user_role] : ucfirst($user_role);

// Calculer les initiales
$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') $initials .= mb_strtoupper(mb_substr($p, 0, 1));
}
$initials = substr($initials, 0, 2);
$first_name = explode(' ', trim($user_name))[0];

$message = '';
$error = '';

// Traitement du formulaire d'ajout de cours PDF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_pdf_course') {
    $titre = isset($_POST['titre']) ? trim($_POST['titre']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    
    if (empty($titre)) {
        $error = 'Le titre est requis.';
    } elseif (empty($_FILES['pdf_file']['name'])) {
        $error = 'Veuillez sélectionner un fichier PDF.';
    } else {
        // Vérifier que c'est bien un PDF
        $allowed_types = ['application/pdf'];
        $file_type = $_FILES['pdf_file']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $error = 'Seuls les fichiers PDF sont autorisés.';
        } else {
            // Créer le répertoire si nécessaire
            $upload_dir = 'uploads/cours_pdf/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Générer un nom de fichier unique
            $file_name = basename($_FILES['pdf_file']['name']);
            $file_name = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file_name);
            $file_path = $upload_dir . $file_name;
            
            // Vérifier si le fichier existe déjà
            if (file_exists($file_path)) {
                $unique_id = uniqid();
                $file_name = pathinfo($file_name, PATHINFO_FILENAME) . '_' . $unique_id . '.pdf';
                $file_path = $upload_dir . $file_name;
            }
            
            // Téléverser le fichier
            if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $file_path)) {
                try {
                    // Insérer dans la base de données
                    $stmt = $pdo->prepare('INSERT INTO cours (titre, description, pdf_path, id_enseignant, date_creation, statut) VALUES (?, ?, ?, ?, NOW(), "ACTIF")');
                    
                    // Récupérer l'ID de l'enseignant si c'est un enseignant
                    $id_enseignant = null;
                    if ($user_role === 'teacher') {
                        $stmt_ens = $pdo->prepare('SELECT id_enseignant FROM enseignants WHERE id_user = ?');
                        $stmt_ens->execute([$_SESSION['user_id']]);
                        $enseignant = $stmt_ens->fetch(PDO::FETCH_ASSOC);
                        $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : null;
                    }
                    
                    $stmt->execute([$titre, $description, $file_path, $id_enseignant]);
                    $message = 'Cours PDF ajouté avec succès!';
                } catch (PDOException $e) {
                    $error = 'Erreur lors de l\'ajout du cours: ' . $e->getMessage();
                    // Supprimer le fichier uploadé en cas d'erreur
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
            } else {
                $error = 'Erreur lors du téléchargement du fichier.';
            }
        }
    }
}

// Récupérer les cours PDF existants
try {
    $stmt = $pdo->query("SELECT c.*, u.nom as nom_enseignant, u.prenom as prenom_enseignant 
                        FROM cours c 
                        LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant 
                        LEFT JOIN users u ON e.id_user = u.id_user
                        WHERE c.pdf_path IS NOT NULL AND c.pdf_path != ''
                        ORDER BY c.date_creation DESC");
    $pdf_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pdf_courses = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un cours PDF - Marelle</title>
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
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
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
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .logout-btn:hover { background: rgba(255,255,255,0.25); }
        
        /* Main Layout */
        .main-container {
            display: flex;
            min-height: 100vh;
            padding-top: 90px;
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
        .sidebar-menu a i { width: 20px; text-align: center; }
        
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
        .page-header h1 i {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 25px;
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
        .card-body {
            padding: 25px;
        }
        
        /* Form */
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 600;
            font-size: 14px;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(255, 140, 88, 0.1);
        }
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        /* File Input */
        .file-input-wrapper {
            position: relative;
        }
        .file-input-wrapper input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
            z-index: 2;
        }
        .file-input-display {
            padding: 40px;
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            text-align: center;
            color: var(--gray);
            transition: all 0.3s;
            background: #f9fafb;
        }
        .file-input-wrapper:hover .file-input-display {
            border-color: var(--secondary);
            background: rgba(255, 140, 88, 0.05);
        }
        .file-input-display i {
            font-size: 48px;
            margin-bottom: 15px;
            color: var(--secondary);
        }
        .file-input-display p {
            font-size: 16px;
            margin-bottom: 5px;
        }
        .file-input-display small {
            color: #9ca3af;
        }
        
        /* Buttons */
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
        .btn-secondary {
            background: var(--light);
            color: var(--gray);
        }
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }
        
        /* Messages */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 15px;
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
        
        /* Course List */
        .course-list {
            display: grid;
            gap: 20px;
        }
        .course-item {
            background: #f9fafb;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            border: 1px solid #e5e7eb;
        }
        .course-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .course-info {
            flex: 1;
        }
        .course-info h4 {
            color: var(--primary);
            font-size: 16px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .course-info h4 i {
            color: #dc2626;
        }
        .course-info p {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 5px;
        }
        .course-info small {
            color: #9ca3af;
            font-size: 13px;
        }
        .course-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-view {
            background: var(--primary);
            color: white;
        }
        .btn-view:hover {
            background: #2d4a9e;
        }
        
        .btn-download {
            background: var(--success);
            color: white;
        }
        .btn-download:hover {
            background: #16a34a;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header { padding: 15px 20px; }
            .sidebar { transform: translateX(-100%); }
            .content { margin-left: 0; padding: 20px; }
            .page-header { flex-direction: column; gap: 15px; text-align: center; }
            .course-item { flex-direction: column; gap: 15px; }
            .course-actions { width: 100%; justify-content: center; }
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
                    <div style="font-size: 12px; opacity: 0.8;"><?php echo htmlspecialchars($user_role_display); ?></div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </div>
    
    <div class="main-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <ul class="sidebar-menu">
                <li>
                    <a href="<?php echo $user_role === 'admin' ? 'Tableau_de_bord_administrateur_v2.php' : 'Tableau_de_bord_enseignant_v2.php'; ?>">
                        <i class="fas fa-home"></i> Tableau de bord
                    </a>
                </li>
                <li>
                    <a href="ajouter_cours.php">
                        <i class="fas fa-plus-circle"></i> Ajouter un cours
                    </a>
                </li>
                <li>
                    <a href="ajouter_cours_pdf.php" class="active">
                        <i class="fas fa-file-pdf"></i> Cours PDF
                    </a>
                </li>
                <li>
                    <a href="ajouter_quiz.php">
                        <i class="fas fa-clipboard-list"></i> Créer un quiz
                    </a>
                </li>
                <li>
                    <a href="mon-compte.php">
                        <i class="fas fa-user-cog"></i> Mon compte
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Content -->
        <main class="content">
            <div class="page-header">
                <h1><i class="fas fa-file-pdf"></i> Ajouter un cours PDF</h1>
                <a href="<?php echo $user_role === 'admin' ? 'Tableau_de_bord_administrateur_v2.php' : 'Tableau_de_bord_enseignant_v2.php'; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-cloud-upload-alt"></i> Téléverser un nouveau cours PDF</h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add_pdf_course">
                        
                        <div class="form-group">
                            <label for="titre">Titre du cours *</label>
                            <input type="text" id="titre" name="titre" required placeholder="ex: Grammaire Anglaise - Niveau Débutant">
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Décrivez le contenu de ce cours PDF..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Fichier PDF *</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="pdf_file" name="pdf_file" accept=".pdf" required>
                                <div class="file-input-display">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Cliquez ou glissez un fichier PDF ici</p>
                                    <small>Maximum: 50MB | Format: PDF uniquement</small>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus-circle"></i> Ajouter le cours PDF
                        </button>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($pdf_courses)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Cours PDF existants (<?php echo count($pdf_courses); ?>)</h3>
                    </div>
                    <div class="card-body">
                        <div class="course-list">
                            <?php foreach ($pdf_courses as $course): ?>
                                <div class="course-item">
                                    <div class="course-info">
                                        <h4><i class="fas fa-file-pdf"></i> <?php echo htmlspecialchars($course['titre']); ?></h4>
                                        <p><?php echo htmlspecialchars($course['description']); ?></p>
                                        <small>Ajouté le <?php echo date('d/m/Y', strtotime($course['date_creation'])); ?></small>
                                    </div>
                                    <div class="course-actions">
                                        <a href="voir_cours_pdf.php?file=<?php echo urlencode($course['pdf_path']); ?>&title=<?php echo urlencode($course['titre']); ?>" target="_blank" class="btn btn-sm btn-view">
                                            <i class="fas fa-eye"></i> Voir
                                        </a>
                                        <a href="<?php echo htmlspecialchars($course['pdf_path']); ?>" download class="btn btn-sm btn-download">
                                            <i class="fas fa-download"></i> Télécharger
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i class="fas fa-file-pdf"></i>
                            <p>Aucun cours PDF n'a été ajouté pour le moment.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Afficher le nom du fichier sélectionné
        document.getElementById('pdf_file').addEventListener('change', function(e) {
            const display = document.querySelector('.file-input-display');
            const p = display.querySelector('p');
            if (this.files.length > 0) {
                p.textContent = 'Fichier sélectionné: ' + this.files[0].name;
                p.style.color = 'var(--secondary)';
                p.style.fontWeight = 'bold';
            }
        });
    </script>
</body>
</html>
