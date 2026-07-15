<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Initialiser Auth avec PDO (requis pour certaines fonctionnalités)
Auth::init($pdo);

// Vérifier l'authentification et le rôle enseignant
Auth::requireRole('teacher');

$id_quiz = $_GET['quiz'] ?? 0;
$user_id = $_SESSION['user_id'];

// Récupérer les informations du quiz
$stmt = $pdo->prepare("SELECT q.*, c.titre as cours_titre, c.id_enseignant
                      FROM quiz q
                      JOIN cours c ON q.id_cours = c.id_cours
                      WHERE q.id_quiz = ?");
$stmt->execute([$id_quiz]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    die("Quiz non trouvé.");
}

// Vérifier que l'enseignant possède le cours
$stmt = $pdo->prepare("SELECT id_enseignant FROM enseignants WHERE id_user = ?");
$stmt->execute([$user_id]);
$enseignant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enseignant || $quiz['id_enseignant'] != $enseignant['id_enseignant']) {
    die("Accès refusé.");
}

// Récupérer les questions existantes
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id_quiz = ? ORDER BY id_question");
$stmt->execute([$id_quiz]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les réponses pour chaque question
foreach ($questions as &$question) {
    $stmt = $pdo->prepare("SELECT * FROM reponses WHERE id_question = ? ORDER BY id_reponse");
    $stmt->execute([$question['id_question']]);
    $question['reponses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement de l'ajout d'une question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_question') {
        $texte = $_POST['texte'] ?? '';
        $points = $_POST['points'] ?? 1;
        
        if (!empty($texte)) {
            $stmt = $pdo->prepare("INSERT INTO questions (id_quiz, texte, points) VALUES (?, ?, ?)");
            $stmt->execute([$id_quiz, $texte, $points]);
            $id_question = $pdo->lastInsertId();
            
            // Ajouter les réponses si présentes
            if (!empty($_POST['reponses'])) {
                foreach ($_POST['reponses'] as $index => $reponse) {
                    if (!empty($reponse['texte'])) {
                        $est_correct = (isset($_POST['correct_answer']) && $_POST['correct_answer'] == $index) ? 1 : 0;
                        $stmt = $pdo->prepare("INSERT INTO reponses (id_question, texte, est_correct) VALUES (?, ?, ?)");
                        $stmt->execute([$id_question, $reponse['texte'], $est_correct]);
                    }
                }
            }
            
            header("Location: manage_questions.php?quiz=$id_quiz");
            exit;
        }
    }
    
    if ($_POST['action'] === 'add_answer') {
        $id_question = $_POST['id_question'] ?? 0;
        $texte = $_POST['texte'] ?? '';
        $est_correct = isset($_POST['est_correct']) ? 1 : 0;
        
        if (!empty($texte) && $id_question > 0) {
            $stmt = $pdo->prepare("INSERT INTO reponses (id_question, texte, est_correct) VALUES (?, ?, ?)");
            $stmt->execute([$id_question, $texte, $est_correct]);
            
            header("Location: manage_questions.php?quiz=$id_quiz");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les questions - <?php echo htmlspecialchars($quiz['titre']); ?> - Educator</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .question-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .question-text {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        .points {
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        .answer-list {
            margin-top: 15px;
            padding-left: 20px;
        }
        .answer-item {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            background: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .answer-item.correct {
            background: #d4edda;
            border-left: 4px solid #28a745;
        }
        .correct-badge {
            color: #28a745;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="Tableau_de_bord_enseignat.php" class="back-link">← Retour au tableau de bord</a>
        
        <div class="header">
            <h1><?php echo htmlspecialchars($quiz['titre']); ?></h1>
            <p>Cours: <?php echo htmlspecialchars($quiz['cours_titre']); ?></p>
            <p>Nombre de questions: <?php echo count($questions); ?></p>
        </div>
        
        <!-- Formulaire pour ajouter une question -->
        <div class="question-card">
            <h3>Ajouter une nouvelle question</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_question">
                <div class="form-group">
                    <label for="texte">Question *</label>
                    <textarea id="texte" name="texte" rows="3" required placeholder="Entrez votre question..."></textarea>
                </div>
                <div class="form-group">
                    <label for="points">Points</label>
                    <input type="number" id="points" name="points" value="1" min="1" max="100">
                </div>
                <h4>Réponses</h4>
                <div id="reponses-container">
                    <div class="form-group">
                        <input type="radio" name="correct_answer" value="0" checked> 
                        <input type="text" name="reponses[0][texte]" placeholder="Réponse 1" required>
                    </div>
                    <div class="form-group">
                        <input type="radio" name="correct_answer" value="1"> 
                        <input type="text" name="reponses[1][texte]" placeholder="Réponse 2">
                    </div>
                    <div class="form-group">
                        <input type="radio" name="correct_answer" value="2"> 
                        <input type="text" name="reponses[2][texte]" placeholder="Réponse 3">
                    </div>
                    <div class="form-group">
                        <input type="radio" name="correct_answer" value="3"> 
                        <input type="text" name="reponses[3][texte]" placeholder="Réponse 4">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter la question</button>
            </form>
        </div>
        
        <!-- Liste des questions existantes -->
        <h2>Questions existantes</h2>
        <?php if (empty($questions)): ?>
        <p>Aucune question pour ce quiz.</p>
        <?php else: ?>
            <?php foreach ($questions as $index => $question): ?>
            <div class="question-card">
                <div class="question-header">
                    <span class="question-text">Question <?php echo $index + 1; ?>: <?php echo htmlspecialchars($question['texte']); ?></span>
                    <span class="points"><?php echo $question['points']; ?> pts</span>
                </div>
                
                <?php if (!empty($question['reponses'])): ?>
                <div class="answer-list">
                    <?php foreach ($question['reponses'] as $reponse): ?>
                    <div class="answer-item <?php echo $reponse['est_correct'] ? 'correct' : ''; ?>">
                        <span><?php echo htmlspecialchars($reponse['texte']); ?></span>
                        <?php if ($reponse['est_correct']): ?>
                        <span class="correct-badge">✓ Correcte</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Ajouter une réponse à cette question -->
                <form method="POST" style="margin-top: 15px;">
                    <input type="hidden" name="action" value="add_answer">
                    <input type="hidden" name="id_question" value="<?php echo $question['id_question']; ?>">
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="text" name="texte" placeholder="Ajouter une réponse..." required style="flex: 1;">
                        <label>
                            <input type="checkbox" name="est_correct" value="1"> Correcte
                        </label>
                        <button type="submit" class="btn btn-success">Ajouter</button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
