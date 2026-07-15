<?php
/**
 * Gestionnaire des opérations sur les quiz
 * Permet de créer, modifier, supprimer et passer des quiz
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

// Récupérer l'ID enseignant
$id_enseignant = null;
if ($user_role === 'teacher') {
    try {
        $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
        $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : null;
    } catch (PDOException $e) {
        $id_enseignant = null;
    }
}

// Traiter l'action
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // Lister tous les quiz
            $stmt = $pdo->query("SELECT q.*, c.titre as course_title
                                FROM quiz q
                                JOIN cours c ON q.id_cours = c.id_cours
                                ORDER BY q.date_debut DESC");
            $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $quizzes]);
            break;
            
        case 'get':
            // Obtenir un quiz spécifique avec ses questions
            $id_quiz = $_GET['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT q.*, c.titre as course_title
                                  FROM quiz q
                                  JOIN cours c ON q.id_cours = c.id_cours
                                  WHERE q.id_quiz = ?");
            $stmt->execute([$id_quiz]);
            $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($quiz) {
                // Récupérer les questions
                $stmt = $pdo->prepare("SELECT * FROM questions WHERE id_quiz = ? ORDER BY id_question");
                $stmt->execute([$id_quiz]);
                $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Pour chaque question, récupérer les réponses
                foreach ($questions as &$question) {
                    $stmt = $pdo->prepare("SELECT * FROM reponses WHERE id_question = ? ORDER BY id_reponse");
                    $stmt->execute([$question['id_question']]);
                    $question['reponses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                $quiz['questions'] = $questions;
                echo json_encode(['success' => true, 'data' => $quiz]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Quiz non trouvé']);
            }
            break;
            
        case 'create':
            // Créer un nouveau quiz (enseignant ou admin)
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $id_cours = $_POST['id_cours'] ?? 0;
            $duree_minutes = $_POST['duree_minutes'] ?? 30;
            $date_debut = $_POST['date_debut'] ?? date('Y-m-d H:i:s');
            $date_fin = $_POST['date_fin'] ?? date('Y-m-d H:i:s', strtotime('+7 days'));
            
            if (empty($titre) || empty($id_cours)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le titre et le cours sont requis']);
                exit;
            }
            
            // Vérifier que l'enseignant possède le cours
            if ($user_role === 'teacher' && $id_enseignant) {
                $stmt = $pdo->prepare("SELECT c.id_cours FROM cours c
                                      WHERE c.id_cours = ? AND (c.id_enseignant = ? OR c.id_enseignant IS NULL)");
                $stmt->execute([$id_cours, $id_enseignant]);
                if (!$stmt->fetch()) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Vous ne pouvez créer des quiz que pour vos propres cours']);
                    exit;
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO quiz (titre, description, id_cours, duree_minutes, date_debut, date_fin) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titre, $description, $id_cours, $duree_minutes, $date_debut, $date_fin]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Quiz créé avec succès',
                'id_quiz' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'add_question':
            // Ajouter une question à un quiz
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            $texte_question = $_POST['texte_question'] ?? '';
            $type = $_POST['type'] ?? 'QCM';
            $points = $_POST['points'] ?? 1;
            
            if (empty($texte_question)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le texte de la question est requis']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_quiz, $texte_question, $type, $points]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Question ajoutée avec succès',
                'id_question' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'add_answer':
            // Ajouter une réponse à une question
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_question = $_POST['id_question'] ?? 0;
            $texte_reponse = $_POST['texte_reponse'] ?? '';
            $est_correct = isset($_POST['est_correct']) ? (bool)$_POST['est_correct'] : false;
            
            if (empty($texte_reponse)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le texte de la réponse est requis']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES (?, ?, ?)");
            $stmt->execute([$id_question, $texte_reponse, $est_correct]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Réponse ajoutée avec succès',
                'id_reponse' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'start_attempt':
            // Démarrer une tentative de quiz (étudiant)
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux étudiants']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            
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
            
            // Vérifier si le student est inscris au cours du quiz
            $stmt = $pdo->prepare("SELECT i.id_inscription FROM inscriptions i
                                  JOIN quiz q ON i.id_cours = q.id_cours
                                  WHERE i.id_etudiant = ? AND q.id_quiz = ?");
            $stmt->execute([$id_etudiant, $id_quiz]);
            $inscription = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$inscription) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Vous devez être inscrit au cours pour accéder à ce quiz']);
                exit;
            }
            
            // Vérifier si le quiz est disponible
            $stmt = $pdo->prepare("SELECT * FROM quiz WHERE id_quiz = ? AND date_debut <= NOW() AND date_fin >= NOW()");
            $stmt->execute([$id_quiz]);
            $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$quiz) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Quiz non disponible']);
                exit;
            }
            
            // Créer la tentative
            $stmt = $pdo->prepare("INSERT INTO tentatives (id_quiz, id_etudiant, date_debut) VALUES (?, ?, NOW())");
            $stmt->execute([$id_quiz, $id_etudiant]);
            
            $id_tentative = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Tentative démarrée',
                'id_tentative' => $id_tentative
            ]);
            break;
            
        case 'get_attempt_details':
            // Obtenir les détails d'une tentative (enseignant)
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_tentative = $_POST['id_tentative'] ?? 0;
            
            // Récupérer les infos de la tentative
            $stmt = $pdo->prepare("SELECT t.*, q.titre as quiz_titre, c.titre as course_title,
                                  CONCAT(u.prenom, ' ', u.nom) as student_name
                                  FROM tentatives t
                                  JOIN quiz q ON t.id_quiz = q.id_quiz
                                  JOIN cours c ON q.id_cours = c.id_cours
                                  JOIN etudiants e ON t.id_etudiant = e.id_etudiant
                                  JOIN users u ON e.id_user = u.id_user
                                  WHERE t.id_tentative = ?");
            $stmt->execute([$id_tentative]);
            $tentative = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$tentative) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Tentative non trouvée']);
                exit;
            }
            
            // Récupérer le résultat
            $stmt = $pdo->prepare("SELECT * FROM resultats WHERE id_tentative = ?");
            $stmt->execute([$id_tentative]);
            $resultat = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Récupérer les réponses de l'étudiant
            $stmt = $pdo->prepare("SELECT r.id_reponse, r.texte_reponse, r.est_correct, q.texte_question, 
                                  q.id_question, tr.id_reponse_selected
                                  FROM tentatives_reponses tr
                                  JOIN reponses r ON tr.id_reponse = r.id_reponse
                                  JOIN questions q ON r.id_question = q.id_question
                                  WHERE tr.id_tentative = ?");
            $stmt->execute([$id_tentative]);
            $reponses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Organiser les questions et réponses
            $questions = [];
            foreach ($reponses as $rep) {
                $id_question = $rep['id_question'];
                if (!isset($questions[$id_question])) {
                    $questions[$id_question] = [
                        'texte' => $rep['texte_question'],
                        'is_correct' => $rep['est_correct'],
                        'reponse_etudiant' => $rep['texte_reponse'],
                        'reponse_correcte' => ''
                    ];
                }
            }
            
            // Récupérer les réponses correctes
            foreach ($questions as $id_question => &$q) {
                $stmt = $pdo->prepare("SELECT texte_reponse FROM reponses WHERE id_question = ? AND est_correct = 1");
                $stmt->execute([$id_question]);
                $correct = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($correct) {
                    $q['reponse_correcte'] = $correct['texte_reponse'];
                }
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'quiz_titre' => $tentative['quiz_titre'],
                    'course_title' => $tentative['course_title'],
                    'student_name' => $tentative['student_name'],
                    'note' => $resultat ? $resultat['note'] : 0,
                    'mention' => $resultat ? $resultat['mention'] : 'N/A',
                    'statut' => $resultat ? $resultat['statut'] : 'N/A',
                    'date_tentative' => date('d/m/Y H:i', strtotime($tentative['date_debut'])),
                    'questions' => array_values($questions)
                ]
            ]);
            break;
        
        case 'update':
            // Modifier un quiz
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $duree_minutes = $_POST['duree_minutes'] ?? 30;
            $date_debut = $_POST['date_debut'] ?? '';
            $date_fin = $_POST['date_fin'] ?? '';
            
            if (!$id_quiz || !$titre) {
                echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE quiz SET titre = ?, description = ?, duree_minutes = ?, 
                                  date_debut = ?, date_fin = ? WHERE id_quiz = ?");
            $stmt->execute([$titre, $description, $duree_minutes, $date_debut, $date_fin, $id_quiz]);
            
            echo json_encode(['success' => true, 'message' => 'Quiz modifié avec succès', 'id_quiz' => $id_quiz]);
            break;

        case 'delete':
            // Supprimer un quiz
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            
            // Supprimer les questions et réponses
            $stmt = $pdo->prepare("SELECT id_question FROM questions WHERE id_quiz = ?");
            $stmt->execute([$id_quiz]);
            foreach ($stmt->fetchAll() as $q) {
                $pdo->prepare("DELETE FROM reponses WHERE id_question = ?")->execute([$q['id_question']]);
            }
            $pdo->prepare("DELETE FROM questions WHERE id_quiz = ?")->execute([$id_quiz]);
            
            // Supprimer les tentatives
            $pdo->prepare("DELETE FROM tentatives WHERE id_quiz = ?")->execute([$id_quiz]);
            
            // Supprimer le quiz
            $pdo->prepare("DELETE FROM quiz WHERE id_quiz = ?")->execute([$id_quiz]);
            
            echo json_encode(['success' => true, 'message' => 'Quiz supprimé']);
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
