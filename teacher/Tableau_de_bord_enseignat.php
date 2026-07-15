<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO (requis pour certaines fonctionnalités)
Auth::init($pdo);

// Synchroniser le rôle pour la compatibilité
if (isset($_SESSION['user_role']) && !isset($_SESSION['role'])) {
    $_SESSION['role'] = $_SESSION['user_role'];
}

// Vérifier l'authentification et le rôle
Auth::requireRole('teacher');

// Récupérer les informations utilisateur
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Enseignant';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : (isset($_SESSION['role']) ? $_SESSION['role'] : 'teacher');

// Préparer l'affichage du rôle en français
$role_map = [
    'teacher' => 'Enseignant',
    'student' => 'Étudiant',
    'admin' => 'Administrateur'
];
$user_role_display = isset($role_map[$user_role]) ? $role_map[$user_role] : ucfirst($user_role);

// Calculer les initiales pour l'avatar
$parts = preg_split('/\s+/', trim($user_name));
$initials = '';
foreach ($parts as $p) {
    if ($p !== '') {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
}
$initials = substr($initials, 0, 2);

// Récupérer l'ID enseignant
try {
    $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
    $stmt->execute([$user_id]);
    $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
    $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : 0;
    
    // Statistiques de l'enseignant
    // Nombre de cours créés
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cours WHERE id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre de quiz créés
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM quiz q 
                          JOIN cours c ON q.id_cours = c.id_cours 
                          WHERE c.id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $total_quiz = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre d'étudiants inscrits à ses cours
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT i.id_etudiant) as total 
                          FROM inscriptions i 
                          JOIN cours c ON i.id_cours = c.id_cours 
                          WHERE c.id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Mes cours
    $stmt = $pdo->prepare("SELECT c.*, COUNT(DISTINCT i.id_etudiant) as nb_etudiants
                          FROM cours c
                          LEFT JOIN inscriptions i ON c.id_cours = i.id_cours
                          WHERE c.id_enseignant = ?
                          GROUP BY c.id_cours
                          ORDER BY c.date_creation DESC");
    $stmt->execute([$id_enseignant]);
    $my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Quiz récents
    $stmt = $pdo->prepare("SELECT q.*, c.titre as course_title
                          FROM quiz q
                          JOIN cours c ON q.id_cours = c.id_cours
                          WHERE c.id_enseignant = ?
                          ORDER BY q.date_debut DESC
                          LIMIT 5");
    $stmt->execute([$id_enseignant]);
    $recent_quiz = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tous mes quiz
    $stmt = $pdo->prepare("SELECT q.*, c.titre as course_title,
                          (SELECT COUNT(*) FROM questions WHERE id_quiz = q.id_quiz) as nb_questions,
                          (SELECT COUNT(DISTINCT t.id_etudiant) FROM tentatives t WHERE t.id_quiz = q.id_quiz) as nb_participants
                          FROM quiz q
                          JOIN cours c ON q.id_cours = c.id_cours
                          WHERE c.id_enseignant = ?
                          ORDER BY q.date_debut DESC");
    $stmt->execute([$id_enseignant]);
    $all_quiz = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tous les étudiants inscrits à mes cours
    $stmt = $pdo->prepare("SELECT DISTINCT u.nom, u.prenom, u.email, c.titre as cours_titre, i.date_inscription
                          FROM inscriptions i
                          JOIN etudiants e ON i.id_etudiant = e.id_etudiant
                          JOIN users u ON e.id_user = u.id_user
                          JOIN cours c ON i.id_cours = c.id_cours
                          WHERE c.id_enseignant = ?
                          ORDER BY i.date_inscription DESC");
    $stmt->execute([$id_enseignant]);
    $all_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Résultats des quiz
    $stmt = $pdo->prepare("SELECT r.*, t.id_quiz, q.titre as quiz_titre, c.titre as cours_titre, 
                          CONCAT(u.prenom, ' ', u.nom) as student_name, r.note, r.mention, r.statut
                          FROM resultats r
                          JOIN tentatives t ON r.id_tentative = t.id_tentative
                          JOIN quiz q ON t.id_quiz = q.id_quiz
                          JOIN cours c ON q.id_cours = c.id_cours
                          JOIN etudiants e ON t.id_etudiant = e.id_etudiant
                          JOIN users u ON e.id_user = u.id_user
                          WHERE c.id_enseignant = ?
                          ORDER BY r.id_resultat DESC");
    $stmt->execute([$id_enseignant]);
    $all_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $id_enseignant = 0;
    $total_courses = 0;
    $total_quiz = 0;
    $total_students = 0;
    $my_courses = [];
    $recent_quiz = [];
    $all_quiz = [];
    $all_students = [];
    $all_results = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de Bord Enseignant - Marelle</title>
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
            --accent-yellow: #ffff00;
            --border-radius: 8px;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
* {
margin: 0;
padding: 0;
box-sizing: border-box;
font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
body {
background-color: #f5f7fb;
color: var(--dark);
display: flex;
min-height: 100vh;
}
/* Sidebar fixe */
.sidebar {
width: 250px;
background: linear-gradient(180deg, var(--primary), var(--secondary));
color: white;
padding: 20px 0;
display: flex;
flex-direction: column;
box-shadow: var(--shadow);
z-index: 100;
position: fixed;
height: 100vh;
overflow-y: auto;
}
.logo {
    padding: 0 20px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    text-align: center;
}
.logo-img { max-width:80px; margin-bottom:10px; }
.logo h1 {
    font-size: 1.5rem;
    margin-bottom: 5px;
}
.logo span {
    font-size: 0.9rem;
    opacity: 0.8;
}
.nav-links {
list-style: none;
padding: 20px 0;
flex-grow: 1;
}
.nav-links li {
padding: 12px 20px;
transition: var(--transition);
cursor: pointer;
border-left: 4px solid transparent;
}
.nav-links li:hover {
background-color: rgba(255, 255, 255, 0.1);
}
.nav-links li.active {
background-color: rgba(255, 255, 255, 0.2);
border-left: 4px solid var(--success);
}
.nav-links a {
color: white;
text-decoration: none;
display: flex;
align-items: center;
gap: 12px;
}
.nav-links i {
width: 20px;
text-align: center;
}
.user-info {
padding: 20px;
border-top: 1px solid rgba(255, 255, 255, 0.1);
display: flex;
align-items: center;
gap: 10px;
}
.avatar {
width: 40px;
height: 40px;
border-radius: 50%;
background-color: white;
color: var(--primary);
display: flex;
align-items: center;
justify-content: center;
font-weight: bold;
}
/* Main content avec décalage pour la sidebar fixe */
.main-content {
flex: 1;
display: flex;
flex-direction: column;
overflow: hidden;
margin-left: 250px;
}
.top-bar {
background-color: white;
padding: 15px 30px;
display: flex;
justify-content: space-between;
align-items: center;
box-shadow: var(--shadow);
z-index: 10;
}
.search-bar {
display: flex;
align-items: center;
background-color: var(--light-gray);
border-radius: var(--border-radius);
padding: 8px 15px;
width: 300px;
}
.search-bar input {
border: none;
background: transparent;
margin-left: 10px;
width: 100%;
outline: none;
}
.top-bar-actions {
display: flex;
gap: 20px;
align-items: center;
}
.notification {
position: relative;
cursor: pointer;
}
.notification-badge {
position: absolute;
top: -5px;
right: -5px;
background-color: var(--warning);
color: white;
border-radius: 50%;
width: 18px;
height: 18px;
font-size: 0.7rem;
display: flex;
align-items: center;
justify-content: center;
}
.btn {
padding: 10px 20px;
border: none;
border-radius: var(--border-radius);
cursor: pointer;
font-size: 0.9rem;
transition: var(--transition);
display: inline-flex;
align-items: center;
gap: 8px;
}
.btn-primary {
background-color: var(--primary);
color: white;
}
.btn-primary:hover {
background-color: var(--secondary);
}
.btn-outline {
background-color: transparent;
border: 1px solid var(--gray);
color: var(--gray);
}
.btn-outline:hover {
background-color: var(--light-gray);
}
.content {
flex: 1;
padding: 30px;
overflow-y: auto;
}
/* Dashboard Cards */
.dashboard-cards {
display: grid;
grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
gap: 20px;
margin-bottom: 30px;
}
.card {
background-color: white;
border-radius: var(--border-radius);
padding: 20px;
box-shadow: var(--shadow);
transition: var(--transition);
}
.card:hover {
transform: translateY(-5px);
box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
}
.card-header {
display: flex;
justify-content: space-between;
align-items: center;
margin-bottom: 15px;
}
.card-title {
font-size: 1.2rem;
font-weight: 600;
}
.card-icon {
width: 50px;
height: 50px;
border-radius: 50%;
display: flex;
align-items: center;
justify-content: center;
color: white;
font-size: 1.5rem;
}
.card-icon.courses {
background-color: var(--primary);
}
.card-icon.quiz {
background-color: var(--success);
}
.card-icon.students {
background-color: var(--warning);
}
.card-stats {
font-size: 2rem;
font-weight: 700;
margin: 10px 0;
color: var(--dark);
}
.card-footer {
margin-top: 15px;
color: var(--gray);
font-size: 0.9rem;
}
/* Tables */
.table-container {
background-color: white;
border-radius: var(--border-radius);
box-shadow: var(--shadow);
overflow: hidden;
margin-bottom: 30px;
}
.table-header {
padding: 20px;
border-bottom: 1px solid var(--light-gray);
display: flex;
justify-content: space-between;
align-items: center;
}
table {
width: 100%;
border-collapse: collapse;
}
thead {
background-color: var(--light-gray);
}
th, td {
padding: 15px;
text-align: left;
border-bottom: 1px solid var(--light-gray);
}
th {
font-weight: 600;
}
tr:hover {
background-color: #f8f9fa;
}
.status {
padding: 5px 10px;
border-radius: 20px;
font-size: 0.8rem;
font-weight: 600;
display: inline-block;
}
.status.active {
background-color: #dcfce7;
color: var(--success);
}
.status.pending {
background-color: #fef3c7;
color: #f59e0b;
}
.status.completed {
background-color: #dbeafe;
color: #3b82f6;
}
.action-btns {
display: flex;
gap: 8px;
}
.action-btn {
padding: 6px 12px;
border: 1px solid var(--light-gray);
background-color: white;
border-radius: 6px;
cursor: pointer;
transition: var(--transition);
}
.action-btn:hover {
background-color: var(--primary);
color: white;
}
.empty-state {
text-align: center;
padding: 60px 20px;
color: var(--gray);
}
.empty-state i {
font-size: 4rem;
margin-bottom: 20px;
opacity: 0.3;
}
.empty-state p {
font-size: 1.1rem;
margin-bottom: 20px;
}
@media (max-width: 768px) {
.sidebar {
transform: translateX(-100%);
}
.main-content {
margin-left: 0;
}
.dashboard-cards {
grid-template-columns: 1fr;
}
}
</style>
</head>
<body>
<!-- Sidebar fixe -->
<nav class="sidebar">
<div class="logo">
    <img src="../assets/images/gon.jpeg" alt="Educator Logo" class="logo-img">
    <h1>Educator</h1>
    <span>Tableau de bord enseignant</span>
</div>
<ul class="nav-links" style="display: flex; flex-direction: column; gap: 8px; padding: 20px 15px;">
<li class="active" data-tab="dashboard" style="background: linear-gradient(135deg, var(--secondary), var(--accent)); border-radius: 12px; padding: 12px 20px; transition: all 0.3s;">
<a href="#" style="color: white; display: flex; align-items: center; gap: 12px;"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a>
</li>
<li data-tab="courses" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="#" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-book"></i> <span>Mes cours</span></a>
</li>
<li data-tab="pdf-courses" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="ajouter_cours.php" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-plus-circle"></i> <span>Nouveau cours</span></a>
</li>
<li data-tab="pdf-courses" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="ajouter_quiz.php" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-clipboard-check"></i> <span>Nouveau quiz</span></a>
</li>
<li data-tab="pdf-courses" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="ajouter_cours_pdf.php" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-file-pdf"></i> <span>Ajouter cours PDF</span></a>
</li>
<li data-tab="quiz" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="#" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-clipboard-check"></i> <span>Mes évaluations</span></a>
</li>
<li data-tab="students" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="#" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-user-graduate"></i> <span>Mes étudiants</span></a>
</li>
<li data-tab="results" style="background: white; border-radius: 12px; padding: 12px 20px; transition: all 0.3s; border: 1px solid #e0e0e0;">
<a href="#" style="color: var(--primary); display: flex; align-items: center; gap: 12px;"><i class="fas fa-chart-bar"></i> <span>Résultats</span></a>
</li>
</ul>
<div class="user-info">
<div class="avatar"><?php echo htmlspecialchars($initials); ?></div>
<div class="info">
<div class="name"><?php echo htmlspecialchars($user_name); ?></div>
<div class="role"><?php echo htmlspecialchars($user_role_display); ?></div>
</div>
</div>
</nav>

<!-- Main Content avec décalage pour la sidebar fixe -->
<div class="main-content">
<!-- Top Bar -->
<header class="top-bar">
<div class="search-bar">
<i class="fas fa-search"></i>
<input type="text" id="global-search" placeholder="Rechercher un cours, un quiz...">
</div>
<div class="top-bar-actions">
<div class="notification">
<i class="fas fa-bell"></i>
<div class="notification-badge">3</div>
</div>
<form method="POST" action="logout.php" style="display:inline;">
<button class="btn btn-outline" id="logout-btn" type="submit">
<i class="fas fa-sign-out-alt"></i> Déconnexion
</button>
</form>
</div>
</header>

<!-- Dashboard Content -->
<div class="content">
<!-- Dashboard Tab -->
<div id="dashboard" class="tab-content active" style="padding: 20px;">
<div style="max-width: 1200px; margin: 0 auto;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-bottom: 15px; border-bottom: 2px solid #e0e0e0;">
<h2 style="color: var(--primary); margin: 0;"><i class="fas fa-tachometer-alt"></i> Gestion des cours et évaluations</h2>
</div>

<!-- Section Cours et Évaluations en deux colonnes -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">

<!-- Mes Cours (CRUD) -->
<div class="table-container" style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
<div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid var(--secondary);">
<h3 style="margin: 0; color: var(--primary);"><i class="fas fa-book"></i> Mes Cours</h3>
<button class="btn btn-primary" onclick="openModal('modalCours')" style="padding: 8px 16px; font-size: 13px;">
<i class="fas fa-plus"></i> Nouveau cours
</button>
</div>
<?php if (empty($my_courses)): ?>
<div class="empty-state" style="padding: 30px; text-align: center;">
<i class="fas fa-book" style="font-size: 40px; color: #ccc; margin-bottom: 15px;"></i>
<p>Aucun cours créé</p>
<button class="btn btn-primary" onclick="openModal('modalCours')">
<i class="fas fa-plus"></i> Créer un cours
</button>
</div>
<?php else: ?>
<table style="font-size: 13px;">
<thead>
<tr style="background: #f8f9fa;">
<th style="padding: 10px;">Titre</th>
<th style="padding: 10px;">Étudiants</th>
<th style="padding: 10px;">Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($my_courses as $course): ?>
<tr>
<td style="padding: 10px;"><strong><?php echo htmlspecialchars($course['titre']); ?></strong></td>
<td style="padding: 10px;"><span class="status active"><?php echo $course['nb_etudiants']; ?></span></td>
<td style="padding: 10px;">
<div class="action-btns">
<button class="action-btn" title="Voir" onclick="viewCourse(<?php echo $course['id_cours']; ?>)"><i class="fas fa-eye"></i></button>
<button class="action-btn" title="Modifier" onclick="editCourse(<?php echo $course['id_cours']; ?>)"><i class="fas fa-edit"></i></button>
<button class="action-btn" title="Supprimer" onclick="deleteCourse(<?php echo $course['id_cours']; ?>)" style="color: #e74c3c;"><i class="fas fa-trash"></i></button>
<button class="action-btn" title="Quiz" onclick="createQuizForCourse(<?php echo $course['id_cours']; ?>)"><i class="fas fa-plus"></i></button>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</div>

<!-- Mes Évaluations (CRUD) -->
<div class="table-container" style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
<div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid var(--accent);">
<h3 style="margin: 0; color: var(--primary);"><i class="fas fa-clipboard-check"></i> Mes Évaluations</h3>
<button class="btn btn-primary" onclick="openModal('modalQuiz')" style="padding: 8px 16px; font-size: 13px;">
<i class="fas fa-plus"></i> Nouveau quiz
</button>
</div>
<?php if (empty($recent_quiz)): ?>
<div class="empty-state" style="padding: 30px; text-align: center;">
<i class="fas fa-clipboard-question" style="font-size: 40px; color: #ccc; margin-bottom: 15px;"></i>
<p>Aucun quiz créé</p>
<button class="btn btn-primary" onclick="openModal('modalQuiz')">
<i class="fas fa-plus"></i> Créer un quiz
</button>
</div>
<?php else: ?>
<table style="font-size: 13px;">
<thead>
<tr style="background: #f8f9fa;">
<th style="padding: 10px;">Titre</th>
<th style="padding: 10px;">Cours</th>
<th style="padding: 10px;">Durée</th>
<th style="padding: 10px;">Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($recent_quiz as $quiz): ?>
<tr>
<td style="padding: 10px;"><strong><?php echo htmlspecialchars($quiz['titre']); ?></strong></td>
<td style="padding: 10px;"><?php echo htmlspecialchars(substr($quiz['course_title'], 0, 20)); ?>...</td>
<td style="padding: 10px;"><?php echo $quiz['duree_minutes']; ?> min</td>
<td style="padding: 10px;">
<div class="action-btns">
<button class="action-btn" title="Voir" onclick="viewQuiz(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-eye"></i></button>
<button class="action-btn" title="Modifier" onclick="editQuiz(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-edit"></i></button>
<button class="action-btn" title="Supprimer" onclick="deleteQuiz(<?php echo $quiz['id_quiz']; ?>)" style="color: #e74c3c;"><i class="fas fa-trash"></i></button>
<button class="action-btn" title="Résultats" onclick="viewQuizResults(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-chart-bar"></i></button>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</div>

</div>
</div>
</div>
</div>
</div>

<!-- Modal Créer un Cours -->
<div id="modalCours" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('modalCours')">&times;</span>
        <h2><i class="fas fa-book"></i> Créer un nouveau cours</h2>
        <form id="formCours" onsubmit="creerCours(event)">
            <div class="form-group">
                <label for="titre_cours">Titre du cours *</label>
                <input type="text" id="titre_cours" name="titre" required placeholder="Ex: Anglais - Niveau Avancé">
            </div>
            <div class="form-group">
                <label for="description_cours">Description *</label>
                <textarea id="description_cours" name="description" rows="4" required placeholder="Décrivez le contenu et les objectifs du cours..."></textarea>
            </div>
            <div class="form-group">
                <label for="statut_cours">Statut *</label>
                <select id="statut_cours" name="statut" required>
                    <option value="ACTIF">Actif</option>
                    <option value="BROUILLON">Brouillon</option>
                    <option value="ARCHIVE">Archivé</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalCours')">Annuler</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Créer le cours
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Créer un Quiz -->
<div id="modalQuiz" class="modal">
    <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
        <span class="close" onclick="closeModal('modalQuiz')">&times;</span>
        <h2><i class="fas fa-clipboard-question"></i> Créer une nouvelle évaluation (quiz)</h2>
        <form id="formQuiz" onsubmit="creerQuiz(event)">
            <div class="form-group">
                <label for="cours_quiz">Cours *</label>
                <select id="cours_quiz" name="id_cours" required>
                    <option value="">Sélectionnez un cours</option>
                    <?php foreach ($my_courses as $course): ?>
                    <option value="<?php echo $course['id_cours']; ?>"><?php echo htmlspecialchars($course['titre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="titre_quiz">Titre de l'évaluation *</label>
                <input type="text" id="titre_quiz" name="titre" required placeholder="Ex: Évaluation 1 - Grammaire de base">
            </div>
            <div class="form-group">
                <label for="description_quiz">Description</label>
                <textarea id="description_quiz" name="description" rows="3" placeholder="Description de l'évaluation..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="duree_quiz">Durée (minutes) *</label>
                    <input type="number" id="duree_quiz" name="duree_minutes" required min="5" max="180" value="30">
                </div>
                <div class="form-group">
                    <label for="date_debut_quiz">Date de début *</label>
                    <input type="datetime-local" id="date_debut_quiz" name="date_debut" required>
                </div>
                <div class="form-group">
                    <label for="date_fin_quiz">Date de fin *</label>
                    <input type="datetime-local" id="date_fin_quiz" name="date_fin" required>
                </div>
            </div>
            
            <!-- Questions Section -->
            <div style="margin-top: 20px; border-top: 2px solid #eee; padding-top: 20px;">
                <h3><i class="fas fa-question-circle"></i> Questions de l'évaluation (10 questions)</h3>
                <p style="color: #666; font-size: 0.9rem; margin-bottom: 15px;">
                    Ajoutez 10 questions avec 4 réponses chacune. Cochez la case à côté de la réponse correcte.
                </p>
                
                <div id="questions-container">
                    <!-- Questions will be generated here -->
                </div>
                
                <button type="button" class="btn btn-outline" onclick="addQuestion()" style="margin-top: 10px;">
                    <i class="fas fa-plus"></i> Ajouter une question
                </button>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalQuiz')">Annuler</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Créer l'évaluation
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Détails Résultat Étudiant -->
<div id="modalResultDetails" class="modal">
    <div class="modal-content" style="max-width: 700px; max-height: 90vh; overflow-y: auto;">
        <span class="close" onclick="closeModal('modalResultDetails')">&times;</span>
        <div id="result-details-content">
            <!-- Content will be populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Tab Content: Mes Cours -->
<div id="courses" class="tab-content" style="display: none; padding: 20px;">
    <div style="max-width: 1000px; margin: 0 auto;">
    <div style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid var(--secondary);">
        <h2 style="color: var(--primary); margin: 0;"><i class="fas fa-book"></i> Mes Cours</h2>
        <button class="btn btn-primary" onclick="openModal('modalCours')">
        <i class="fas fa-plus"></i> Nouveau cours
        </button>
    </div>
    <?php if (empty($my_courses)): ?>
    <div class="empty-state" style="padding: 40px; text-align: center;">
        <i class="fas fa-book" style="font-size: 50px; color: #ccc; margin-bottom: 15px;"></i>
        <p style="font-size: 16px; color: #666;">Aucun cours créé</p>
        <button class="btn btn-primary" onclick="openModal('modalCours')">
        <i class="fas fa-plus"></i> Créer votre premier cours
        </button>
    </div>
    <?php else: ?>
    <table style="width: 100%; border-collapse: collapse;">
    <thead>
    <tr style="background: #f8f9fa;">
    <th style="padding: 12px; text-align: left;">Titre</th>
    <th style="padding: 12px; text-align: left;">Description</th>
    <th style="padding: 12px; text-align: center;">Étudiants</th>
    <th style="padding: 12px; text-align: center;">Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($my_courses as $course): ?>
    <tr style="border-bottom: 1px solid #eee;">
    <td style="padding: 12px;"><strong><?php echo htmlspecialchars($course['titre']); ?></strong></td>
    <td style="padding: 12px;"><?php echo htmlspecialchars(substr($course['description'], 0, 60)); ?>...</td>
    <td style="padding: 12px; text-align: center;"><span class="status active"><?php echo $course['nb_etudiants']; ?></span></td>
    <td style="padding: 12px; text-align: center;">
    <div class="action-btns">
    <button class="action-btn" title="Voir" onclick="viewCourse(<?php echo $course['id_cours']; ?>)"><i class="fas fa-eye"></i></button>
    <button class="action-btn" title="Modifier" onclick="editCourse(<?php echo $course['id_cours']; ?>)"><i class="fas fa-edit"></i></button>
    <button class="action-btn" title="Supprimer" onclick="deleteCourse(<?php echo $course['id_cours']; ?>)" style="color: #e74c3c;"><i class="fas fa-trash"></i></button>
    <button class="action-btn" title="Quiz" onclick="createQuizForCourse(<?php echo $course['id_cours']; ?>)"><i class="fas fa-plus"></i></button>
    </div>
    </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    </table>
    <?php endif; ?>
    </div>
    </div>
</div>

<!-- Tab Content: Mes Quiz -->
<div id="quiz" class="tab-content" style="display: none; padding: 20px;">
    <div style="max-width: 1000px; margin: 0 auto;">
    <div style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid var(--accent);">
        <h2 style="color: var(--primary); margin: 0;"><i class="fas fa-clipboard-check"></i> Mes Évaluations</h2>
        <button class="btn btn-primary" onclick="openModal('modalQuiz')">
        <i class="fas fa-plus"></i> Nouveau quiz
        </button>
    </div>
    <?php if (empty($all_quiz)): ?>
    <div class="empty-state">
        <i class="fas fa-clipboard-question"></i>
        <p>Vous n'avez pas encore créé de quiz</p>
        <button class="btn btn-primary" onclick="openModal('modalQuiz')">
            <i class="fas fa-plus"></i> Créer votre premier quiz
        </button>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Titre du quiz</th>
                <th>Cours</th>
                <th>Questions</th>
                <th>Participants</th>
                <th>Durée</th>
                <th>Date fin</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_quiz as $quiz): ?>
            <tr>
                <td><?php echo htmlspecialchars($quiz['titre']); ?></td>
                <td><?php echo htmlspecialchars($quiz['course_title']); ?></td>
                <td><?php echo $quiz['nb_questions']; ?></td>
                <td><?php echo $quiz['nb_participants']; ?></td>
                <td><?php echo $quiz['duree_minutes']; ?> min</td>
                <td><?php echo date('d/m/Y', strtotime($quiz['date_fin'])); ?></td>
                <td>
                    <div class="action-btns">
                        <button class="action-btn" title="Voir" onclick="viewQuiz(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-eye"></i></button>
                        <button class="action-btn" title="Modifier" onclick="editQuiz(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-edit"></i></button>
                        <button class="action-btn" title="Questions" onclick="manageQuestions(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-list"></i></button>
                        <button class="action-btn" title="Résultats" onclick="viewQuizResults(<?php echo $quiz['id_quiz']; ?>)"><i class="fas fa-chart-bar"></i></button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Tab Content: Mes Étudiants -->
<div id="students" class="tab-content" style="display: none; padding: 20px;">
    <div style="max-width: 1000px; margin: 0 auto;">
    <div style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h2 style="color: var(--primary); margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid #4CAF50; text-align: center;"><i class="fas fa-user-graduate"></i> Mes Étudiants</h2>
    <?php if (empty($all_students)): ?>
    <div class="empty-state">
        <i class="fas fa-users"></i>
        <p>Aucun étudiant inscrit à vos cours</p>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Email</th>
                <th>Cours</th>
                <th>Date d'inscription</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_students as $student): ?>
            <tr>
                <td><?php echo htmlspecialchars($student['prenom'] . ' ' . $student['nom']); ?></td>
                <td><?php echo htmlspecialchars($student['email']); ?></td>
                <td><?php echo htmlspecialchars($student['cours_titre']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($student['date_inscription'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Tab Content: Résultats -->
<div id="results" class="tab-content" style="display: none; padding: 20px;">
    <div style="max-width: 1000px; margin: 0 auto;">
    <div style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h2 style="color: var(--primary); margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid #9C27B0; text-align: center;"><i class="fas fa-chart-bar"></i> Résultats des Quiz</h2>
    
    <!-- Filtre par quiz -->
    <div style="margin-bottom: 20px; display: flex; gap: 15px; align-items: center;">
        <label for="quiz-filter"><strong>Filtrer par quiz:</strong></label>
        <select id="quiz-filter" onchange="filterResults()" style="padding: 8px 12px; border-radius: 6px; border: 1px solid #ddd;">
            <option value="">Tous les quiz</option>
            <?php foreach ($all_quiz as $quiz): ?>
            <option value="<?php echo $quiz['id_quiz']; ?>"><?php echo htmlspecialchars($quiz['titre']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <?php if (empty($all_results)): ?>
    <div class="empty-state">
        <i class="fas fa-chart-bar"></i>
        <p>Aucun résultat disponible</p>
    </div>
    <?php else: ?>
    <div class="table-container">
        <table id="results-table">
            <thead>
                <tr>
                    <th>Quiz</th>
                    <th>Cours</th>
                    <th>Étudiant</th>
                    <th>Note</th>
                    <th>Mention</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_results as $result): ?>
                <tr data-quiz-id="<?php echo $result['id_quiz'] ?? ''; ?>">
                    <td><?php echo htmlspecialchars($result['quiz_titre']); ?></td>
                    <td><?php echo htmlspecialchars($result['cours_titre']); ?></td>
                    <td><?php echo htmlspecialchars($result['student_name']); ?></td>
                    <td><strong><?php echo $result['note']; ?>/20</strong></td>
                    <td><?php echo htmlspecialchars($result['mention']); ?></td>
                    <td>
                        <?php if ($result['statut'] === 'REUSSI'): ?>
                        <span class="status active">✓ Réussi</span>
                        <?php else: ?>
                        <span class="status pending">✗ Échec</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="action-btn" title="Voir les détails" onclick="viewStudentResult(<?php echo $result['id_tentative']; ?>)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
/* Tab content - hide all by default */
.tab-content {
    display: none;
}
.tab-content.active {
    display: block;
}

/* Styles pour les modales */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
    animation: fadeIn 0.3s;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 30px;
    border-radius: 12px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    animation: slideDown 0.3s;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-content h2 {
    margin-bottom: 25px;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.close {
    color: var(--gray);
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    transition: color 0.3s;
}

.close:hover {
    color: var(--primary);
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--dark);
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--light-gray);
    border-radius: var(--border-radius);
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary);
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 25px;
}

.alert {
    padding: 15px;
    border-radius: var(--border-radius);
    margin: 0 auto 20px; /* center horizontally and keep bottom spacing */
    display: none;
    text-align: center; /* center text inside alert */
    max-width: 90%; /* prevent it from stretching full width */
}

.alert.success {
    background-color: #dcfce7;
    color: var(--success);
    border-left: 4px solid var(--success);
}

.alert.error {
    background-color: #fee2e2;
    color: #ef4444;
    border-left: 4px solid #ef4444;
}

.alert.show {
    display: block;
    animation: slideDown 0.3s;
}
</style>

<script>
// Fonctions pour gérer les modales
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
    
    // Définir les dates par défaut pour le quiz
    if (modalId === 'modalQuiz') {
        const now = new Date();
        const dateDebut = new Date(now.getTime() + 24 * 60 * 60 * 1000); // Demain
        const dateFin = new Date(now.getTime() + 7 * 24 * 60 * 60 * 1000); // Dans 7 jours
        
        document.getElementById('date_debut_quiz').value = dateDebut.toISOString().slice(0, 16);
        document.getElementById('date_fin_quiz').value = dateFin.toISOString().slice(0, 16);
        
        // Initialiser les questions
        initQuestions();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Initialiser les 10 questions
function initQuestions() {
    const container = document.getElementById('questions-container');
    container.innerHTML = '';
    
    for (let i = 1; i <= 10; i++) {
        addQuestion(i);
    }
}

// Ajouter une question
function addQuestion(num) {
    const container = document.getElementById('questions-container');
    const questionNum = num || (container.children.length + 1);
    
    const questionDiv = document.createElement('div');
    questionDiv.className = 'question-block';
    questionDiv.style.cssText = 'background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #004aad;';
    questionDiv.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <strong>Question ${questionNum}</strong>
            <button type="button" onclick="this.closest('.question-block').remove(); renumberQuestions()" style="background: #dc3545; color: white; border: none; border-radius: 4px; padding: 5px 10px; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="form-group">
            <label>Texte de la question *</label>
            <input type="text" name="question_${questionNum}_texte" required placeholder="Entrez la question ${questionNum}">
        </div>
        <div style="margin-top: 10px;">
            <label style="font-weight: 600; display: block; margin-bottom: 8px;">Réponses (cochez la case对应的 à la bonne réponse) :</label>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="radio" name="question_${questionNum}_correct" value="0" checked>
                    <input type="text" name="question_${questionNum}_reponse_0" required placeholder="Réponse A" style="flex: 1;">
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="radio" name="question_${questionNum}_correct" value="1">
                    <input type="text" name="question_${questionNum}_reponse_1" required placeholder="Réponse B" style="flex: 1;">
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="radio" name="question_${questionNum}_correct" value="2">
                    <input type="text" name="question_${questionNum}_reponse_2" required placeholder="Réponse C" style="flex: 1;">
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="radio" name="question_${questionNum}_correct" value="3">
                    <input type="text" name="question_${questionNum}_reponse_3" required placeholder="Réponse D" style="flex: 1;">
                </div>
            </div>
        </div>
    `;
    container.appendChild(questionDiv);
}

// Renuméroter les questions après suppression
function renumberQuestions() {
    const container = document.getElementById('questions-container');
    const questions = container.querySelectorAll('.question-block');
    questions.forEach((q, index) => {
        const num = index + 1;
        q.querySelector('strong').textContent = 'Question ' + num;
        q.querySelectorAll('input[type="text"]')[0].name = 'question_' + num + '_texte';
        q.querySelectorAll('input[type="text"]')[0].placeholder = 'Entrez la question ' + num;
        q.querySelectorAll('input[type="radio"]')[0].name = 'question_' + num + '_correct';
        q.querySelectorAll('input[type="radio"]')[1].name = 'question_' + num + '_correct';
        q.querySelectorAll('input[type="radio"]')[2].name = 'question_' + num + '_correct';
        q.querySelectorAll('input[type="radio"]')[3].name = 'question_' + num + '_correct';
        q.querySelectorAll('input[type="text"]')[1].name = 'question_' + num + '_reponse_0';
        q.querySelectorAll('input[type="text"]')[2].name = 'question_' + num + '_reponse_1';
        q.querySelectorAll('input[type="text"]')[3].name = 'question_' + num + '_reponse_2';
        q.querySelectorAll('input[type="text"]')[4].name = 'question_' + num + '_reponse_3';
    });
}

// Fermer la modale en cliquant en dehors
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Créer ou modifier un cours
async function creerCours(event) {
    event.preventDefault();
    
    const form = event.target;
    const editId = form.dataset.editId;
    const formData = new FormData(form);
    
    // Déterminer l'action (création ou mise à jour)
    if (editId) {
        formData.append('action', 'update');
        formData.append('id_cours', editId);
    } else {
        formData.append('action', 'create');
    }
    
    try {
        const response = await fetch('../api/cours_handler.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error('Erreur HTTP: ' + response.status);
        }
        
        const result = await response.json();
        
        if (result.success) {
            alert(editId ? '✅ Cours modifié avec succès !' : '✅ Cours créé avec succès !');
            closeModal('modalCours');
            // Réinitialiser le formulaire
            form.reset();
            delete form.dataset.editId;
            document.querySelector('#modalCours h2').innerHTML = '<i class="fas fa-book"></i> Créer un nouveau cours';
            document.querySelector('#modalCours button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> Créer le cours';
            location.reload();
        } else {
            alert('❌ Erreur : ' + result.message);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('❌ Erreur de connexion : ' + error.message);
    }
}

// Créer ou modifier un quiz avec questions
async function creerQuiz(event) {
    event.preventDefault();
    
    const form = event.target;
    const editId = form.dataset.editId;
    
    // Collecter les données du formulaire
    const formData = new FormData(form);
    
    // Déterminer l'action (création ou mise à jour)
    if (editId) {
        formData.append('action', 'update');
        formData.append('id_quiz', editId);
    } else {
        formData.append('action', 'create');
    }
    
    // Si en mode modification, on peut saut les questions
    if (editId) {
        try {
            const response = await fetch('../api/quiz_handler.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('✅ Quiz modifié avec succès !');
                closeModal('modalQuiz');
                form.reset();
                delete form.dataset.editId;
                document.querySelector('#modalQuiz h2').innerHTML = '<i class="fas fa-clipboard-question"></i> Créer une nouvelle évaluation (quiz)';
                document.querySelector('#modalQuiz button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> Créer le quiz';
                location.reload();
            } else {
                alert('❌ Erreur : ' + result.message);
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('❌ Erreur : ' + error.message);
        }
        return;
    }
    
    // Mode création - collecter les questions
    const questions = [];
    const container = document.getElementById('questions-container');
    const questionBlocks = container.querySelectorAll('.question-block');
    
    questionBlocks.forEach((block, index) => {
        const num = index + 1;
        const texte = block.querySelector(`input[name="question_${num}_texte"]`).value;
        const correctIndex = block.querySelector(`input[name="question_${num}_correct"]:checked`).value;
        const reponses = [];
        
        for (let i = 0; i < 4; i++) {
            reponses.push({
                texte: block.querySelector(`input[name="question_${num}_reponse_${i}"]`).value,
                est_correct: (i == correctIndex)
            });
        }
        
        questions.push({ texte, reponses });
    });
    
    // Vérifier qu'il y a au moins 1 question
    if (questions.length === 0) {
        alert('❌ Veuillez ajouter au moins une question au quiz.');
        return;
    }
    
    try {
        // Étape 1: Créer le quiz
        const response = await fetch('../api/quiz_handler.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (!result.success) {
            alert('❌ Erreur : ' + result.message);
            return;
        }
        
        const id_quiz = result.id_quiz;
        
        // Étape 2: Ajouter les questions et réponses
        for (const question of questions) {
            // Ajouter la question
            const questionData = new FormData();
            questionData.append('action', 'add_question');
            questionData.append('id_quiz', id_quiz);
            questionData.append('texte_question', question.texte);
            questionData.append('type', 'QCM');
            questionData.append('points', 1);
            
            const questionResponse = await fetch('../api/quiz_handler.php', {
                method: 'POST',
                body: questionData
            });
            
            const questionResult = await questionResponse.json();
            
            if (!questionResult.success) {
                console.error('Erreur question:', questionResult.message);
                continue;
            }
            
            const id_question = questionResult.id_question;
            
            // Ajouter les réponses
            for (const reponse of question.reponses) {
                const answerData = new FormData();
                answerData.append('action', 'add_answer');
                answerData.append('id_question', id_question);
                answerData.append('texte_reponse', reponse.texte);
                answerData.append('est_correct', reponse.est_correct ? 1 : 0);
                
                await fetch('../api/quiz_handler.php', {
                    method: 'POST',
                    body: answerData
                });
            }
        }
        
        alert('✅ Quiz créé avec succès avec ' + questions.length + ' questions !');
        closeModal('modalQuiz');
        location.reload();
        
    } catch (error) {
        alert('❌ Erreur de connexion : ' + error.message);
    }
}

// Recherche en temps réel
document.addEventListener('DOMContentLoaded', function(){
    const input = document.getElementById('global-search');
    if (!input) return;

    const cardsSelector = '.card';
    const tableRowsSelector = '.table-container tbody tr';

    function normalize(s){ return (s||'').toString().toLowerCase(); }

    function filterAll(){
        const q = normalize(input.value.trim());

        // Filter cards
        document.querySelectorAll(cardsSelector).forEach(el => {
            const text = normalize(el.textContent);
            el.style.display = (q === '' || text.indexOf(q) !== -1) ? '' : 'none';
        });

        // Filter table rows if present
        document.querySelectorAll(tableRowsSelector).forEach(row => {
            const text = normalize(row.textContent);
            row.style.display = (q === '' || text.indexOf(q) !== -1) ? '' : 'none';
        });
    }

    // Debounce for better UX
    let timer = null;
    input.addEventListener('input', function(){
        clearTimeout(timer);
        timer = setTimeout(filterAll, 120);
    });
    input.addEventListener('search', filterAll);
});

// Tab switching
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('.nav-links li');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all nav links
            navLinks.forEach(l => l.classList.remove('active'));
            
            // Add active class to clicked link
            this.classList.add('active');
            
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.style.display = 'none';
            });
            
            // Show the corresponding tab content
            const tabId = this.getAttribute('data-tab');
            const tabContent = document.getElementById(tabId);
            if (tabContent) {
                tabContent.style.display = 'block';
            }
        });
    });
});

// Voir les détails d'un cours
function viewCourse(id_cours) {
    window.location.href = 'cours_details.php?id=' + id_cours;
}

// Modifier un cours
function editCourse(id_cours) {
    // Ouvrir le modal de création de cours avec les données existantes
    fetch('../api/cours_handler.php?action=get&id_cours=' + id_cours)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('titre_cours').value = data.cours.titre;
                document.getElementById('description_cours').value = data.cours.description;
                document.getElementById('statut_cours').value = data.cours.statut;
                document.getElementById('formCours').dataset.editId = id_cours;
                document.querySelector('#modalCours h2').innerHTML = '<i class="fas fa-edit"></i> Modifier le cours';
                document.querySelector('#modalCours button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                openModal('modalCours');
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Créer un quiz pour un cours spécifique
function createQuizForCourse(id_cours) {
    document.getElementById('cours_quiz').value = id_cours;
    openModal('modalQuiz');
}

// Supprimer un cours
function deleteCourse(id_cours) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce cours ? Cette action est irréversible.')) {
        fetch('../api/cours_handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=delete&id_cours=' + id_cours
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Cours supprimé avec succès');
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => console.error('Erreur:', error));
    }
}

// Supprimer un quiz
function deleteQuiz(id_quiz) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce quiz ? Cette action est irréversible.')) {
        fetch('../api/quiz_handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=delete&id_quiz=' + id_quiz
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Quiz supprimé avec succès');
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => console.error('Erreur:', error));
    }
}

// Voir les détails d'un quiz
function viewQuiz(id_quiz) {
    window.location.href = 'quiz_details.php?id=' + id_quiz;
}

// Modifier un quiz
function editQuiz(id_quiz) {
    // Ouvrir le modal de création de quiz avec les données existantes
    fetch('../api/quiz_handler.php?action=get&id_quiz=' + id_quiz)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('cours_quiz').value = data.quiz.id_cours;
                document.getElementById('titre_quiz').value = data.quiz.titre;
                document.getElementById('description_quiz').value = data.quiz.description;
                document.getElementById('duree_quiz').value = data.quiz.duree_minutes;
                document.getElementById('date_debut_quiz').value = data.quiz.date_debut.slice(0, 16);
                document.getElementById('date_fin_quiz').value = data.quiz.date_fin.slice(0, 16);
                document.getElementById('formQuiz').dataset.editId = id_quiz;
                document.querySelector('#modalQuiz h2').innerHTML = '<i class="fas fa-edit"></i> Modifier le quiz';
                document.querySelector('#modalQuiz button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                openModal('modalQuiz');
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Gérer les questions d'un quiz
function manageQuestions(id_quiz) {
    window.location.href = 'manage_questions.php?quiz=' + id_quiz;
}

// Filtrer les résultats par quiz
function filterResults() {
    const filterValue = document.getElementById('quiz-filter').value;
    const rows = document.querySelectorAll('#results-table tbody tr');
    
    rows.forEach(row => {
        if (filterValue === '') {
            row.style.display = '';
        } else {
            const quizId = row.getAttribute('data-quiz-id');
            row.style.display = quizId === filterValue ? '' : 'none';
        }
    });
}

// Voir les détails d'un résultat d'étudiant
async function viewStudentResult(id_tentative) {
    try {
        const formData = new FormData();
        formData.append('action', 'get_attempt_details');
        formData.append('id_tentative', id_tentative);
        
        const response = await fetch('../api/quiz_handler.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showResultDetailsModal(result.data);
        } else {
            alert('Erreur: ' + result.message);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur de connexion');
    }
}

// Afficher la modale des détails du résultat
function showResultDetailsModal(data) {
    const modal = document.getElementById('modalResultDetails');
    const content = document.getElementById('result-details-content');
    
    let html = `
        <div style="background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%); color: white; padding: 20px; border-radius: 10px 10px 0 0; margin: -30px -30px 20px -30px;">
            <h3 style="margin: 0;"><i class="fas fa-clipboard-check"></i> ${data.quiz_titre}</h3>
            <p style="margin: 5px 0 0 0; opacity: 0.9;">${data.course_title}</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px;">
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center;">
                <div style="font-size: 2rem; font-weight: bold; color: ${data.note >= 10 ? '#22c55e' : '#ef4444'};">${data.note}/20</div>
                <div style="color: #666; font-size: 0.9rem;">Note Obtenue</div>
            </div>
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center;">
                <div style="font-size: 2rem; font-weight: bold; color: #004aad;">${data.mention}</div>
                <div style="color: #666; font-size: 0.9rem;">Mention</div>
            </div>
        </div>
        
        <div style="margin-bottom: 15px;">
            <strong>Étudiant:</strong> ${data.student_name}
        </div>
        <div style="margin-bottom: 15px;">
            <strong>Date de passage:</strong> ${data.date_tentative}
        </div>
        <div style="margin-bottom: 20px;">
            <strong>Statut:</strong> 
            <span class="status ${data.statut === 'REUSSI' ? 'active' : 'pending'}">
                ${data.statut === 'REUSSI' ? '✓ Réussi' : '✗ Échec'}
            </span>
        </div>
        
        <h4 style="margin-bottom: 10px;">Réponses aux questions:</h4>
    `;
    
    if (data.questions && data.questions.length > 0) {
        data.questions.forEach((q, index) => {
            const isCorrect = q.is_correct;
            html += `
                <div style="background: ${isCorrect ? '#dcfce7' : '#fee2e2'}; padding: 12px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid ${isCorrect ? '#22c55e' : '#ef4444'};">
                    <div style="font-weight: 600; margin-bottom: 5px;">
                        <span style="color: ${isCorrect ? '#22c55e' : '#ef4444'};">
                            <i class="fas ${isCorrect ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                        </span>
                        Question ${index + 1}: ${q.texte}
                    </div>
                    <div style="font-size: 0.9rem; color: #666;">
                        Réponse: ${q.reponse_etudiant || 'Non répondue'}
                        ${q.is_correct ? '' : '<br>Correcte: ' + q.reponse_correcte}
                    </div>
                </div>
            `;
        });
    } else {
        html += '<p style="color: #666;">Aucune question disponible</p>';
    }
    
    content.innerHTML = html;
    modal.style.display = 'block';
}

// Fonction pour voir les résultats d'un quiz spécifique
function viewQuizResults(id_quiz) {
    document.getElementById('quiz-filter').value = id_quiz;
    filterResults();
    
    // Basculer vers l'onglet résultats
    document.querySelectorAll('.nav-links li').forEach(l => l.classList.remove('active'));
    document.querySelector('[data-tab="results"]').classList.add('active');
    document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
    document.getElementById('results').style.display = 'block';
}
</script>

</body>
</html>
