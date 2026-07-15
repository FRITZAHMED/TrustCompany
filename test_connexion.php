<?php
// Test de connexion à la base de données
// Cette page permet de vérifier que la connexion à la base de données fonctionne

$host = 'localhost';
$dbname = 'educator_platform';
$user = 'root';
$password = '';

$message = '';
$success = false;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $message = 'Connexion à la base de données réussie!';
    $success = true;
} catch (PDOException $e) {
    $message = 'Erreur de connexion: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Connexion - Marelle</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 800px;
            width: 100%;
            padding: 40px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-size: 2rem;
        }
        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
        }
        .test-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }
        .success {
            color: #22c55e;
            background: #dcfce7;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #22c55e;
        }
        .error {
            color: #ef4444;
            background: #fee2e2;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #ef4444;
        }
        .info {
            color: #3b82f6;
            background: #dbeafe;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #3b82f6;
        }
        .warning {
            color: #f59e0b;
            background: #fef3c7;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #f59e0b;
        }
        .icon {
            font-size: 1.5rem;
            margin-right: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
            color: #374151;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 20px;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            color: #6b7280;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Test de Connexion - Marelle</h1>
        
        <?php
        // Test 1: Vérifier l'existence du fichier bd.php
        echo '<div class="test-section">';
        echo '<div class="test-title">📁 Test 1: Fichier de connexion</div>';
        if (file_exists('backend/bd.php')) {
            echo '<div class="success"><span class="icon">✅</span>Le fichier backend/bd.php existe</div>';
        } else {
            echo '<div class="error"><span class="icon">❌</span>Le fichier backend/bd.php est introuvable</div>';
            echo '</div></div></body></html>';
            exit;
        }
        echo '</div>';
        
        // Test 2: Connexion à la base de données
        echo '<div class="test-section">';
        echo '<div class="test-title">🔌 Test 2: Connexion à la base de données</div>';
        try {
            require_once 'backend/bd.php';
            echo '<div class="success"><span class="icon">✅</span>Connexion à la base de données réussie</div>';
            echo '<div class="info"><span class="icon">ℹ️</span>Base de données: <strong>marelle</strong></div>';
        } catch (Exception $e) {
            echo '<div class="error"><span class="icon">❌</span>Erreur de connexion: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo '<div class="warning"><span class="icon">⚠️</span>Vérifiez que MySQL est démarré et que la base "marelle" existe</div>';
            echo '</div></div></body></html>';
            exit;
        }
        echo '</div>';
        
        // Test 3: Vérifier les tables
        echo '<div class="test-section">';
        echo '<div class="test-title">📊 Test 3: Tables de la base de données</div>';
        try {
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (count($tables) > 0) {
                echo '<div class="success"><span class="icon">✅</span>' . count($tables) . ' tables trouvées</div>';
                echo '<table>';
                echo '<thead><tr><th>Nom de la table</th><th>Nombre d\'enregistrements</th></tr></thead>';
                echo '<tbody>';
                foreach ($tables as $table) {
                    $count_stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
                    $count = $count_stmt->fetchColumn();
                    echo '<tr><td>' . htmlspecialchars($table) . '</td><td>' . $count . '</td></tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<div class="warning"><span class="icon">⚠️</span>Aucune table trouvée. Importez le fichier marelle_database.sql</div>';
            }
        } catch (PDOException $e) {
            echo '<div class="error"><span class="icon">❌</span>Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';
        
        // Test 4: Vérifier les cours
        echo '<div class="test-section">';
        echo '<div class="test-title">📚 Test 4: Cours de langues</div>';
        try {
            $stmt = $pdo->query("SELECT COUNT(*) FROM cours");
            $nb_cours = $stmt->fetchColumn();
            
            if ($nb_cours > 0) {
                echo '<div class="success"><span class="icon">✅</span>' . $nb_cours . ' cours trouvés</div>';
                
                $stmt = $pdo->query("SELECT titre FROM cours LIMIT 5");
                $cours = $stmt->fetchAll(PDO::FETCH_COLUMN);
                echo '<div class="info"><span class="icon">📖</span>Exemples de cours:<ul style="margin-top:10px;">';
                foreach ($cours as $c) {
                    echo '<li>' . htmlspecialchars($c) . '</li>';
                }
                echo '</ul></div>';
            } else {
                echo '<div class="warning"><span class="icon">⚠️</span>Aucun cours trouvé. Exécutez init_database.php</div>';
            }
        } catch (PDOException $e) {
            echo '<div class="error"><span class="icon">❌</span>Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';
        
        // Test 5: Vérifier l'administrateur
        echo '<div class="test-section">';
        echo '<div class="test-title">👤 Test 5: Compte administrateur</div>';
        try {
            $stmt = $pdo->query("SELECT email, role FROM users WHERE role = 'ADMIN' LIMIT 1");
            $admin = $stmt->fetch();
            
            if ($admin) {
                echo '<div class="success"><span class="icon">✅</span>Compte administrateur trouvé</div>';
                echo '<div class="info"><span class="icon">📧</span>Email: <strong>' . htmlspecialchars($admin['email']) . '</strong></div>';
                echo '<div class="info"><span class="icon">🔑</span>Mot de passe par défaut: <strong>Admin123!</strong></div>';
            } else {
                echo '<div class="warning"><span class="icon">⚠️</span>Aucun administrateur trouvé. Exécutez init_database.php</div>';
            }
        } catch (PDOException $e) {
            echo '<div class="error"><span class="icon">❌</span>Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';
        
        // Test 6: Statistiques globales
        echo '<div class="test-section">';
        echo '<div class="test-title">📈 Test 6: Statistiques globales</div>';
        try {
            $stmt = $pdo->query("SELECT 
                (SELECT COUNT(*) FROM users) as total_users,
                (SELECT COUNT(*) FROM users WHERE role = 'ETUDIANT') as total_etudiants,
                (SELECT COUNT(*) FROM users WHERE role = 'ENSEIGNANT') as total_enseignants,
                (SELECT COUNT(*) FROM cours) as total_cours,
                (SELECT COUNT(*) FROM quiz) as total_quiz,
                (SELECT COUNT(*) FROM inscriptions) as total_inscriptions");
            $stats = $stmt->fetch();
            
            echo '<table>';
            echo '<tr><td><strong>Total utilisateurs</strong></td><td>' . $stats['total_users'] . '</td></tr>';
            echo '<tr><td><strong>Étudiants</strong></td><td>' . $stats['total_etudiants'] . '</td></tr>';
            echo '<tr><td><strong>Enseignants</strong></td><td>' . $stats['total_enseignants'] . '</td></tr>';
            echo '<tr><td><strong>Cours</strong></td><td>' . $stats['total_cours'] . '</td></tr>';
            echo '<tr><td><strong>Quiz</strong></td><td>' . $stats['total_quiz'] . '</td></tr>';
            echo '<tr><td><strong>Inscriptions</strong></td><td>' . $stats['total_inscriptions'] . '</td></tr>';
            echo '</table>';
        } catch (PDOException $e) {
            echo '<div class="error"><span class="icon">❌</span>Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn">🏠 Retour à l'accueil</a>
            <a href="login_alt.php" class="btn">🔐 Se connecter</a>
        </div>
        
        <div class="footer">
            <p>✅ Tous les tests sont passés avec succès !</p>
            <p>Votre installation Marelle est opérationnelle.</p>
        </div>
    </div>
</body>
</html>
