<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO
Auth::init($pdo);

// Vérifier l'authentification et le rôle étudiant
Auth::requireRole('student');

$id_tentative = $_GET['tentative'] ?? 0;
$user_id = $_SESSION['user_id'];

// Récupérer l'ID étudiant
$stmt = $pdo->prepare("SELECT id_etudiant FROM etudiants WHERE id_user = ?");
$stmt->execute([$user_id]);
$etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
$id_etudiant = $etudiant['id_etudiant'] ?? 0;

// Traitement de la soumission du quiz
$submit_success = false;
$submit_error = '';
$score = 0;
$max_score = 0;
$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_tentative'])) {
    $id_tentative_submit = intval($_POST['id_tentative']);
    $reponses = $_POST['reponses'] ?? [];
    
    try {
        // Récupérer les informations de la tentative
        $stmt = $pdo->prepare("SELECT t.*, q.titre, q.duree_minutes
                              FROM tentatives t
                              JOIN quiz q ON t.id_quiz = q.id_quiz
                              WHERE t.id_tentative = ? AND t.id_etudiant = ?");
        $stmt->execute([$id_tentative_submit, $id_etudiant]);
        $tentative = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$tentative) {
            $submit_error = "Tentative non trouvée ou accès refusé.";
        } elseif ($tentative['date_fin'] !== null) {
            $submit_error = "Ce quiz a déjà été soumis.";
        } else {
            // Vérifier le temps
            $start_time = strtotime($tentative['date_debut']);
            $time_limit = $tentative['duree_minutes'] * 60;
            $elapsed = time() - $start_time;
            
            // Récupérer les questions et réponses correctes
            $stmt = $pdo->prepare("SELECT q.id_question, q.texte_question, q.points, 
                                  r.id_reponse as id_reponse_correcte, r.texte_reponse as texte_correct
                                  FROM questions q
                                  LEFT JOIN reponses r ON q.id_question = r.id_question AND r.est_correct = 1
                                  WHERE q.id_quiz = ?");
            $stmt->execute([$tentative['id_quiz']]);
            $questions_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $score = 0;
            $max_score = 0;
            $results = [];
            
            // Traiter chaque réponse
            foreach ($questions_data as $question) {
                $max_score += $question['points'];
                $student_answer_id = isset($reponses[$question['id_question']]) ? intval($reponses[$question['id_question']]) : null;
                
                // Insérer la réponse de l'étudiant
                if ($student_answer_id) {
                    $stmt = $pdo->prepare("INSERT INTO tentatives_reponses (id_tentative, id_reponse) VALUES (?, ?)");
                    $stmt->execute([$id_tentative_submit, $student_answer_id]);
                    
                    // Vérifier si correcte
                    $stmt = $pdo->prepare("SELECT est_correct FROM reponses WHERE id_reponse = ?");
                    $stmt->execute([$student_answer_id]);
                    $is_correct = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($is_correct && $is_correct['est_correct']) {
                        $score += $question['points'];
                    }
                }
                
                // Récupérer toutes les réponses de cette question
                $stmt = $pdo->prepare("SELECT id_reponse, texte_reponse, est_correct FROM reponses WHERE id_question = ?");
                $stmt->execute([$question['id_question']]);
                $all_answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $results[] = [
                    'id_question' => $question['id_question'],
                    'texte_question' => $question['texte_question'],
                    'points' => $question['points'],
                    'student_answer_id' => $student_answer_id,
                    'correct_answer_id' => $question['id_reponse_correcte'],
                    'texte_correct' => $question['texte_correct'],
                    'is_correct' => ($student_answer_id && $is_correct && $is_correct['est_correct']),
                    'all_answers' => $all_answers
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
            $stmt->execute([$score, $elapsed, $id_tentative_submit]);
            
            // Enregistrer le résultat
            $stmt = $pdo->prepare("INSERT INTO resultats (id_tentative, note, mention, statut) VALUES (?, ?, ?, ?)
                                  ON DUPLICATE KEY UPDATE note = ?, mention = ?, statut = ?");
            $stmt->execute([$id_tentative_submit, $note, $mention, $statut, $note, $mention, $statut]);
            
            $submit_success = true;
            
            // Recharger les infos pour l'affichage
            $id_tentative = $id_tentative_submit;
        }
    } catch (PDOException $e) {
        $submit_error = "Erreur lors de la soumission: " . $e->getMessage();
    }
}

// Récupérer les informations de la tentative
$stmt = $pdo->prepare("SELECT t.*, q.titre, q.description, q.duree_minutes, q.id_cours, c.titre as cours_titre
                      FROM tentatives t
                      JOIN quiz q ON t.id_quiz = q.id_quiz
                      JOIN cours c ON q.id_cours = c.id_cours
                      WHERE t.id_tentative = ? AND t.id_etudiant = ?");
$stmt->execute([$id_tentative, $id_etudiant]);
$tentative = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tentative) {
    die("Tentative non trouvée ou accès refusé.");
}

// Récupérer les questions et réponses
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id_quiz = ? ORDER BY id_question");
$stmt->execute([$tentative['id_quiz']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($questions as &$question) {
    $stmt = $pdo->prepare("SELECT id_reponse, texte_reponse, est_correct FROM reponses WHERE id_question = ? ORDER BY id_reponse");
    $stmt->execute([$question['id_question']]);
    $question['reponses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Évaluation: <?php echo htmlspecialchars($tentative['titre']); ?> - Marelle</title>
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
        .quiz-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .quiz-header {
            background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%);
            color: white;
            padding: 30px;
        }
        .quiz-header h1 {
            margin: 0 0 10px 0;
            font-size: 28px;
        }
        .quiz-header p {
            margin: 5px 0;
            opacity: 0.9;
        }
        .quiz-content {
            padding: 30px;
        }
        .question-card {
            background: #ffffff;
            border: 2px solid #e8e8e8;
            border-radius: 25px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .question-card.correct {
            border-color: #28a745;
            background: #d4edda;
        }
        .question-card.incorrect {
            border-color: #dc3545;
            background: #f8d7da;
        }
        .question-text {
            font-size: 18px;
            font-weight: 600;
            color: #1A2B6D;
            margin-bottom: 15px;
        }
        .question-points {
            font-size: 14px;
            color: #666;
            font-weight: normal;
        }
        .answer-option {
            display: flex;
            align-items: center;
            padding: 18px 20px;
            margin-bottom: 12px;
            background: white;
            border: 3px solid #e8e8e8;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .answer-option:hover {
            border-color: #FF8C58;
            transform: translateX(5px);
        }
        .answer-option input[type="radio"] {
            margin-right: 15px;
            transform: scale(1.3);
        }
        /* Bubble style answer option */
        .answer-option .bubble {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1A2B6D 0%, #2d4a9e 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
            transition: all 0.3s;
        }
        .answer-option.selected .bubble {
            background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%);
            transform: scale(1.1);
        }
        .answer-option.correct-answer .bubble {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .answer-option.wrong-answer .bubble {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        .answer-option.correct-answer {
            border-color: #28a745;
            background: #d4edda;
        }
        .answer-option.wrong-answer {
            border-color: #dc3545;
            background: #f8d7da;
        }
        .answer-option.selected {
            border-color: #FF8C58;
            background: rgba(255, 140, 88, 0.1);
        }
        .score-display {
            text-align: center;
            padding: 40px;
        }
        .score-value {
            font-size: 80px;
            font-weight: bold;
            color: #1A2B6D;
        }
        .score-value.success {
            color: #28a745;
        }
        .score-value.fail {
            color: #dc3545;
        }
        .score-label {
            font-size: 24px;
            margin: 20px 0;
        }
        .mention {
            font-size: 20px;
            padding: 10px 25px;
            border-radius: 25px;
            display: inline-block;
            margin-bottom: 30px;
        }
        .mention.success {
            background: #d4edda;
            color: #155724;
        }
        .mention.fail {
            background: #f8d7da;
            color: #721c24;
        }
        .timer {
            font-size: 20px;
            font-weight: 700;
            color: #FF8C58;
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #FF8C58 0%, #FF6B7E 100%);
            transition: width 0.3s;
        }
        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #FF8C58 0%, #FF6B7E 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 107, 126, 0.4);
        }
        .btn-submit {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            width: 100%;
            justify-content: center;
            font-size: 18px;
            padding: 18px;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
        }
        .correction-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-left: 10px;
        }
        .correction-badge.correct {
            background: #28a745;
            color: white;
        }
        .correction-badge.incorrect {
            background: #dc3545;
            color: white;
        }
        .correction-info {
            margin-top: 15px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            font-size: 14px;
        }
        .correction-info.correct {
            border-left: 4px solid #28a745;
        }
        .correction-info.incorrect {
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <?php if ($submit_success): ?>
    <div class="quiz-container">
        <div class="quiz-header" style="background: linear-gradient(135deg, <?php echo $note >= 10 ? '#28a745' : '#dc3545'; ?> 0%, <?php echo $note >= 10 ? '#20c997' : '#c82333'; ?> 100%);">
            <h1><i class="fas <?php echo $note >= 10 ? 'fa-trophy' : 'fa-times-circle'; ?>"></i> Évaluation terminée!</h1>
            <p><?php echo htmlspecialchars($tentative['titre']); ?></p>
        </div>
        
        <div class="quiz-content">
            <div class="score-display">
                <div class="score-value <?php echo $note >= 10 ? 'success' : 'fail'; ?>">
                    <?php echo $note; ?>/20
                </div>
                <div class="score-label">
                    <?php if ($note >= 10): ?>
                        <i class="fas fa-trophy" style="color: #ffd700;"></i> Félicitations! Vous avez réussi!
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Dommage! Continuez vos efforts!
                    <?php endif; ?>
                </div>
                <div class="mention <?php echo $note >= 10 ? 'success' : 'fail'; ?>">
                    <i class="fas fa-award"></i> <?php echo $mention; ?>
                </div>
                <div style="color: #666; margin-bottom: 30px;">
                    Score: <?php echo $score; ?> points sur <?php echo $max_score; ?> points
                </div>
            </div>
            
            <h3 style="color: #1A2B6D; margin-bottom: 20px; text-align: center;">
                <i class="fas fa-search"></i> Correction détaillée
            </h3>
            
            <?php foreach ($results as $index => $result): ?>
            <div class="question-card <?php echo $result['is_correct'] ? 'correct' : 'incorrect'; ?>">
                <div class="question-text">
                    Question <?php echo $index + 1; ?>: <?php echo htmlspecialchars($result['texte_question']); ?>
                    <span class="question-points">(<?php echo $result['points']; ?> points)</span>
                    <?php if ($result['is_correct']): ?>
                        <span class="correction-badge correct"><i class="fas fa-check"></i> Correct</span>
                    <?php else: ?>
                        <span class="correction-badge incorrect"><i class="fas fa-times"></i> Incorrect</span>
                    <?php endif; ?>
                </div>
                
                <?php foreach ($result['all_answers'] as $answer): ?>
                    <?php 
                    $is_selected = ($answer['id_reponse'] == $result['student_answer_id']);
                    $is_correct = ($answer['id_reponse'] == $result['correct_answer_id']);
                    $class = '';
                    if ($is_correct) $class = 'correct-answer';
                    elseif ($is_selected) $class = 'wrong-answer';
                    ?>
                    <div class="answer-option <?php echo $class; ?>">
                        <?php if ($is_correct): ?>
                            <i class="fas fa-check-circle" style="color: #28a745; margin-right: 10px; font-size: 20px;"></i>
                        <?php elseif ($is_selected): ?>
                            <i class="fas fa-times-circle" style="color: #dc3545; margin-right: 10px; font-size: 20px;"></i>
                        <?php else: ?>
                            <i class="fas fa-circle" style="color: #ccc; margin-right: 10px; font-size: 20px;"></i>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($answer['texte_reponse']); ?></span>
                        <?php if ($is_selected && !$is_correct): ?>
                            <span style="color: #dc3545; font-size: 12px; margin-left: auto;">Votre réponse</span>
                        <?php endif; ?>
                        <?php if ($is_correct): ?>
                            <span style="color: #28a745; font-size: 12px; margin-left: auto;">Réponse correcte</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                
                <?php if (!$result['is_correct'] && $result['texte_correct']): ?>
                <div class="correction-info incorrect">
                    <strong><i class="fas fa-lightbulb"></i> Explication:</strong> 
                    La réponse correcte était: <?php echo htmlspecialchars($result['texte_correct']); ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="Tableau_de_bord_etudiant.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Retour au tableau de bord
                </a>
            </div>
        </div>
    </div>
    
    <?php elseif ($submit_error): ?>
    <div class="quiz-container">
        <div class="quiz-header" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
            <h1><i class="fas fa-exclamation-circle"></i> Erreur</h1>
            <p><?php echo htmlspecialchars($submit_error); ?></p>
        </div>
        <div class="quiz-content" style="text-align: center; padding: 40px;">
            <a href="Tableau_de_bord_etudiant.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Retour au tableau de bord
            </a>
        </div>
    </div>
    
    <?php elseif ($tentative['date_fin'] !== null): ?>
    <?php 
    // Récupérer le résultat existant
    $stmt = $pdo->prepare("SELECT * FROM resultats WHERE id_tentative = ?");
    $stmt->execute([$id_tentative]);
    $resultats = $stmt->fetch(PDO::FETCH_ASSOC);
    $note = $resultats['note'] ?? 0;
    $mention = $resultats['mention'] ?? 'N/A';
    ?>
    <div class="quiz-container">
        <div class="quiz-header" style="background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);">
            <h1><i class="fas fa-history"></i> Évaluation Déjà Soumise</h1>
            <p><?php echo htmlspecialchars($tentative['titre']); ?></p>
        </div>
        <div class="quiz-content">
            <div class="score-display">
                <div class="score-value <?php echo $note >= 10 ? 'success' : 'fail'; ?>">
                    <?php echo $note; ?>/20
                </div>
                <div class="score-label">
                    <?php if ($note >= 10): ?>
                        <i class="fas fa-trophy" style="color: #ffd700;"></i> Réussi
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Non réussi
                    <?php endif; ?>
                </div>
                <div class="mention <?php echo $note >= 10 ? 'success' : 'fail'; ?>">
                    <?php echo $mention; ?>
                </div>
            </div>
            <div style="text-align: center;">
                <a href="Tableau_de_bord_etudiant.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Retour au tableau de bord
                </a>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <div class="quiz-container">
        <div class="quiz-header">
            <h1><?php echo htmlspecialchars($tentative['titre']); ?></h1>
            <p><i class="fas fa-book"></i> Cours: <?php echo htmlspecialchars($tentative['cours_titre']); ?></p>
            <p><i class="fas fa-clock"></i> Durée: <?php echo $tentative['duree_minutes']; ?> minutes</p>
        </div>
        
        <div class="quiz-content">
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill" style="width: 0%;"></div>
            </div>
            
            <div class="timer" id="timer">
                <i class="fas fa-hourglass-half"></i> Temps restant: <?php echo $tentative['duree_minutes']; ?>:00
            </div>
            
            <form id="quizForm">
                <input type="hidden" name="id_tentative" value="<?php echo $id_tentative; ?>">
                
                <?php foreach ($questions as $index => $question): ?>
                <div class="question-card" id="question-<?php echo $question['id_question']; ?>">
                    <div class="question-text">
                        Question <?php echo $index + 1; ?>: <?php echo htmlspecialchars($question['texte_question']); ?>
                        <span class="question-points">(<?php echo $question['points']; ?> points)</span>
                    </div>
                    
                    <?php $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']; ?>
                    <?php foreach ($question['reponses'] as $i => $reponse): ?>
                    <label class="answer-option" onclick="selectAnswer(this)">
                        <input type="radio" name="reponses[<?php echo $question['id_question']; ?>]" 
                               value="<?php echo $reponse['id_reponse']; ?>" required>
                        <span class="bubble"><?php echo $letters[$i] ?? ($i + 1); ?></span>
                        <span><?php echo htmlspecialchars($reponse['texte_reponse']); ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                
                <button type="submit" class="btn btn-submit">
                    <i class="fas fa-check"></i> Soumettre l'évaluation
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Timer
        let duration = <?php echo $tentative['duree_minutes']; ?> * 60;
        const timerEl = document.getElementById('timer');
        
        const timer = setInterval(() => {
            const minutes = Math.floor(duration / 60);
            const seconds = duration % 60;
            timerEl.innerHTML = '<i class="fas fa-hourglass-half"></i> Temps restant: ' + minutes + ':' + seconds.toString().padStart(2, '0');
            
            if (duration <= 0) {
                clearInterval(timer);
                alert('Temps écoulé ! L\'évaluation va être soumise automatiquement.');
                document.getElementById('quizForm').submit();
            }
            duration--;
        }, 1000);
        
        // Mise à jour de la barre de progression
        const totalQuestions = <?php echo count($questions); ?>;
        
        function selectAnswer(label) {
            const card = label.closest('.question-card');
            card.querySelectorAll('.answer-option').forEach(opt => opt.classList.remove('selected'));
            label.classList.add('selected');
            updateProgress();
        }
        
        function updateProgress() {
            const answered = document.querySelectorAll('input[type="radio"]:checked').length;
            const percent = (answered / totalQuestions) * 100;
            document.getElementById('progressFill').style.width = percent + '%';
        }
        
        // Ajout des listeners aux radios
        document.querySelectorAll('input[type="radio"]').forEach(input => {
            input.addEventListener('change', updateProgress);
        });
    </script>
    <?php endif; ?>
</body>
</html>
