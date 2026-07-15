<?php
/**
 * Gestionnaire des opérations sur les quiz - Version améliorée
 * Améliorations: Questions aléatoires, Feedback immédiat, Analytics, Tentatives limitées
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

// Récupérer l'ID enseignant ou étudiant
$id_enseignant = null;
$id_etudiant = null;

if ($user_role === 'teacher') {
    try {
        $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
        $stmt->execute([$user_id]);
        $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
        $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : null;
    } catch (PDOException $e) {
        $id_enseignant = null;
    }
}

if ($user_role === 'student') {
    try {
        $stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
        $stmt->execute([$user_id]);
        $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
        $id_etudiant = $etudiant ? $etudiant['id_etudiant'] : null;
    } catch (PDOException $e) {
        $id_etudiant = null;
    }
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        // ============================================
        // LISTE DES QUIZ
        // ============================================
        
        case 'list':
            $id_cours = $_GET['id_cours'] ?? null;
            $status = $_GET['status'] ?? 'all';
            
            $where = "WHERE 1=1";
            $params = [];
            
            if ($id_cours) {
                $where .= " AND q.id_cours = ?";
                $params[] = $id_cours;
            }
            
            if ($user_role === 'student') {
                // Les étudiants ne voient que les quiz de leurs cours
                $sql = "SELECT q.*, c.titre as course_title, c.id_cours,
                       (SELECT COUNT(*) FROM tentatives WHERE id_quiz = q.id_quiz AND id_etudiant = ?) as nb_tentatives,
                       (SELECT MAX(note) FROM resultats r JOIN tentatives t ON r.id_tentative = t.id_tentative 
                        WHERE t.id_quiz = q.id_quiz AND t.id_etudiant = ?) as meilleure_note
                       FROM quiz q
                       JOIN cours c ON q.id_cours = c.id_cours
                       JOIN inscriptions i ON c.id_cours = i.id_cours
                       $where AND i.id_etudiant = ?
                       ORDER BY q.date_debut DESC";
                $params = array_merge([$id_etudiant, $id_etudiant], $params);
            } else {
                $sql = "SELECT q.*, c.titre as course_title, c.id_cours,
                       (SELECT COUNT(*) FROM questions WHERE id_quiz = q.id_quiz) as nb_questions,
                       (SELECT COUNT(*) FROM tentatives WHERE id_quiz = q.id_quiz) as nb_tentatives
                       FROM quiz q
                       JOIN cours c ON q.id_cours = c.id_cours
                       $where
                       ORDER BY q.date_debut DESC";
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $quizzes]);
            break;
            
        // ============================================
        // CRÉATION D'UN QUIZ
        // ============================================
        
        case 'create':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $id_cours = $_POST['id_cours'] ?? 0;
            $duree_minutes = intval($_POST['duree_minutes'] ?? 30);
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
            
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO quiz (titre, description, id_cours, duree_minutes, date_debut, date_fin) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titre, $description, $id_cours, $duree_minutes, $date_debut, $date_fin]);
            $id_quiz = $pdo->lastInsertId();
            
            // Créer les paramètres par défaut
            $stmt = $pdo->prepare("INSERT INTO quiz_settings (id_quiz, melanger_questions, melanger_reponses, afficher_score, feedback_immediat, tentatives_max) 
                                  VALUES (?, 0, 0, 1, 0, 3)");
            $stmt->execute([$id_quiz]);
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Quiz créé avec succès',
                'id_quiz' => $id_quiz
            ]);
            break;
            
        // ============================================
        // PARAMÈTRES DU QUIZ
        // ============================================
        
        case 'update_settings':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            $melanger_questions = isset($_POST['melanger_questions']) ? (int)$_POST['melanger_questions'] : 0;
            $melanger_reponses = isset($_POST['melanger_reponses']) ? (int)$_POST['melanger_reponses'] : 0;
            $afficher_score = isset($_POST['afficher_score']) ? (int)$_POST['afficher_score'] : 1;
            $feedback_immediat = isset($_POST['feedback_immediat']) ? (int)$_POST['feedback_immediat'] : 0;
            $tentatives_max = intval($_POST['tentatives_max'] ?? 3);
            
            $stmt = $pdo->prepare("UPDATE quiz_settings SET 
                                  melanger_questions = ?, melanger_reponses = ?, afficher_score = ?, 
                                  feedback_immediat = ?, tentatives_max = ?
                                  WHERE id_quiz = ?");
            $stmt->execute([$melanger_questions, $melanger_reponses, $afficher_score, $feedback_immediat, $tentatives_max, $id_quiz]);
            
            echo json_encode(['success' => true, 'message' => 'Paramètres mis à jour']);
            break;
            
        // ============================================
        // QUESTIONS
        // ============================================
        
        case 'add_question':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            $texte_question = $_POST['texte_question'] ?? '';
            $type = $_POST['type'] ?? 'QCM';
            $points = intval($_POST['points'] ?? 1);
            
            if (empty($texte_question)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Le texte de la question est requis']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_quiz, $texte_question, $type, $points]);
            
            $id_question = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Question ajoutée avec succès',
                'id_question' => $id_question
            ]);
            break;
            
        case 'add_answer':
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
            $stmt->execute([$id_question, $texte_reponse, $est_correct ? 1 : 0]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Réponse ajoutée avec succès',
                'id_reponse' => $pdo->lastInsertId()
            ]);
            break;
            
        // ============================================
        // DÉMARRER UNE TENTATIVE
        // ============================================
        
        case 'start_attempt':
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux étudiants']);
                exit;
            }
            
            $id_quiz = $_POST['id_quiz'] ?? 0;
            
            if (!$id_etudiant) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Profil étudiant non trouvé']);
                exit;
            }
            
            // Vérifier les paramètres du quiz
            $stmt = $pdo->prepare("SELECT q.*, qs.melanger_questions, qs.melanger_reponses, qs.tentatives_max
                                  FROM quiz q
                                  LEFT JOIN quiz_settings qs ON q.id_quiz = qs.id_quiz
                                  WHERE q.id_quiz = ? AND q.date_debut <= NOW() AND q.date_fin >= NOW()");
            $stmt->execute([$id_quiz]);
            $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$quiz) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Quiz non disponible']);
                exit;
            }
            
            // Compter les tentatives
            $stmt = $pdo->prepare("SELECT COUNT(*) as nb_tentatives FROM tentatives WHERE id_quiz = ? AND id_etudiant = ?");
            $stmt->execute([$id_quiz, $id_etudiant]);
            $nb_tentatives = $stmt->fetch(PDO::FETCH_ASSOC)['nb_tentatives'];
            
            $tentatives_max = $quiz['tentatives_max'] ?? 3;
            if ($nb_tentatives >= $tentatives_max) {
                http_response_code(400);
                echo json_encode([
                    'success' => false, 
                    'message' => "Vous avez atteint le nombre maximum de tentatives ($tentatives_max)",
                    'max_attempts' => $tentatives_max,
                    'current_attempts' => $nb_tentatives
                ]);
                exit;
            }
            
            // Récupérer les questions
            $order_by = ($quiz['melanger_questions'] ?? 0) ? "RAND()" : "id_question";
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE id_quiz = ? ORDER BY $order_by");
            $stmt->execute([$id_quiz]);
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($questions)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Aucune question dans ce quiz']);
                exit;
            }
            
            // Pour chaque question, récupérer les réponses (mélangées ou non)
            foreach ($questions as &$question) {
                $order_by_ans = ($quiz['melanger_reponses'] ?? 0) ? "RAND()" : "id_reponse";
                $stmt = $pdo->prepare("SELECT * FROM reponses WHERE id_question = ? ORDER BY $order_by_ans");
                $stmt->execute([$question['id_question']]);
                $question['reponses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            // Créer la tentative
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            $stmt = $pdo->prepare("INSERT INTO tentatives (id_quiz, id_etudiant, date_debut, ip_address) VALUES (?, ?, NOW(), ?)");
            $stmt->execute([$id_quiz, $id_etudiant, $ip_address]);
            
            $id_tentative = $pdo->lastInsertId();
            
            // Stocker le temps de fin prévu en session
            $_SESSION['quiz_end_time'] = time() + ($quiz['duree_minutes'] * 60);
            $_SESSION['current_attempt'] = $id_tentative;
            
            echo json_encode([
                'success' => true, 
                'message' => 'Tentative démarrée',
                'id_tentative' => $id_tentative,
                'duree_minutes' => $quiz['duree_minutes'],
                'questions' => $questions,
                'settings' => [
                    'melanger_reponses' => $quiz['melanger_reponses'] ?? 0,
                    'feedback_immediat' => $quiz['feedback_immediat'] ?? 0
                ]
            ]);
            break;
            
        // ============================================
        // SOUMETTRE LES RÉPONSES
        // ============================================
        
        case 'submit_answers':
            if ($user_role !== 'student') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Réservé aux étudiants']);
                exit;
            }
            
            $id_tentative = $_POST['id_tentative'] ?? 0;
            $answers = $_POST['answers'] ?? []; // Format: [id_question => id_reponse]
            
            if (!$id_tentative || empty($answers)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
                exit;
            }
            
            // Vérifier la tentative
            $stmt = $pdo->prepare("SELECT t.*, q.duree_minutes FROM tentatives t JOIN quiz q ON t.id_quiz = q.id_quiz WHERE t.id_tentative = ? AND t.id_etudiant = ?");
            $stmt->execute([$id_tentative, $id_etudiant]);
            $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$attempt) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Tentative non trouvée']);
                exit;
            }
            
            // Vérifier le temps
            $start_time = strtotime($attempt['date_debut']);
            $time_limit = $attempt['duree_minutes'] * 60;
            $elapsed = time() - $start_time;
            
            if ($elapsed > $time_limit) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Temps écoulé']);
                exit;
            }
            
            // Récupérer toutes les questions et réponses
            $stmt = $pdo->prepare("SELECT q.*, r.id_reponse as reponse_correcte, r.texte_reponse as texte_correct
                                  FROM questions q
                                  LEFT JOIN reponses r ON q.id_question = r.id_question AND r.est_correct = 1
                                  WHERE q.id_quiz = ?");
            $stmt->execute([$attempt['id_quiz']]);
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $score = 0;
            $max_score = 0;
            $results = [];
            
            // Traiter chaque réponse
            foreach ($questions as $question) {
                $max_score += $question['points'];
                $student_answer = $answers[$question['id_question']] ?? null;
                
                // Insérer la réponse de l'étudiant
                if ($student_answer) {
                    $stmt = $pdo->prepare("INSERT INTO tentatives_reponses (id_tentative, id_reponse) VALUES (?, ?)");
                    $stmt->execute([$id_tentative, $student_answer]);
                    
                    // Vérifier si correcte
                    $stmt = $pdo->prepare("SELECT est_correct FROM reponses WHERE id_reponse = ?");
                    $stmt->execute([$student_answer]);
                    $is_correct = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($is_correct && $is_correct['est_correct']) {
                        $score += $question['points'];
                    }
                }
                
                $results[] = [
                    'id_question' => $question['id_question'],
                    'texte_question' => $question['texte_question'],
                    'points' => $question['points'],
                    'est_correct' => ($student_answer && $is_correct && $is_correct['est_correct']) ? true : false,
                    'reponse_correcte' => $question['texte_correct']
                ];
            }
            
            // Calculer la note sur 20
            $note = $max_score > 0 ? round(($score / $max_score) * 20, 2) : 0;
            
            // Déterminer la mention
            $mention = 'N/A';
            if ($note >= 16) $mention = 'Très Bien';
            elseif ($note >= 14) $mention = 'Bien';
            elseif ($note >= 12) $mention = 'Assez Bien';
            elseif ($note >= 10) $mention = 'Passable';
            else $mention = 'Insuffisant';
            
            // Statut
            $statut = $note >= 10 ? 'REUSSI' : 'ECHEC';
            
            // Mettre à jour la tentative
            $stmt = $pdo->prepare("UPDATE tentatives SET date_fin = NOW(), score_total = ?, temps_total = ? WHERE id_tentative = ?");
            $stmt->execute([$score, $elapsed, $id_tentative]);
            
            // Enregistrer le résultat
            $stmt = $pdo->prepare("INSERT INTO resultats (id_tentative, note, mention, statut) VALUES (?, ?, ?, ?)
                                  ON DUPLICATE KEY UPDATE note = ?, mention = ?, statut = ?");
            $stmt->execute([$id_tentative, $note, $mention, $statut, $note, $mention, $statut]);
            
            // Nettoyer la session
            unset($_SESSION['quiz_end_time'], $_SESSION['current_attempt']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Quiz soumis avec succès',
                'results' => [
                    'score' => $score,
                    'max_score' => $max_score,
                    'note' => $note,
                    'mention' => $mention,
                    'statut' => $statut,
                    'temps_utilise' => $elapsed,
                    'questions' => $results
                ]
            ]);
            break;
            
        // ============================================
        // ANALYTICS (ENSEIGNANT/ADMIN)
        // ============================================
        
        case 'get_quiz_analytics':
            if ($user_role !== 'teacher' && $user_role !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
                exit;
            }
            
            $id_quiz = $_GET['id_quiz'] ?? 0;
            
            // Statistiques globales
            $stmt = $pdo->prepare("SELECT 
                COUNT(DISTINCT t.id_tentative) as total_tentatives,
                COUNT(DISTINCT t.id_etudiant) as total_etudiants,
                AVG(r.note) as note_moyenne,
                MAX(r.note) as note_max,
                MIN(r.note) as note_min,
                SUM(CASE WHEN r.statut = 'REUSSI' THEN 1 ELSE 0 END) as nb_reussis,
                SUM(CASE WHEN r.statut = 'ECHEC' THEN 1 ELSE 0 END) as nb_echecs
                FROM tentatives t
                LEFT JOIN resultats r ON t.id_tentative = r.id_tentative
                WHERE t.id_quiz = ?");
            $stmt->execute([$id_quiz]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Distribution des notes
            $stmt = $pdo->query("SELECT 
                CASE 
                    WHEN note >= 16 THEN '16-20'
                    WHEN note >= 14 THEN '14-15.9'
                    WHEN note >= 12 THEN '12-13.9'
                    WHEN note >= 10 THEN '10-11.9'
                    ELSE '0-9.9'
                END as range_note,
                COUNT(*) as count
                FROM resultats r
                JOIN tentatives t ON r.id_tentative = t.id_tentative
                WHERE t.id_quiz = $id_quiz
                GROUP BY range_note
                ORDER BY range_note DESC");
            $distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Questions les plus difficiles
            $stmt = $pdo->query("SELECT q.texte_question, 
                (SELECT COUNT(*) FROM reponses r WHERE r.id_question = q.id_question AND r.est_correct = 1) / 
                (SELECT COUNT(*) FROM tentatives_reponses tr WHERE tr.id_reponse IN (SELECT id_reponse FROM reponses WHERE id_question = q.id_question)) * 100 as taux_reussite
                FROM questions q
                WHERE q.id_quiz = $id_quiz
                ORDER BY taux_reussite ASC
                LIMIT 5");
            $hard_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                    'distribution' => $distribution,
                    'hard_questions' => $hard_questions
                ]
            ]);
            break;
            
        // ============================================
        // DÉFAUT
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
