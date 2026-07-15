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

// Seul l'admin et les enseignants peuvent ajouter des quiz
if (!in_array($user_role, ['admin', 'teacher'])) {
    die('Accès refusé. Vous devez être administrateur ou enseignant.');
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID enseignant
$id_enseignant = null;
if ($user_role === 'teacher') {
    $stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
    $stmt->execute([$user_id]);
    $enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
    $id_enseignant = $enseignant ? $enseignant['id_enseignant'] : null;
}

// Récupérer les cours de l'enseignant (ou tous les cours pour l'admin)
if ($user_role === 'admin') {
    $stmt = $pdo->query("SELECT * FROM cours ORDER BY titre ASC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE id_enseignant = ? OR id_enseignant IS NULL ORDER BY titre ASC");
    $stmt->execute([$id_enseignant]);
}
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Message de succès ou d'erreur
$message = '';
$error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_quiz') {
    $titre = isset($_POST['titre']) ? trim($_POST['titre']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $id_cours = isset($_POST['id_cours']) ? intval($_POST['id_cours']) : 0;
    $duree_minutes = isset($_POST['duree_minutes']) ? intval($_POST['duree_minutes']) : 30;
    $date_debut = isset($_POST['date_debut']) ? $_POST['date_debut'] : date('Y-m-d H:i:s');
    $date_fin = isset($_POST['date_fin']) ? $_POST['date_fin'] : date('Y-m-d H:i:s', strtotime('+7 days'));
    $questions = isset($_POST['questions']) ? $_POST['questions'] : [];
    
    if (empty($titre)) {
        $error = 'Le titre du quiz est requis.';
    } elseif (empty($id_cours)) {
        $error = 'Veuillez sélectionner un cours.';
    } elseif (empty($questions)) {
        $error = 'Veuillez ajouter au moins une question.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Créer le quiz
            $stmt = $pdo->prepare("INSERT INTO quiz (titre, description, id_cours, duree_minutes, date_debut, date_fin) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titre, $description, $id_cours, $duree_minutes, $date_debut, $date_fin]);
            $id_quiz = $pdo->lastInsertId();
            
            // Créer les paramètres par défaut
            $stmt = $pdo->prepare("INSERT INTO quiz_settings (id_quiz, melanger_questions, melanger_reponses, afficher_score, feedback_immediat, tentatives_max) 
                                  VALUES (?, 0, 0, 1, 1, 3)");
            $stmt->execute([$id_quiz]);
            
            // Ajouter les questions et réponses
            $has_valid_question = false;
            foreach ($questions as $question) {
                $texte_question = isset($question['texte']) ? trim($question['texte']) : '';
                $points = isset($question['points']) ? intval($question['points']) : 1;
                $reponses = isset($question['reponses']) ? $question['reponses'] : [];
                
                if (!empty($texte_question) && !empty($reponses)) {
                    // Vérifier qu'il y a au moins une réponse correcte
                    $has_correct = false;
                    foreach ($reponses as $rep) {
                        if (isset($rep['est_correct']) && $rep['est_correct'] == 1) {
                            $has_correct = true;
                            break;
                        }
                    }
                    
                    if ($has_correct) {
                        $has_valid_question = true;
                        $stmt = $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, 'QCM', ?)");
                        $stmt->execute([$id_quiz, $texte_question, $points]);
                        $id_question = $pdo->lastInsertId();
                        
                        // Ajouter les réponses
                        foreach ($reponses as $reponse) {
                            $texte_reponse = isset($reponse['texte']) ? trim($reponse['texte']) : '';
                            $est_correct = isset($reponse['est_correct']) ? 1 : 0;
                            
                            if (!empty($texte_reponse)) {
                                $stmt = $pdo->prepare("INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES (?, ?, ?)");
                                $stmt->execute([$id_question, $texte_reponse, $est_correct]);
                            }
                        }
                    }
                }
            }
            
            if (!$has_valid_question) {
                throw new Exception("Veuillez ajouter au moins une question avec une réponse correcte.");
            }
            
            $pdo->commit();
            $message = 'Quiz créé avec succès! Vous pouvez maintenant ajouter d\'autres questions ou modifier ce quiz.';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Erreur lors de la création du quiz: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une évaluation - Marelle</title>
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
            max-width: 1000px;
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
            min-height: 80px;
            resize: vertical;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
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
        .btn-danger {
            background: #dc3545;
            padding: 8px 15px;
            font-size: 14px;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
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
        
        /* Questions Section */
        .questions-container {
            margin-top: 30px;
            border-top: 2px solid #e8e8e8;
            padding-top: 30px;
        }
        .question-block {
            background: #f8f9fa;
            border: 2px solid #e8e8e8;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            position: relative;
        }
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .question-number {
            background: #1A2B6D;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }
        .question-title {
            flex: 1;
            margin-left: 15px;
        }
        .question-title input {
            font-weight: 600;
            font-size: 16px;
        }
        .answer-list {
            margin-top: 15px;
            padding-left: 20px;
        }
        .answer-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            background: white;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
        }
        .answer-item.correct {
            border-color: #28a745;
            background: #d4edda;
        }
        .answer-item input[type="text"] {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        .answer-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .correct-label {
            font-size: 12px;
            color: #28a745;
            font-weight: 600;
            white-space: nowrap;
        }
        .points-input {
            width: 70px !important;
            text-align: center;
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
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d7ff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            color: #004085;
        }
        .info-box i {
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="<?php echo in_array($user_role, ['admin']) ? 'Tableau_de_bord_administrateur.php' : 'Tableau_de_bord_enseignat.php'; ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
        
        <div class="header">
            <h1><i class="fas fa-clipboard-check"></i> Créer une évaluation</h1>
            <p>Créez un quiz avec questions et réponses pour vos étudiants</p>
            <div class="quick-links">
                <a href="ajouter_quiz.php"><i class="fas fa-plus"></i> Nouveau quiz</a>
                <a href="ajouter_cours.php"><i class="fas fa-book"></i> Nouveau cours</a>
            </div>
        </div>
        
        <div class="content">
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
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <strong>Comment créer une évaluation:</strong> Remplissez les informations du quiz, puis ajoutez vos questions. Pour chaque question, ajoutez des réponses et cochez celle(s) qui est(sont) correcte(s). Les étudiants seront notés automatiquement.
            </div>
            
            <form method="POST" id="quizForm">
                <input type="hidden" name="action" value="create_quiz">
                
                <!-- Quiz Info -->
                <h3 style="color: #1A2B6D; margin-bottom: 20px;"><i class="fas fa-info-circle"></i> Informations du quiz</h3>
                
                <div class="form-group">
                    <label for="titre">Titre du quiz *</label>
                    <input type="text" id="titre" name="titre" required placeholder="ex: Quiz - Chapitre 1: Les bases">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Décrivez ce que ce quiz couvre..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="id_cours">Cours *</label>
                        <select id="id_cours" name="id_cours" required>
                            <option value="">-- Sélectionner un cours --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id_cours']; ?>">
                                    <?php echo htmlspecialchars($course['titre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duree_minutes">Durée (minutes)</label>
                        <input type="number" id="duree_minutes" name="duree_minutes" value="30" min="5" max="180">
                    </div>
                </div>
                
                <div class="form-row-3">
                    <div class="form-group">
                        <label for="date_debut">Date de début</label>
                        <input type="datetime-local" id="date_debut" name="date_debut" value="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_fin">Date de fin</label>
                        <input type="datetime-local" id="date_fin" name="date_fin" value="<?php echo date('Y-m-d\TH:i', strtotime('+7 days')); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div style="padding-top: 10px; color: #666; font-size: 14px;">
                            <i class="fas fa-clock"></i> Les étudiants peuvent passer le quiz entre ces dates
                        </div>
                    </div>
                </div>
                
                <!-- Questions -->
                <div class="questions-container">
                    <h3 style="color: #1A2B6D; margin-bottom: 20px;">
                        <i class="fas fa-question-circle"></i> Questions et réponses
                    </h3>
                    
                    <div id="questions-wrapper">
                        <!-- Questions will be added here dynamically -->
                    </div>
                    
                    <button type="button" class="btn btn-secondary" onclick="addQuestion()">
                        <i class="fas fa-plus"></i> Ajouter une question
                    </button>
                </div>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #e8e8e8;">
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Créer le quiz
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let questionCount = 0;
        
        function addQuestion() {
            questionCount++;
            const wrapper = document.getElementById('questions-wrapper');
            
            const questionHTML = `
                <div class="question-block" id="question-${questionCount}">
                    <div class="question-header">
                        <div class="question-number">${questionCount}</div>
                        <div class="question-title" style="flex: 1; margin-left: 15px;">
                            <input type="text" name="questions[${questionCount}][texte]" placeholder="Tapez votre question ici..." required>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-left: 15px;">
                            <label style="font-size: 14px; color: #666;">Points:</label>
                            <input type="number" name="questions[${questionCount}][points]" value="1" min="1" max="10" class="points-input" style="width: 60px; padding: 8px;">
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeQuestion(${questionCount})" style="margin-left: 10px;">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    
                    <div class="answer-list" id="answers-${questionCount}">
                        <!-- Answers will be added here -->
                    </div>
                    
                    <button type="button" class="btn btn-success btn-sm" onclick="addAnswer(${questionCount})" style="margin-top: 10px;">
                        <i class="fas fa-plus"></i> Ajouter une réponse
                    </button>
                </div>
            `;
            
            wrapper.insertAdjacentHTML('beforeend', questionHTML);
            
            // Add 2 default answers
            addAnswer(questionCount);
            addAnswer(questionCount);
        }
        
        function addAnswer(questionNum) {
            const answersWrapper = document.getElementById(`answers-${questionNum}`);
            const answerCount = answersWrapper.children.length + 1;
            
            const answerHTML = `
                <div class="answer-item" id="answer-${questionNum}-${answerCount}">
                    <input type="checkbox" name="questions[${questionNum}][reponses][${answerCount}][est_correct]" value="1" title="Cocher si cette réponse est correcte">
                    <input type="text" name="questions[${questionNum}][reponses][${answerCount}][texte]" placeholder="Texte de la réponse" required>
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeAnswer(${questionNum}, ${answerCount})" style="padding: 5px 10px;">
                        <i class="fas fa-times"></i>
                    </button>
                    <span class="correct-label"><i class="fas fa-check"></i> Correcte</span>
                </div>
            `;
            
            answersWrapper.insertAdjacentHTML('beforeend', answerHTML);
            
            // Add event listener for checkbox styling
            const checkbox = answersWrapper.lastElementChild.querySelector('input[type="checkbox"]');
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    this.parentElement.classList.add('correct');
                } else {
                    this.parentElement.classList.remove('correct');
                }
            });
        }
        
        function removeQuestion(questionNum) {
            const question = document.getElementById(`question-${questionNum}`);
            if (question) {
                question.remove();
                updateQuestionNumbers();
            }
        }
        
        function removeAnswer(questionNum, answerNum) {
            const answer = document.getElementById(`answer-${questionNum}-${answerNum}`);
            if (answer) {
                answer.remove();
            }
        }
        
        function updateQuestionNumbers() {
            const questions = document.querySelectorAll('.question-block');
            questions.forEach((q, index) => {
                const num = index + 1;
                q.id = `question-${num}`;
                q.querySelector('.question-number').textContent = num;
                
                // Update input names
                q.querySelectorAll('input[name^="questions["]').forEach(input => {
                    const oldName = input.name;
                    const newName = oldName.replace(/questions\[\d+\]/, `questions[${num}]`);
                    input.name = newName;
                });
                
                // Update answer list ID
                const answerList = q.querySelector('.answer-list');
                answerList.id = `answers-${num}`;
                
                // Update answer IDs
                const answers = answerList.querySelectorAll('.answer-item');
                answers.forEach((a, aIndex) => {
                    a.id = `answer-${num}-${aIndex + 1}`;
                });
                
                // Update remove button
                q.querySelector('.btn-danger').onclick = function() { removeQuestion(num); };
                q.querySelector('.btn-success').onclick = function() { addAnswer(num); };
            });
            questionCount = questions.length;
        }
        
        // Add initial question
        document.addEventListener('DOMContentLoaded', function() {
            addQuestion();
        });
        
        // Form validation
        document.getElementById('quizForm').addEventListener('submit', function(e) {
            const questions = document.querySelectorAll('.question-block');
            if (questions.length === 0) {
                e.preventDefault();
                alert('Veuillez ajouter au moins une question.');
                return;
            }
            
            let hasValidQuestion = false;
            questions.forEach(q => {
                const answers = q.querySelectorAll('.answer-item input[type="checkbox"]:checked');
                if (answers.length > 0) {
                    hasValidQuestion = true;
                }
            });
            
            if (!hasValidQuestion) {
                e.preventDefault();
                alert('Veuillez cocher au moins une réponse correcte par question.');
            }
        });
    </script>
</body>
</html>
