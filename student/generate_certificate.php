<?php
/**
 * Generation de certificat etudiant
 * Permet a l'administrateur de generer et imprimer des certificats pour les etudiants
 */

require_once __DIR__ . '/../includes/bootstrap.php';

Auth::init($pdo);
Auth::requireRole('admin');

$message = '';
$message_type = '';
$show_certificate = false;
$etudiant = null;
$cours = [];
$quiz_count = 0;
$note_moyenne = 0;
$date_debut = date('Y-m-d');
$date_fin = date('Y-m-d');
$duree_jours = 1;

// Traitement de la generation de certificat via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_certificat'])) {
    $id_etudiant = intval($_POST['id_etudiant']);
    
    if ($id_etudiant > 0) {
        try {
            // Recuperer les informations de l'etudiant
            $stmt = $pdo->prepare("
                SELECT u.nom, u.prenom, u.email, u.date_creation, u.date_naissance, 
                       e.matricule, e.niveau, e.filiere, e.id_etudiant
                FROM users u
                JOIN etudiants e ON u.id_user = e.id_user
                WHERE e.id_etudiant = ?
            ");
            $stmt->execute([$id_etudiant]);
            $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($etudiant) {
                // Recuperer les cours completes par l'etudiant avec dates
                $stmt = $pdo->prepare("
                    SELECT c.titre, i.date_inscription
                    FROM inscriptions i
                    JOIN cours c ON i.id_cours = c.id_cours
                    WHERE i.id_etudiant = ?
                    ORDER BY i.date_inscription ASC
                ");
                $stmt->execute([$id_etudiant]);
                $cours = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Recuperer la date de debut (premiere inscription)
                $date_debut = !empty($cours) ? $cours[0]['date_inscription'] : $etudiant['date_creation'];
                
                // Recuperer la date de fin (derniere activite)
                $stmt = $pdo->prepare("
                    SELECT MAX(date_fin) as last_activity 
                    FROM tentatives 
                    WHERE id_etudiant = ? AND date_fin IS NOT NULL
                ");
                $stmt->execute([$id_etudiant]);
                $last_activity = $stmt->fetch(PDO::FETCH_ASSOC);
                $date_fin = $last_activity['last_activity'] ?? $date_debut;
                
                // Calculer la duree totale en jours
                $duree_jours = 0;
                if ($date_debut && $date_fin) {
                    $duree_jours = (strtotime($date_fin) - strtotime($date_debut)) / (60 * 60 * 24);
                    $duree_jours = max(1, round($duree_jours));
                }
                
                // Recuperer les quiz completes
                $stmt = $pdo->prepare("
                    SELECT COUNT(DISTINCT t.id_tentative) as total_quiz
                    FROM tentatives t
                    WHERE t.id_etudiant = ?
                ");
                $stmt->execute([$id_etudiant]);
                $quiz_count = $stmt->fetch(PDO::FETCH_ASSOC)['total_quiz'];
                
                // Recuperer la moyenne des notes
                $stmt = $pdo->prepare("
                    SELECT AVG(r.note) as moyenne_note
                    FROM resultats r
                    JOIN tentatives t ON r.id_tentative = t.id_tentative
                    WHERE t.id_etudiant = ?
                ");
                $stmt->execute([$id_etudiant]);
                $moyenne = $stmt->fetch(PDO::FETCH_ASSOC);
                $note_moyenne = $moyenne['moyenne_note'] ?? 0;
                
                $show_certificate = true;
            } else {
                $message = "Etudiant non trouve.";
                $message_type = 'error';
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de la generation du certificat: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Traitement de la generation via URL (student ID from admin table)
if (isset($_GET['student']) && is_numeric($_GET['student'])) {
    $id_user = intval($_GET['student']);
    
    try {
        $stmt = $pdo->prepare("
            SELECT u.nom, u.prenom, u.email, u.date_creation, u.date_naissance, 
                   e.matricule, e.niveau, e.filiere, e.id_etudiant
            FROM users u
            JOIN etudiants e ON u.id_user = e.id_user
            WHERE e.id_user = ?
        ");
        $stmt->execute([$id_user]);
        $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($etudiant) {
            $id_etudiant = $etudiant['id_etudiant'];
            
            // Recuperer les cours
            $stmt = $pdo->prepare("
                SELECT c.titre, i.date_inscription
                FROM inscriptions i
                JOIN cours c ON i.id_cours = c.id_cours
                WHERE i.id_etudiant = ?
                ORDER BY i.date_inscription ASC
            ");
            $stmt->execute([$id_etudiant]);
            $cours = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Recuperer la date de debut (premiere inscription)
            $date_debut = !empty($cours) ? $cours[0]['date_inscription'] : $etudiant['date_creation'];
            
            // Recuperer la date de fin (derniere activite)
            $stmt = $pdo->prepare("
                SELECT MAX(date_fin) as last_activity 
                FROM tentatives 
                WHERE id_etudiant = ? AND date_fin IS NOT NULL
            ");
            $stmt->execute([$id_etudiant]);
            $last_activity = $stmt->fetch(PDO::FETCH_ASSOC);
            $date_fin = $last_activity['last_activity'] ?? $date_debut;
            
            // Calculer la duree totale en jours
            $duree_jours = 0;
            if ($date_debut && $date_fin) {
                $duree_jours = (strtotime($date_fin) - strtotime($date_debut)) / (60 * 60 * 24);
                $duree_jours = max(1, round($duree_jours));
            }
            
            // Recuperer les quiz
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT t.id_tentative) as total_quiz
                FROM tentatives t
                WHERE t.id_etudiant = ?
            ");
            $stmt->execute([$id_etudiant]);
            $quiz_count = $stmt->fetch(PDO::FETCH_ASSOC)['total_quiz'];
            
            // Recuperer la moyenne des notes
            $stmt = $pdo->prepare("
                SELECT AVG(r.note) as moyenne_note
                FROM resultats r
                JOIN tentatives t ON r.id_tentative = t.id_tentative
                WHERE t.id_etudiant = ?
            ");
            $stmt->execute([$id_etudiant]);
            $moyenne = $stmt->fetch(PDO::FETCH_ASSOC);
            $note_moyenne = $moyenne['moyenne_note'] ?? 0;
            
            $show_certificate = true;
        }
    } catch (PDOException $e) {
        $message = "Erreur: " . $e->getMessage();
        $message_type = 'error';
    }
}

// Recuperer la liste des etudiants pour le select
try {
    $stmt = $pdo->query("
        SELECT e.id_etudiant, u.nom, u.prenom, u.email, e.matricule, e.niveau, e.filiere
        FROM etudiants e
        JOIN users u ON e.id_user = u.id_user
        ORDER BY u.nom, u.prenom
    ");
    $etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $etudiants = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generer Certificat - Marelle</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/modern.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1A2B6D;
            --secondary: #FF8C58;
            --accent: #FF6B7E;
            --gradient: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%);
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray: #6c757d;
            --light-gray: #e9ecef;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fb;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .page-header {
            background: var(--gradient-primary);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            margin: 0;
            font-size: 28px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        select, input {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--light-gray);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        select:focus, input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 43, 109, 0.1);
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--gradient);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 107, 126, 0.4);
        }
        
        .btn-secondary {
            background: var(--gray);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn-back {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 10px 20px;
        }
        
        .btn-back:hover {
            background: var(--primary);
            color: white;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        /* Certificate Styles */
        .certificate {
            background: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 100%);
            color: white;
            padding: 50px;
            border-radius: 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
            margin-top: 20px;
            display: none;
            box-shadow: 0 10px 40px rgba(26, 43, 109, 0.3);
        }
        
        .certificate.visible {
            display: block;
        }
        
        .certificate::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDQwIDQwIj48ZyBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxwYXRoIGQ9Ik0wIDQwTDQwIDBIMjBMMCAyME00MCA0MFYyMEwwIDQwIiBmaWxsPSJub25lIiBzdHJva2U9InJnYmEoMjU1LDI1NSwyNTUsMC4xKSIgc3Ryb2tlLXdpZHRoPSIxIi8+PC9nPjwvc3ZnPg==');
            opacity: 0.15;
        }
        
        .certificate-content {
            position: relative;
            z-index: 1;
        }
        
        .certificate-header {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 10px;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-transform: uppercase;
            letter-spacing: 5px;
        }
        
        .certificate-subtitle {
            font-size: 20px;
            margin-bottom: 30px;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .certificate-name {
            font-size: 40px;
            font-weight: 700;
            margin: 25px 0;
            color: #fff;
            border-bottom: 3px solid var(--secondary);
            display: inline-block;
            padding-bottom: 15px;
        }
        
        .certificate-text {
            font-size: 18px;
            line-height: 1.8;
            margin: 25px 0;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .certificate-details {
            background: rgba(255, 255, 255, 0.1);
            padding: 25px;
            border-radius: 15px;
            margin: 25px 0;
            text-align: left;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .certificate-details p {
            margin: 12px 0;
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
        }
        
        .certificate-details strong {
            color: var(--secondary);
        }
        
        .certificate-courses {
            margin: 25px 0;
            text-align: left;
        }
        
        .certificate-courses h4 {
            color: var(--secondary);
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .certificate-courses ul {
            list-style: none;
            padding: 0;
        }
        
        .certificate-courses li {
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.85);
            font-size: 15px;
        }
        
        .certificate-footer {
            margin-top: 40px;
            padding-top: 25px;
            border-top: 2px solid rgba(255, 255, 255, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .certificate-seal {
            width: 100px;
            height: 100px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            box-shadow: 0 4px 20px rgba(255, 107, 126, 0.4);
        }
        
        .print-btn {
            background: var(--success);
            color: white;
            padding: 15px 35px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 25px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
        }
        
        .print-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }
        
        @media print {
            body * {
                visibility: hidden;
            }
            .certificate, .certificate * {
                visibility: visible;
            }
            .certificate {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .print-btn {
                display: none;
            }
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .back-link:hover {
            transform: translateX(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-decoration: none;
            color: var(--secondary);
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="Tableau_de_bord_administrateur_v2.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-certificate"></i> Generer Certificat</h1>
            <p>Creer et imprimer des certificats pour les etudiants</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire de selection de l'etudiant -->
        <div class="card" <?php echo isset($show_certificate) ? 'style="display:none"' : ''; ?>>
            <h2><i class="fas fa-user-graduate"></i> Selectionner un etudiant</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="id_etudiant">Etudiant:</label>
                    <select name="id_etudiant" id="id_etudiant" required>
                        <option value="">-- Selectionnez un etudiant --</option>
                        <?php foreach ($etudiants as $etud): ?>
                            <option value="<?php echo $etud['id_etudiant']; ?>">
                                <?php echo htmlspecialchars($etud['prenom'] . ' ' . $etud['nom'] . ' - ' . $etud['matricule']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" name="generate_certificat" class="btn btn-primary">
                    <i class="fas fa-certificate"></i> Generer le certificat
                </button>
            </form>
        </div>
        
        <!-- Certificate Display -->
        <?php if (isset($show_certificate) && $show_certificate && isset($etudiant)): ?>
        <div class="certificate visible" id="certificate">
            <div class="certificate-content">
                <div class="certificate-header">Certificat de Formation</div>
                <div class="certificate-subtitle">Plateforme Marelle - Centre de Formation</div>
                
                <div class="certificate-text">
                    Ce certifie que
                </div>
                
                <div class="certificate-name">
                    <?php echo htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']); ?>
                </div>
                
                <div class="certificate-text">
                    a suivi avec succes la formation
                </div>
                
                <div class="certificate-details">
                    <p><strong>Formation:</strong> <?php echo !empty($cours) ? htmlspecialchars($cours[0]['titre']) : 'Formation complète'; ?></p>
                    <p><strong>Matricule:</strong> <?php echo htmlspecialchars($etudiant['matricule'] ?? 'Non spécifié'); ?></p>
                    <p><strong>Date de naissance:</strong> <?php echo !empty($etudiant['date_naissance']) ? date('d/m/Y', strtotime($etudiant['date_naissance'])) : 'Non spécifiée'; ?></p>
                    <p><strong>Niveau atteint:</strong> <?php echo htmlspecialchars($etudiant['niveau'] ?? 'Non spécifié'); ?></p>
                    <p><strong>Filière:</strong> <?php echo htmlspecialchars($etudiant['filiere'] ?? 'Non spécifiée'); ?></p>
                    <p><strong>Date de début:</strong> <?php echo date('d/m/Y', strtotime($date_debut)); ?></p>
                    <p><strong>Date de fin:</strong> <?php echo date('d/m/Y', strtotime($date_fin)); ?></p>
                    <p><strong>Durée totale:</strong> <?php echo intval($duree_jours); ?> jour(s)</p>
                    <p><strong>Note moyenne:</strong> <?php echo number_format($note_moyenne, 2); ?>/20</p>
                </div>
                
                <?php if (!empty($cours)): ?>
                <div class="certificate-courses">
                    <h4><i class="fas fa-book"></i> Cours suivis (<?php echo count($cours); ?>)</h4>
                    <ul>
                        <?php foreach ($cours as $c): ?>
                            <li><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($c['titre']); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="certificate-text">
                    <strong>Nombre de quiz completes:</strong> <?php echo intval($quiz_count); ?>
                </div>
                
                <div class="certificate-footer">
                    <div>
                        <p style="margin: 0; color: #aaa; font-size: 14px;">Date de generation</p>
                        <p style="margin: 5px 0; font-weight: bold;"><?php echo date('d/m/Y'); ?></p>
                    </div>
                    <div class="certificate-seal">
                        <div>
                            <div>Marelle</div>
                            <div>Certifie</div>
                        </div>
                    </div>
                    <div>
                        <p style="margin: 0; color: #aaa; font-size: 14px;">Signature</p>
                        <p style="margin: 5px 0; font-weight: bold;">Administration</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div style="text-align: center;">
            <button onclick="window.print(); setTimeout(function(){ window.location.href='Tableau_de_bord_administrateur_v2.php'; }, 1000);" class="print-btn">
                <i class="fas fa-print"></i> Imprimer le certificat
            </button>
            
            <a href="Tableau_de_bord_administrateur_v2.php" class="btn btn-secondary" style="margin-left: 10px;">
                <i class="fas fa-times"></i> Retour sans-imprimer
            </a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
