<?php
/**
 * Script d'initialisation de la base de données
 * Ce script crée toutes les tables nécessaires pour le système éducatif
 */

require_once 'backend/bd.php';
require_once 'backend/schema.php';

echo "<!DOCTYPE html>\n";
echo "<html lang='fr'>\n";
echo "<head>\n";
echo "    <meta charset='UTF-8'>\n";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
echo "    <title>Initialisation de la base de données</title>\n";
echo "    <style>\n";
echo "        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }\n";
echo "        .success { color: #28a745; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        .error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        .info { color: #004085; background: #cce5ff; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        h1 { color: #001242; }\n";
echo "        .btn { display: inline-block; padding: 10px 20px; background: #004aad; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }\n";
echo "        .btn:hover { background: #001242; }\n";
echo "    </style>\n";
echo "</head>\n";
echo "<body>\n";
echo "    <h1>Initialisation de la base de données</h1>\n";

try {
    // Créer les tables
    $result = create_database_schema($pdo);
    
    if ($result['success']) {
        echo "<div class='success'>\n";
        echo "    <strong>✓ Succès!</strong> Toutes les tables ont été créées avec succès.\n";
        echo "</div>\n";
        
        echo "<div class='info'>\n";
        echo "    <strong>Tables créées:</strong>\n";
        echo "    <ul>\n";
        echo "        <li>users - Table des utilisateurs</li>\n";
        echo "        <li>etudiants - Table des étudiants</li>\n";
        echo "        <li>enseignants - Table des enseignants</li>\n";
        echo "        <li>cours - Table des cours</li>\n";
        echo "        <li>inscriptions - Table des inscriptions</li>\n";
        echo "        <li>quiz - Table des quiz</li>\n";
        echo "        <li>questions - Table des questions</li>\n";
        echo "        <li>reponses - Table des réponses</li>\n";
        echo "        <li>tentatives - Table des tentatives</li>\n";
        echo "        <li>resultats - Table des résultats</li>\n";
        echo "        <li>remember_me_tokens - Tokens de connexion automatique</li>\n";
        echo "        <li>login_attempts - Suivi des tentatives de connexion</li>\n";
        echo "        <li>password_resets - Réinitialisation de mot de passe</li>\n";
        echo "    </ul>\n";
        echo "</div>\n";
        
        // Créer un utilisateur admin par défaut
        echo "<div class='info'>\n";
        echo "    <strong>Création d'un utilisateur administrateur par défaut...</strong>\n";
        echo "</div>\n";
        
        // Vérifier si l'admin existe déjà
        $check_admin = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
        $check_admin->execute(['admin@marelle.com']);
        
        if (!$check_admin->fetch()) {
            $admin_password = password_hash('Admin123!', PASSWORD_DEFAULT);
            $insert_admin = $pdo->prepare("INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)");
            $insert_admin->execute(['Admin', 'Système', 'admin@marelle.com', $admin_password, 'ADMIN']);
            
            echo "<div class='success'>\n";
            echo "    <strong>✓ Utilisateur administrateur créé!</strong><br>\n";
            echo "    Email: <strong>admin@marelle.com</strong><br>\n";
            echo "    Mot de passe: <strong>Admin123!</strong><br>\n";
            echo "    <em>Veuillez changer ce mot de passe après la première connexion.</em>\n";
            echo "</div>\n";
        } else {
            echo "<div class='info'>\n";
            echo "    <strong>ℹ Un utilisateur administrateur existe déjà.</strong>\n";
            echo "</div>\n";
        }
        
        // Insérer les cours de langues par défaut
        echo "<div class='info'>\n";
        echo "    <strong>Insertion des cours de langues par défaut...</strong>\n";
        echo "</div>\n";
        
        $default_courses = [
            [
                'titre' => 'Anglais - Niveau Débutant',
                'description' => 'Apprenez les bases de l\'anglais : alphabet, prononciation, vocabulaire de base et phrases courantes. Idéal pour les débutants complets.'
            ],
            [
                'titre' => 'Anglais - Niveau Intermédiaire',
                'description' => 'Perfectionnez votre anglais avec des conversations avancées, grammaire complexe et vocabulaire professionnel.'
            ],
            [
                'titre' => 'Français - Niveau Débutant',
                'description' => 'Découvrez la langue française : prononciation, grammaire de base, vocabulaire essentiel et expressions courantes.'
            ],
            [
                'titre' => 'Français - Niveau Intermédiaire',
                'description' => 'Améliorez votre maîtrise du français avec des textes littéraires, discussions avancées et expressions idiomatiques.'
            ],
            [
                'titre' => 'Allemand - Niveau Débutant',
                'description' => 'Initiez-vous à l\'allemand : alphabet, prononciation, déclinaisons de base et vocabulaire quotidien.'
            ],
            [
                'titre' => 'Allemand - Niveau Intermédiaire',
                'description' => 'Approfondissez votre allemand avec des structures grammaticales complexes et du vocabulaire spécialisé.'
            ],
            [
                'titre' => 'Espagnol - Niveau Débutant',
                'description' => 'Commencez votre apprentissage de l\'espagnol : prononciation, grammaire de base et vocabulaire essentiel.'
            ],
            [
                'titre' => 'Espagnol - Niveau Intermédiaire',
                'description' => 'Perfectionnez votre espagnol avec des conversations fluides, littérature et culture hispanophone.'
            ],
            [
                'titre' => 'Chinois Mandarin - Niveau Débutant',
                'description' => 'Découvrez le chinois mandarin : tons, caractères de base, pinyin et expressions courantes.'
            ],
            [
                'titre' => 'Chinois Mandarin - Niveau Intermédiaire',
                'description' => 'Progressez en chinois avec des caractères complexes, conversations avancées et culture chinoise.'
            ]
        ];
        
        $courses_inserted = 0;
        foreach ($default_courses as $course) {
            // Vérifier si le cours existe déjà
            $check_course = $pdo->prepare("SELECT id_cours FROM cours WHERE titre = ?");
            $check_course->execute([$course['titre']]);
            
            if (!$check_course->fetch()) {
                $insert_course = $pdo->prepare("INSERT INTO cours (titre, description, id_enseignant, statut) VALUES (?, ?, NULL, 'ACTIF')");
                $insert_course->execute([$course['titre'], $course['description']]);
                $courses_inserted++;
            }
        }
        
        if ($courses_inserted > 0) {
            echo "<div class='success'>\n";
            echo "    <strong>✓ {$courses_inserted} cours de langues insérés avec succès!</strong><br>\n";
            echo "    Les cours suivants sont maintenant disponibles :<br>\n";
            echo "    <ul>\n";
            echo "        <li>Anglais (Débutant et Intermédiaire)</li>\n";
            echo "        <li>Français (Débutant et Intermédiaire)</li>\n";
            echo "        <li>Allemand (Débutant et Intermédiaire)</li>\n";
            echo "        <li>Espagnol (Débutant et Intermédiaire)</li>\n";
            echo "        <li>Chinois Mandarin (Débutant et Intermédiaire)</li>\n";
            echo "    </ul>\n";
            echo "</div>\n";
        } else {
            echo "<div class='info'>\n";
            echo "    <strong>ℹ Les cours de langues existent déjà dans la base de données.</strong>\n";
            echo "</div>\n";
        }
        
    } else {
        echo "<div class='error'>\n";
        echo "    <strong>✗ Erreurs lors de la création des tables:</strong>\n";
        echo "    <ul>\n";
        foreach ($result['errors'] as $error) {
            echo "        <li>" . htmlspecialchars($error) . "</li>\n";
        }
        echo "    </ul>\n";
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>\n";
    echo "    <strong>✗ Erreur:</strong> " . htmlspecialchars($e->getMessage()) . "\n";
    echo "</div>\n";
}

echo "    <a href='index.php' class='btn'>Retour à l'accueil</a>\n";
echo "    <a href='login_alt.php' class='btn'>Se connecter</a>\n";
echo "</body>\n";
echo "</html>\n";
?>
