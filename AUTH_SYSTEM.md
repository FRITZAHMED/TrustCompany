<?php
/**
 * Résumé du système d'authentification
 * 
 * ARCHITECTURE :
 * ==============
 * 1. Base de données : table `users` (id, name, email, mot_passe, role)
 * 2. Rôles disponibles : student, teacher, admin
 * 3. Session PHP : stocke user_id, user_name, user_email, role
 * 
 * FLUX D'AUTHENTIFICATION :
 * =========================
 * 
 * INSCRIPTION :
 *   1. Utilisateur remplit le formulaire (register.php)
 *   2. POST -> backend/register_handler.php
 *   3. Validation email/données
 *   4. Hash du mot de passe (password_hash)
 *   5. Insertion en DB
 *   6. Création session
 *   7. Redirection vers dashboard du rôle
 * 
 * CONNEXION :
 *   1. Utilisateur remplit email/password (login_alt.php)
 *   2. POST -> backend/login_handler.php
 *   3. Récupération utilisateur de la DB par email
 *   4. Vérification mot de passe (password_verify)
 *   5. Création session
 *   6. Redirection vers dashboard du rôle
 * 
 * DÉCONNEXION :
 *   1. Utilisateur clique "Déconnexion"
 *   2. POST -> logout.php
 *   3. Destruction session et cookie
 *   4. Redirection vers index.html
 * 
 * DASHBOARDS (PROTECTION) :
 * ==========================
 * - admin.php       : accessible uniquement aux admins (rôle = 'admin')
 * - prof.php        : accessible uniquement aux professeurs (rôle = 'teacher')
 * - etudiant.php    : accessible uniquement aux étudiants (rôle = 'student')
 * 
 * Si un utilisateur accède à un dashboard qui n'est pas le sien, il est redirigé
 * vers son propre dashboard.
 * 
 * UTILISATEURS DE TEST :
 * =====================
 * Pour créer les utilisateurs de test, exécutez :
 *   http://localhost/Marelle/backend/generate_test_users.php
 * 
 * Cela va générer :
 *   - Étudiant : student@test.fr / password123 -> etudiant.php
 *   - Professeur : prof@test.fr / password123 -> prof.php
 *   - Admin : admin@test.fr / password123 -> admin.php
 * 
 * SÉCURITÉ :
 * ==========
 * ✓ Mots de passe hashés avec PASSWORD_DEFAULT (bcrypt)
 * ✓ Utilisation de prepared statements (PDO)
 * ✓ Validation des emails (filter_var)
 * ✓ Vérification de rôle côté serveur
 * ✓ Session timeout (configurable)
 * ✓ Destruction propre de session à la déconnexion
 * 
 * FICHIERS IMPORTANTS :
 * ====================
 * Handlers :
 *   - backend/login_handler.php : traitement connexion
 *   - backend/register_handler.php : traitement inscription
 *   - backend/logout.php (root) : traitement déconnexion
 *   - backend/bd.php : connexion DB (PDO)
 *   - backend/generate_test_users.php : création utilisateurs test
 * 
 * Pages :
 *   - index.php : accueil (redirect auto si connecté)
 *   - login_alt.php : formulaire connexion
 *   - register.php : formulaire inscription
 *   - admin.php : dashboard admin (rôle admin)
 *   - prof.php : dashboard professeur (rôle teacher)
 *   - etudiant.php : dashboard étudiant (rôle student)
 * 
 * SQL :
 *   - backend/create_users_table.sql : création table
 *   - backend/seed_users.sql : données test (manuel)
 * 
 * SETUP RAPIDE :
 * ==============
 * 1. Assurez-vous que la BD 'system_educator' existe
 * 2. Les identifiants BD sont configurés dans backend/bd.php
 * 3. Exécutez backend/generate_test_users.php pour créer les utilisateurs test
 * 4. Accédez à http://localhost/Marelle/ et testez les 3 rôles
 */
?>
