# Système de Redirection par Rôle

## Modifications Effectuées

Le système a été modifié pour rediriger automatiquement les utilisateurs vers leur page d'accueil correspondante après l'inscription ou la connexion.

### Architecture du Système

Le système de redirection est maintenant centralisé dans la classe [`Auth`](Auth_v2.php) (anciennement Auth.php). Voici les fichiers clés :

1. **[`Auth_v2.php`](Auth_v2.php)** - Classe principale d'authentification avec toutes les fonctionnalités de redirection
2. **[`Auth.php`](Auth.php)** - Alias de compatibilité qui redirige vers Auth_v2.php
3. **[`session.php`](session.php)** - Gestion sécurisée des sessions
4. **[`require_auth.php`](require_auth.php)** - Fichier d'inclusion rapide pour protéger les pages

### Fonctionnalités de Redirection

#### Méthodes disponibles dans Auth

| Méthode | Description |
|---------|-------------|
| [`redirectByRole()`](Auth_v2.php:90) | Redirige vers le dashboard selon le rôle utilisateur |
| [`getDashboardUrl()`](Auth_v2.php:118) | Retourne l'URL du dashboard selon le rôle |
| [`getDashboardPath()`](Auth_v2.php:137) | Retourne le chemin absolu du fichier dashboard |
| [`redirect($url)`](Auth_v2.php:73) | Redirection personnalisée sécurisée |
| [`requireAuth($redirect)`](Auth_v2.php:67) | Requiert une authentification, redirige si nécessaire |
| [`requireRole($roles)`](Auth_v2.php:78) | Requiert un rôle spécifique |

#### Routes configurées

```php
$routes = [
    'student' => 'Home_student.php',
    'teacher' => 'Home_prof.php',
    'admin' => 'Home_admin.php'
];
```

### Flux de Redirection

#### Après Connexion (Login)
1. L'utilisateur soumet le formulaire de connexion
2. Le handler vérifie les identifiants via [`Auth::attempt()`](Auth_v2.php:163)
3. Si réussi, [`Auth::login()`](Auth_v2.php:125) est appelé
4. La session est créée avec les informations de l'utilisateur
5. [`Auth::redirectByRole()`](Auth_v2.php:90) redirige automatiquement vers :
   - **Admin** → [`Home_admin.php`](Home_admin.php)
   - **Teacher** → [`Home_prof.php`](Home_prof.php)
   - **Student** → [`Home_student.php`](Home_student.php)

#### Après Inscription (Register)
1. L'utilisateur soumet le formulaire d'inscription
2. Le handler vérifie et crée le compte
3. [`Auth::login()`](Auth_v2.php:125) connecte automatiquement l'utilisateur
4. Redirection automatique vers la page Home correspondante

#### Accès aux Pages Protégées
1. La page appelle [`Auth::requireRole($roles)`](Auth_v2.php:78)
2. Si l'utilisateur n'est pas connecté → redirection vers [`login_alt.php`](login_alt.php)
3. Si l'utilisateur n'a pas le bon rôle → redirection vers son dashboard

### Pages d'Accueil par Rôle

- **Administrateur** : [`Home_admin.php`](Home_admin.php)
- **Enseignant** : [`Home_prof.php`](Home_prof.php)
- **Étudiant** : [`Home_student.php`](Home_student.php)

### Fichiers Modifiés pour la Compatibilité

Les fichiers suivants ont été mis à jour pour utiliser correctement Auth :

1. **[`login_handler.php`](login_handler.php)** - Gestionnaire de connexion principal
2. **[`backend/login_handler_v2.php`](backend/login_handler_v2.php)** - Gestionnaire de connexion alternatif
3. **[`backend/register_handler.php`](backend/register_handler.php)** - Gestionnaire d'inscription
4. **[`backend/register_handler_v2.php`](backend/register_handler_v2.php)** - Gestionnaire d'inscription alternatif
5. **[`Tableau_de_bord_etudiant.php`](Tableau_de_bord_etudiant.php)** - Dashboard étudiant
6. **[`Tableau_de_bord_enseignat.php`](Tableau_de_bord_enseignat.php)** - Dashboard enseignant
7. **[`Tableau_de_bord_administrateur.php`](Tableau_de_bord_administrateur.php)** - Dashboard admin
8. **[`Tableau_de_bord_administrateur_v2.php`](Tableau_de_bord_administrateur_v2.php)** - Dashboard admin v2
9. **[`backend/Tableau_de_bord_enseignat.php`](backend/Tableau_de_bord_enseignat.php)** - Dashboard enseignant (backend)
10. **[`quiz_attempt.php`](quiz_attempt.php)** - Tentative de quiz
11. **[`manage_questions.php`](manage_questions.php)** - Gestion des questions
12. **[`mon-compte.php`](mon-compte.php)** - Page mon compte
13. **[`logout.php`](logout.php)** - Déconnexion
14. **[`index.php`](index.php)** - Page d'accueil

### Utilisation de require_auth.php

Pour protéger une page rapidement, utilisez :

```php
<?php
require_once 'require_auth.php';

// Pour un rôle spécifique
Auth::requireRole('admin');
?>
```

### Améliorations de Sécurité

✅ **Centralisation** : La logique de redirection est centralisée dans la classe [`Auth`](Auth_v2.php)  
✅ **Cohérence** : Tous les handlers utilisent le même système  
✅ **Maintenance** : Facile à modifier en un seul endroit  
✅ **Sécurité** : Utilise [`session_regenerate_id()`](Auth_v2.php:127) pour prévenir les attaques  
✅ **Automatique** : Pas besoin de gérer manuellement les redirections dans chaque handler  
✅ **Validation** : Les URLs de redirection sont validées pour éviter les injections  

### Test du Système

Pour tester le système :

1. **Inscription** : Créez un nouveau compte avec un rôle spécifique
   - Vous serez automatiquement redirigé vers la page Home correspondante

2. **Connexion** : Connectez-vous avec un compte existant
   - Vous serez redirigé vers votre page Home selon votre rôle

3. **Vérification** : Chaque rôle doit accéder à sa propre page :
   - Admin → Home_admin.php
   - Teacher → Home_prof.php
   - Student → Home_student.php

4. **Accès non autorisé** : Essayez d'accéder à une page sans permission
   - Vous serez redirigé vers votre dashboard ou la page de login

### Dépannage

Si les redirections ne fonctionnent pas :

1. Vérifiez que [`Auth::init($pdo)`](Auth_v2.php:19) est appelé avant toute utilisation
2. Vérifiez que la session est démarrée (session.php le fait automatiquement)
3. Vérifiez les logs d'erreur PHP
4. Assurez-vous que les fichiers Home_*.php existent dans le répertoire racine
