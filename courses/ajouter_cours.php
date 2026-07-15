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

$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : (isset($_SESSION['role']) ? $_SESSION['role'] : '');

// Seul l'admin et les enseignants peuvent ajouter des cours
if (!in_array($user_role, ['admin', 'teacher'])) {
    die('Accès refusé. Vous devez être administrateur ou enseignant.');
}

// Récupérer les catégories pour le formulaire
try {
    $stmt = $pdo->query("SELECT * FROM cours_categories ORDER BY ordre ASC, nom ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// Récupérer les enseignants pour le formulaire
try {
    $stmt = $pdo->query("SELECT e.id_enseignant, u.prenom, u.nom, e.specialite FROM enseignants e JOIN users u ON e.id_user = u.id_user ORDER BY u.nom ASC");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $teachers = [];
}

// Récupérer les cours existants
try {
    $stmt = $pdo->query("SELECT c.*, cat.nom as categorie_nom, cat.couleur as categorie_couleur,
                        CONCAT(u.prenom, ' ', u.nom) as enseignant_nom
                        FROM cours c
                        LEFT JOIN cours_categories cat ON c.id_categorie = cat.id_categorie
                        LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                        LEFT JOIN users u ON e.id_user = u.id_user
                        ORDER BY c.date_creation DESC
                        LIMIT 20");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $courses = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un cours - Marelle</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1A2B6D 0%, #2d4a9e 50%, #1A2B6D 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .header {
            background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%);
            padding: 30px;
            border-radius: 20px 20px 0 0;
            color: white;
            text-align: center;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            border-bottom: 2px solid #e8e8e8;
            padding-bottom: 10px;
        }
        .tab-btn {
            padding: 12px 25px;
            background: transparent;
            border: none;
            border-radius: 8px 8px 0 0;
            font-size: 16px;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            transition: all 0.3s;
        }
        .tab-btn.active {
            background: #1A2B6D;
            color: white;
        }
        .tab-btn:hover:not(.active) {
            background: #f0f0f0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1A2B6D;
            font-weight: 600;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #FF8C58;
            box-shadow: 0 0 0 4px rgba(255, 140, 88, 0.15);
        }
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .btn {
            padding: 14px 30px;
            background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 107, 126, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
        }
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .course-list {
            margin-top: 40px;
        }
        .course-list h2 {
            color: #1A2B6D;
            margin-bottom: 20px;
        }
        .course-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid #1A2B6D;
        }
        .course-card.categorie {
            border-left-color: #FF8C58;
        }
        .course-info h3 {
            color: #1A2B6D;
            margin-bottom: 5px;
        }
        .course-info p {
            color: #666;
            font-size: 14px;
        }
        .course-meta {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        .course-meta span {
            font-size: 12px;
            color: #888;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-actif {
            background: #d4edda;
            color: #155724;
        }
        .badge-inactif {
            background: #f8d7da;
            color: #721c24;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .quick-links {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .quick-links a {
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        .quick-links a:hover {
            background: rgba(255,255,255,0.3);
        }
        .hidden {
            display: none;
        }
        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="<?php echo in_array($user_role, ['admin']) ? 'Tableau_de_bord_administrateur.php' : 'Tableau_de_bord_enseignat.php'; ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
        
        <div class="header">
            <h1><i class="fas fa-book"></i> Ajouter un cours</h1>
            <p>Créez un nouveau cours pour vos étudiants</p>
            <div class="quick-links">
                <a href="ajouter_cours.php"><i class="fas fa-plus"></i> Nouveau cours</a>
                <a href="ajouter_cours_pdf.php"><i class="fas fa-file-pdf"></i> Cours PDF</a>
            </div>
        </div>
        
        <div class="content">
            <div class="tabs">
                <button class="tab-btn active" onclick="showTab('form')">
                    <i class="fas fa-plus-circle"></i> Nouveau cours
                </button>
                <button class="tab-btn" onclick="showTab('list')">
                    <i class="fas fa-list"></i> Cours existants
                </button>
            </div>
            
            <!-- Message d'alerte -->
            <div id="alert-message"></div>
            
            <!-- Formulaire d'ajout de cours -->
            <div id="course-form">
                <form id="addCourseForm">
                    <div class="form-group">
                        <label for="titre">Titre du cours *</label>
                        <input type="text" id="titre" name="titre" required placeholder="ex: Introduction à la Programmation">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Décrivez le contenu de ce cours..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="id_categorie">Catégorie</label>
                            <select id="id_categorie" name="id_categorie">
                                <option value="">-- Sélectionner une catégorie --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id_categorie']; ?>">
                                        <?php echo htmlspecialchars($cat['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_enseignant">Enseignant</label>
                            <select id="id_enseignant" name="id_enseignant">
                                <option value="">-- Sélectionner un enseignant --</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id_enseignant']; ?>">
                                        <?php echo htmlspecialchars($teacher['prenom'] . ' ' . $teacher['nom']); ?> 
                                        (<?php echo htmlspecialchars($teacher['specialite'] ?? 'N/A'); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                            <select id="niveau" name="niveau">
                                <option value="débutant">Débutant</option>
                                <option value="intermédiaire">Intermédiaire</option>
                                <option value="avancé">Avancé</option>
                                <option value="tous_niveaux">Tous niveaux</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="statut">Statut</label>
                            <select id="statut" name="statut">
                                <option value="ACTIF">Actif</option>
                                <option value="BROUILLON">Brouillon</option>
                                <option value="INACTIF">Inactif</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="image">URL de l'image (optionnel)</label>
                            <input type="url" id="image" name="image" placeholder="https://exemple.com/image.jpg">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn" id="submitBtn">
                        <i class="fas fa-plus-circle"></i> Créer le cours
                    </button>
                </form>
            </div>
            
            <!-- Liste des cours existants -->
            <div id="course-list" class="hidden">
                <h2><i class="fas fa-list"></i> Cours existants (<?php echo count($courses); ?>)</h2>
                
                <?php if (empty($courses)): ?>
                    <p style="color: #666; text-align: center; padding: 40px;">
                        <i class="fas fa-info-circle"></i> Aucun cours n'existe encore. Créez votre premier cours !
                    </p>
                <?php else: ?>
                    <?php foreach ($courses as $course): ?>
                        <div class="course-card" style="border-left-color: <?php echo $course['categorie_couleur'] ?? '#1A2B6D'; ?>;">
                            <div class="course-info">
                                <h3>
                                    <?php echo htmlspecialchars($course['titre']); ?>
                                    <span class="badge <?php echo $course['statut'] === 'ACTIF' ? 'badge-actif' : 'badge-inactif'; ?>">
                                        <?php echo $course['statut']; ?>
                                    </span>
                                </h3>
                                <p><?php echo htmlspecialchars($course['description'] ?? 'Aucune description'); ?></p>
                                <div class="course-meta">
                                    <?php if ($course['categorie_nom']): ?>
                                        <span><i class="fas fa-folder"></i> <?php echo htmlspecialchars($course['categorie_nom']); ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-signal"></i> <?php echo htmlspecialchars($course['niveau'] ?? 'Tous niveaux'); ?></span>
                                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($course['enseignant_nom'] ?? 'Admin'); ?></span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($course['date_creation'])); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Gestion des onglets
        function showTab(tab) {
            const formTab = document.querySelector('.tab-btn:first-child');
            const listTab = document.querySelector('.tab-btn:last-child');
            const formSection = document.getElementById('course-form');
            const listSection = document.getElementById('course-list');
            
            if (tab === 'form') {
                formTab.classList.add('active');
                listTab.classList.remove('active');
                formSection.classList.remove('hidden');
                listSection.classList.add('hidden');
            } else {
                formTab.classList.remove('active');
                listTab.classList.add('active');
                formSection.classList.add('hidden');
                listSection.classList.remove('hidden');
            }
        }
        
        // Soumission du formulaire
        document.getElementById('addCourseForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Création en cours...';
            submitBtn.disabled = true;
            
            // Récupérer les données du formulaire
            const formData = new FormData();
            formData.append('action', 'create');
            formData.append('titre', document.getElementById('titre').value);
            formData.append('description', document.getElementById('description').value);
            formData.append('id_categorie', document.getElementById('id_categorie').value);
            formData.append('id_enseignant', document.getElementById('id_enseignant').value);
            formData.append('niveau', document.getElementById('niveau').value);
            formData.append('statut', document.getElementById('statut').value);
            formData.append('image', document.getElementById('image').value);
            
            // Envoyer la requête
            fetch('../api/cours_handler_v2.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const alertDiv = document.getElementById('alert-message');
                
                if (data.success) {
                    alertDiv.innerHTML = '<div class="message success">' +
                        '<i class="fas fa-check-circle"></i> ' + data.message +
                        '</div>';
                    
                    // Réinitialiser le formulaire
                    document.getElementById('addCourseForm').reset();
                    
                    // Recharger la page après 2 secondes pour voir le nouveau cours
                    setTimeout(() => {
                        showTab('list');
                        location.reload();
                    }, 2000);
                } else {
                    alertDiv.innerHTML = '<div class="message error">' +
                        '<i class="fas fa-exclamation-circle"></i> ' + data.message +
                        '</div>';
                }
            })
            .catch(error => {
                const alertDiv = document.getElementById('alert-message');
                alertDiv.innerHTML = '<div class="message error">' +
                    '<i class="fas fa-exclamation-circle"></i> Erreur lors de la création du cours: ' + error.message +
                    '</div>';
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    </script>
</body>
</html>
