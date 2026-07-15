<?php
/**
 * Gestionnaire des opérations sur les cours
 * Permet de créer, modifier, supprimer et consulter les cours
 */

// Démarrer la session en premier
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

// Synchroniser le rôle pour la compatibilité
$user_role = $_SESSION['user_role'] ?? $_SESSION['role'] ?? 'student';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // Lister tous les cours
            $stmt = $pdo->query("SELECT c.*, 
                                CONCAT(u.prenom, ' ', u.nom) as enseignant_nom,
                                (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits
                                FROM cours c
                                LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                                LEFT JOIN users u ON e.id_user = u.id_user
                                ORDER BY c.date_creation DESC");
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $courses]);
            break;
            
        case 'get':
            // Obtenir un cours spécifique
            $id_cours = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT c.*, 
                                  CONCAT(u.prenom, ' ', u.nom) as enseignant_nom,
                                  (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits,
                                  (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz
                                  FROM cours c
                                  LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                                  LEFT JOIN users u ON e.id_user = u.id_user
                                  WHERE c.id_cours = ?");
            $stmt->execute([$id_cours]);
            $course = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($course) {
                echo json_encode(['success' => true, 'data' => $course]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Cours non trouvé']);
            }
            break;
            
        case 'create':
            // Créer un nouveau cours (enseignant ou admin)
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $statut = $_POST['statut'] ?? 'ACTIF';
            
            // Valider le statut
            if (!in_array($statut, ['ACTIF', 'BROUILLON', 'ARCHIVE'])) {
                $statut = 'ACTIF';
            }
            
            if (empty($titre)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le titre est requis']);
                exit;
            }
            
            // Récupérer l'ID enseignant si c'est un enseignant
            $id_enseignant = null;
            if ($user_role === 'teacher') {
                $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
                $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : null;
                
                // Si pas de profil enseignant, vérifier si l'admin peut créer
                if ($id_enseignant === null && $user_role !== 'admin') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Profil enseignant non trouvé. Veuillez contacter un administrateur.']);
                    exit;
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO cours (titre, description, id_enseignant, statut) VALUES (?, ?, ?, ?)");
            $stmt->execute([$titre, $description, $id_enseignant, $statut]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Cours créé avec succès',
                'id_cours' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'update':
            // Modifier un cours (enseignant propriétaire ou admin)
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $statut = $_POST['statut'] ?? 'ACTIF';
            
            if (empty($titre)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le titre est requis']);
                exit;
            }
            
            // Vérifier les permissions
            if ($user_role === 'teacher') {
                $stmt = $pdo->prepare("SELECT c.id_cours FROM cours c
                                      JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                                      WHERE c.id_cours = ? AND e.id_user = ?");
                $stmt->execute([$id_cours, $_SESSION['user_id']]);
                if (!$stmt->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Vous ne pouvez modifier que vos propres cours']);
                    exit;
                }
            }
            
            $stmt = $pdo->prepare("UPDATE cours SET titre = ?, description = ?, statut = ? WHERE id_cours = ?");
            $stmt->execute([$titre, $description, $statut, $id_cours]);
            
            echo json_encode(['success' => true, 'message' => 'Cours modifié avec succès']);
            break;
            
        case 'delete':
            // Supprimer un cours (admin uniquement)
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
            
        case 'my_courses':
            // Obtenir les cours d'un enseignant
            if ($user_role !== 'teacher') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux enseignants']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT c.*, 
                                  (SELECT COUNT(*) FROM inscriptions WHERE id_cours = c.id_cours) as nb_inscrits,
                                  (SELECT COUNT(*) FROM quiz WHERE id_cours = c.id_cours) as nb_quiz
                                  FROM cours c
                                  JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                                  WHERE e.id_user = ?
                                  ORDER BY c.date_creation DESC");
            $stmt->execute([$_SESSION['user_id']]);
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $courses]);
            break;
            
        case 'enroll':
            // Inscrire un étudiant à un cours
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux étudiants']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$_SESSION['user_id']]);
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
            
            // Inscrire l'étudiant
            $stmt = $pdo->prepare("INSERT INTO inscriptions (id_etudiant, id_cours, date_inscription) VALUES (?, ?, CURDATE())");
            $stmt->execute([$id_etudiant, $id_cours]);
            
            echo json_encode(['success' => true, 'message' => 'Inscription réussie']);
            break;
            
        case 'unenroll':
            // Désinscrire un étudiant d'un cours
            if ($user_role !== 'student' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_cours = $_POST['id_cours'] ?? 0;
            
            // Récupérer l'ID étudiant
            $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
            $stmt->execute([$_SESSION['user_id']]);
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
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>
