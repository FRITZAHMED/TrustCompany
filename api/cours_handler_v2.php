<?php
/**
 * Gestionnaire des opérations sur les cours - Version améliorée
 * Améliorations: Catégories, Leçons, Progrès, Certificats
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$user_role = $_SESSION['user_role'] ?? $_SESSION['role'] ?? 'student';
$user_id = $_SESSION['user_id'];

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        // ============================================
        // LISTE DES COURS
        // ============================================
        
        case 'list':
            $search = $_GET['search'] ?? '';
            $category = $_GET['category'] ?? '';
            $status = $_GET['status'] ?? 'ACTIF';
            $page = intval($_GET['page'] ?? 1);
            $per_page = intval($_GET['per_page'] ?? 12);
            
            $where = "WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $where .= " AND (c.titre LIKE ? OR c.description LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if (!empty($category)) {
                $where .= " AND c.id_categorie = ?";
                $params[] = $category;
            }
            
            if (!empty($status)) {
                $where .= " AND c.statut = ?";
                $params[] = $status;
            }
            
            // Compter le total
            $count_sql = "SELECT COUNT(*) as total FROM cours c $where";
            $stmt = $pdo->prepare($count_sql);
            $stmt->execute($params);
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Requête principale avec pagination
            $offset = ($page - 1) * $per_page;
            $sql = "SELECT c.*, 
                          cat.nom as categorie_nom, cat.couleur as categorie_couleur,
                          CONCAT(u.prenom, ' ', u.nom) as enseignant_nom,
                          (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits,
                          (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz,
                          (SELECT COUNT(*) FROM lecons WHERE id_cours = c.id_cours) as nb_lecons
                   FROM cours c
                   LEFT JOIN cours_categories cat ON c.id_categorie = cat.id_categorie
                   LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                   LEFT JOIN users u ON e.id_user = u.id_user
                   $where
                   ORDER BY c.date_creation DESC
                   LIMIT $offset, $per_page";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true, 
                'data' => $courses,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $per_page,
                    'total' => $total,
                    'pages' => ceil($total / $per_page)
                ]
            ]);
            break;
            
        // ============================================
        // CATÉGORIES
        // ============================================
        
        case 'list_categories':
            $stmt = $pdo->query("SELECT * FROM cours_categories ORDER BY ordre ASC, nom ASC");
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $categories]);
            break;
            
        case 'create_category':
            if ($user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $nom = $_POST['nom'] ?? '';
            $description = $_POST['description'] ?? '';
            $couleur = $_POST['couleur'] ?? '#6c63ff';
            $icone = $_POST['icone'] ?? 'fa-book';
            
            if (empty($nom)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le nom est requis']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO cours_categories (nom, description, couleur, icone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nom, $description, $couleur, $icone]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Catégorie créée avec succès',
                'id_categorie' => $pdo->lastInsertId()
            ]);
            break;
            
        // ============================================
        // CRÉATION D'UN COURS
        // ============================================
        
        case 'create':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $id_categorie = $_POST['id_categorie'] ?? null;
            $statut = $_POST['statut'] ?? 'ACTIF';
            $niveau = $_POST['niveau'] ?? 'débutant';
            $image = $_POST['image'] ?? null;
            $id_enseignant_post = $_POST['id_enseignant'] ?? null;
            
            if (empty($titre)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le titre est requis']);
                exit;
            }
            
            // Récupérer l'ID enseignant
            $id_enseignant = null;
            if ($user_role === 'teacher') {
                // Les enseignants ne peuvent créer que leurs propres cours
                $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
                $stmt->execute([$user_id]);
                $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
                $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : null;
            } elseif ($user_role === 'admin' && !empty($id_enseignant_post)) {
                // Les admins peuvent assigner un enseignant depuis le formulaire
                $id_enseignant = intval($id_enseignant_post);
            }
            
            $stmt = $pdo->prepare("INSERT INTO cours (titre, description, id_enseignant, id_categorie, statut, niveau, image) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titre, $description, $id_enseignant, $id_categorie, $statut, $niveau, $image]);
            
            $id_cours = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Cours créé avec succès',
                'id_cours' => $id_cours
            ]);
            break;
            
        // ============================================
        // MODIFICATION D'UN COURS
        // ============================================
        
        case 'update':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $id_categorie = $_POST['id_categorie'] ?? null;
            $statut = $_POST['statut'] ?? 'ACTIF';
            $niveau = $_POST['niveau'] ?? 'débutant';
            $image = $_POST['image'] ?? null;
            
            if (empty($titre) || empty($id_cours)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le titre est requis']);
                exit;
            }
            
            // Vérifier les permissions
            if ($user_role === 'teacher') {
                $stmt = $pdo->prepare("SELECT c.id_cours FROM cours c
                                      JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                                      WHERE c.id_cours = ? AND e.id_user = ?");
                $stmt->execute([$id_cours, $user_id]);
                if (!$stmt->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Vous ne pouvez modifier que vos propres cours']);
                    exit;
                }
            }
            
            $stmt = $pdo->prepare("UPDATE cours SET titre = ?, description = ?, id_categorie = ?, statut = ?, niveau = ?, image = ? 
                                   WHERE id_cours = ?");
            $stmt->execute([$titre, $description, $id_categorie, $statut, $niveau, $image, $id_cours]);
            
            echo json_encode(['success' => true, 'message' => 'Cours modifié avec succès']);
            break;
            
        // ============================================
        // SUPPRESSION D'UN COURS
        // ============================================
        
        case 'delete':
            if ($user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Seul un administrateur peut supprimer un cours']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            
            $stmt = $pdo->prepare("DELETE FROM cours WHERE id_cours = ?");
            $stmt->execute([$id_cours]);
            
            echo json_encode(['success' => true, 'message' => 'Cours supprimé avec succès']);
            break;
            
        // ============================================
        // LEÇONS
        // ============================================
        
        case 'list_lessons':
            $id_cours = $_GET['id_cours'] ?? 0;
            
            $stmt = $pdo->prepare("SELECT * FROM lecons WHERE id_cours = ? ORDER BY ordre ASC");
            $stmt->execute([$id_cours]);
            $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Ajouter les informations de progression pour les étudiants
            if ($user_role === 'student') {
                $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
                $stmt->execute([$user_id]);
                $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($etudiant) {
                    $id_etudiant = $etudiant['id_etudiant'];
                    foreach ($lessons as &$lesson) {
                        $stmt = $pdo->prepare("SELECT * FROM progres_lecons WHERE id_etudiant = ? AND id_lecon = ?");
                        $stmt->execute([$id_etudiant, $lesson['id_lecon']]);
                        $progress = $stmt->fetch(PDO::FETCH_ASSOC);
                        $lesson['termine'] = $progress ? $progress['termine'] : 0;
                        $lesson['temps_passe'] = $progress ? $progress['temps_passe'] : 0;
                    }
                }
            }
            
            echo json_encode(['success' => true, 'data' => $lessons]);
            break;
            
        case 'create_lesson':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $contenu = $_POST['contenu'] ?? '';
            $duree_minutes = intval($_POST['duree_minutes'] ?? 15);
            
            if (empty($titre) || empty($id_cours)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le titre et le cours sont requis']);
                exit;
            }
            
            // Obtenir le prochain numéro d'ordre
            $stmt = $pdo->prepare("SELECT MAX(ordre) as max_ordre FROM lecons WHERE id_cours = ?");
            $stmt->execute([$id_cours]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $ordre = ($result['max_ordre'] ?? 0) + 1;
            
            $stmt = $pdo->prepare("INSERT INTO lecons (id_cours, titre, description, contenu, ordre, duree_minutes) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id_cours, $titre, $description, $contenu, $ordre, $duree_minutes]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Leçon créée avec succès',
                'id_lecon' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'update_lesson_progress':
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_lecon = $_POST['id_lecon'] ?? 0;
            $termine = isset($_POST['termine']) ? (int)$_POST['termine'] : 0;
            $temps_passe = intval($_POST['temps_passe'] ?? 0);
            
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$user_id]);
            $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$etudiant) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Profil étudiant non trouvé']);
                exit;
            }
            
            $id_etudiant = $etudiant['id_etudiant'];
            
            // Insérer ou mettre à jour le progrès
            $stmt = $pdo->prepare("INSERT INTO progres_lecons (id_etudiant, id_lecon, termine, temps_passe) 
                                   VALUES (?, ?, ?, ?)
                                   ON DUPLICATE KEY UPDATE termine = ?, temps_passe = temps_passe + ?");
            $stmt->execute([$id_etudiant, $id_lecon, $termine, $temps_passe, $termine, $temps_passe]);
            
            // Vérifier si toutes les leçons sont terminées pour délivrer un certificat
            $stmt = $pdo->prepare("SELECT l.id_cours FROM lecons l WHERE l.id_lecon = ?");
            $stmt->execute([$id_lecon]);
            $lecon = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($lecon && $termine) {
                // Vérifier si toutes les leçons sont terminées
                $stmt = $pdo->prepare("SELECT 
                    (SELECT COUNT(*) FROM lecons WHERE id_cours = ?) as total_lecons,
                    (SELECT COUNT(*) FROM progres_lecons pl 
                     JOIN lecons l ON pl.id_lecon = l.id_lecon 
                     WHERE l.id_cours = ? AND pl.id_etudiant = ? AND pl.termine = 1) as lecons_terminees");
                $stmt->execute([$lecon['id_cours'], $lecon['id_cours'], $id_etudiant]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['total_lecons'] > 0 && $result['total_lecons'] == $result['lecons_terminees']) {
                    // Générer le certificat
                    $code_verification = strtoupper(bin2hex(random_bytes(8)));
                    
                    $stmt = $pdo->prepare("INSERT INTO certificats (id_etudiant, id_cours, code_verification) 
                                           VALUES (?, ?, ?)
                                           ON DUPLICATE KEY UPDATE code_verification = ?, date_obtention = NOW()");
                    $stmt->execute([$id_etudiant, $lecon['id_cours'], $code_verification, $code_verification]);
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Progrès mis à jour']);
            break;
            
        // ============================================
        // INSCRIPTIONS
        // ============================================
        
        case 'enroll':
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux étudiants']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$user_id]);
            $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$etudiant) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Profil étudiant non trouvé']);
                exit;
            }
            
            $id_etudiant = $etudiant['id_etudiant'];
            
            // Vérifier si déjà inscrit
            $stmt = $pdo->prepare("SELECT id_inscription FROM inscriptions WHERE id_etudiant = ? AND id_cours = ?");
            $stmt->execute([$id_etudiant, $id_cours]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Vous êtes déjà inscrit à ce cours']);
                exit;
            }
            
            // Vérifier que le cours existe et est actif
            $stmt = $pdo->prepare("SELECT titre, statut FROM cours WHERE id_cours = ?");
            $stmt->execute([$id_cours]);
            $cours = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$cours) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Cours non trouvé']);
                exit;
            }
            
            if ($cours['statut'] !== 'ACTIF') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Ce cours n\'est pas disponible']);
                exit;
            }
            
            // Inscrire l'étudiant
            $stmt = $pdo->prepare("INSERT INTO inscriptions (id_etudiant, id_cours, date_inscription) VALUES (?, ?, CURDATE())");
            $stmt->execute([$id_etudiant, $id_cours]);
            
            echo json_encode(['success' => true, 'message' => 'Inscription réussie']);
            break;
            
        case 'unenroll':
            if ($user_role !== 'student' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$user_id]);
            $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$etudiant) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Profil étudiant non trouvé']);
                exit;
            }
            
            $id_etudiant = $etudiant['id_etudiant'];
            
            $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id_etudiant = ? AND id_cours = ?");
            $stmt->execute([$id_etudiant, $id_cours]);
            
            echo json_encode(['success' => true, 'message' => 'Désinscription réussie']);
            break;
            
        // ============================================
        // MES COURS
        // ============================================
        
        case 'my_courses':
            if ($user_role === 'student') {
                $stmt = $pdo->prepare("SELECT c.*, i.date_inscription, i.id_inscription,
                                      (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz,
                                      (SELECT COUNT(*) FROM lecons WHERE id_cours = c.id_cours) as nb_lecons,
                                      (SELECT COUNT(*) FROM progres_lecons pl 
                                       JOIN lecons l ON pl.id_lecon = l.id_lecon 
                                       WHERE l.id_cours = c.id_cours AND pl.id_etudiant = i.id_etudiant AND pl.termine = 1) as lecons_terminees
                                      FROM cours c
                                      JOIN inscriptions i ON c.id_cours = i.id_cours
                                      WHERE i.id_etudiant = ?
                                      ORDER BY i.date_inscription DESC");
                $stmt->execute([$id_etudiant]);
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
            } elseif ($user_role === 'teacher') {
                $stmt = $pdo->prepare("SELECT c.*, 
                                      (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits,
                                      (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz,
                                      (SELECT COUNT(*) FROM lecons WHERE id_cours = c.id_cours) as nb_lecons
                                      FROM cours c
                                      JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                                      WHERE e.id_user = ?
                                      ORDER BY c.date_creation DESC");
                $stmt->execute([$user_id]);
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
            } else {
                // Admin - voir tous les cours
                $stmt = $pdo->query("SELECT c.*, 
                                      (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits,
                                      (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz,
                                      (SELECT COUNT(*) FROM lecons WHERE id_cours = c.id_cours) as nb_lecons
                                      FROM cours c
                                      ORDER BY c.date_creation DESC");
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            echo json_encode(['success' => true, 'data' => $courses]);
            break;
            
        // ============================================
        // CERTIFICATS
        // ============================================
        
        case 'my_certificates':
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux étudiants']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT ct.*, c.titre as cours_titre
                                  FROM certificats ct
                                  JOIN cours c ON ct.id_cours = c.id_cours
                                  WHERE ct.id_etudiant = ?
                                  ORDER BY ct.date_obtention DESC");
            $stmt->execute([$id_etudiant]);
            $certificats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $certificats]);
            break;
            
        // ============================================
        // ACTION PAR DÉFAUT
        // ============================================
        
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}
