# Marelle3 - Documentation des Fonctionnalités

## Table des matières
1. [Présentation générale](#présentation-générale)
2. [Système d'authentification](#système-dauthentification)
3. [Gestion des rôles](#gestion-des-rôles)
4. [Pages d'accueil par rôle](#pages-daccueil-par-rôle)
5. [Tableaux de bord](#tableaux-de-bord)
6. [Base de données](#base-de-données)
7. [Gestion des cours](#gestion-des-cours)
8. [Gestion des quiz](#gestion-des-quiz)
9. [Fonctionnalités de sécurité](#fonctionnalités-de-sécurité)
10. [Instructions d'installation](#instructions-dinstallation)

---

## Présentation générale

**Marelle3** est une plateforme éducative complète pour l'apprentissage en ligne. Elle permet la gestion des utilisateurs (étudiants, enseignants, administrateurs), des cours, des quiz et des inscriptions.

### Types d'utilisateurs
| Rôle | Description | Accès |
|------|-------------|-------|
| **Étudiant** | Apprenant suivant des cours | Tableau de bord étudiant, inscriptions aux cours, quiz |
| **Enseignant** | Créateur de contenu pédagogique | Tableau de bord enseignant, création de cours et quiz |
| **Administrateur** | Gestionnaire de la plateforme | Tableau de bord admin, gestion des utilisateurs |

---

## Système d'authentification

### Fichiers principaux
- [`login_alt.php`](login_alt.php) - Page de connexion moderne
- [`register.php`](register.php) - Page d'inscription
- [`logout.php`](logout.php) - Déconnexion sécurisée
- [`forgot_password.php`](forgot_password.php) - Réinitialisation du mot de passe

### Fonctionnalités
✅ Inscription avec validation des champs  
✅ Connexion sécurisée avec hashage de mot de passe  
✅ Gestion des sessions multiples  
✅ Token "Remember Me" (connexion automatique)  
✅ Rate limiting (limitation des tentatives de connexion)  
✅ Verrouillage de compte après 5 tentatives échouées  
✅ Réinitialisation de mot de passe par email  

### Classe d'authentification
Deux versions coexistent :
- [`Auth.php`](Auth.php) - Version simplifiée
- [`Auth_v2.php`](Auth_v2.php) - Version avancée avec toutes les fonctionnalités

---

## Gestion des rôles

### Redirection automatique
Après la connexion ou l'inscription, l'utilisateur est automatiquement redirigé vers sa page d'accueil selon son rôle :

```php
$routes = [
    'student' => 'Home_student.php',
    'teacher' => 'Home_prof.php',
    'admin' => 'Home_admin.php'
];
```

### Vérification des rôles
Chaque page protégée utilise :
```php
Auth::requireRole('student'); // Pour les étudiants
Auth::requireRole('teacher'); // Pour les enseignants
Auth::requireRole('admin');    // Pour les administrateurs
```

---

## Pages d'accueil par rôle

### Page Étudiant ([`Home_student.php`](Home_student.php))
- Affichage du profil utilisateur
- Statistiques personnelles (cours inscrits, quiz passés, moyenne des notes)
- Liens vers le tableau de bord et le compte

### Page Enseignant ([`Home_prof.php`](Home_prof.php))
- Statistiques des cours créés
- Nombre d'inscriptions
- Aperçu des quiz

### Page Administrateur ([`Home_admin.php`](Home_admin.php))
- Statistiques globales (utilisateurs, enseignants, étudiants)
- Gestion des utilisateurs

---

## Tableaux de bord

### Tableau de bord étudiant ([`Tableau_de_bord_etudiant.php`](Tableau_de_bord_etudiant.php))
- Liste des cours disponibles
- Inscription/désinscription aux cours
- Progression dans les cours
- Accès aux quiz

### Tableau de bord enseignant ([`Tableau_de_bord_enseignat.php`](Tableau_de_bord_enseignat.php))
- Gestion des cours (création, modification, suppression)
- Gestion des quiz
- Suivi des inscriptions

### Tableau de bord administrateur ([`Tableau_de_bord_administrateur_v2.php`](Tableau_de_bord_administrateur_v2.php))
- Liste de tous les utilisateurs
- Statistiques globales
- Suppression d'utilisateurs

---

## Base de données

### Schéma des tables

#### Table `users`
| Champ | Type | Description |
|--------|------|-------------|
| id_user | INT | Identifiant unique |
| nom | VARCHAR(100) | Nom de l'utilisateur |
| prenom | VARCHAR(100) | Prénom de l'utilisateur |
| email | VARCHAR(150) | Email unique |
| mot_de_passe | VARCHAR(255) | Mot de passe hashé |
| role | ENUM | ADMIN, ENSEIGNANT, ETUDIANT |
| date_creation | TIMESTAMP | Date de création |

#### Tables liées
- [`etudiants`](backend/schema.php:21) - Informations spécifiques aux étudiants
- [`enseignants`](backend/schema.php:34) - Informations spécifiques aux enseignants
- [`cours`](backend/schema.php:47) - Cours disponibles
- [`inscriptions`](backend/schema.php:62) - Inscriptions aux cours
- [`quiz`](backend/schema.php:77) - Quiz/évaluations
- [`questions`](backend/schema.php:93) - Questions de quiz
- [`reponses`](backend/schema.php:107) - Réponses aux questions
- [`tentatives`](backend/schema.php:120) - Tentatives de quiz
- [`resultats`](backend/schema.php:137) - Résultats des tentatives

#### Tables d'authentification
- [`remember_me_tokens`](sql/auth_improvements.sql:6) - Tokens de connexion automatique
- [`login_attempts`](sql/auth_improvements.sql:19) - Suivi des tentatives de connexion
- [`password_resets`](sql/auth_improvements.sql:29) - Réinitialisation de mot de passe

---

## Gestion des cours

### Fonctionnalités
- Création de cours par les enseignants
- Description et contenu des cours
- Statut (ACTIF, ARCHIVE, BROUILLON)
- Inscription des étudiants

### Fichiers handlers
- [`backend/cours_handler_v2.php`](backend/cours_handler_v2.php) - Gestion complète des cours

---

## Gestion des quiz

### Fonctionnalités
- Création de quiz par les enseignants
- Types de questions : QCM, VRAI/FAUX, TEXTE
- Duration limitée
- Calcul automatique des scores
- Tentatives multiples

### Fichiers handlers
- [`backend/quiz_handler_v2.php`](backend/quiz_handler_v2.php) - Gestion complète des quiz

---

## Fonctionnalités de sécurité

### Protection des sessions
- Régénération automatique de l'ID de session
- Timeout de 30 minutes d'inactivité
- Cookie HttpOnly pour les sessions
- Vérification du User Agent

### Validation CSRF
- Token CSRF généré pour chaque formulaire
- Vérification à chaque soumission

### Hashage des mots de passe
- Utilisation de `password_hash()` avec PASSWORD_DEFAULT
- Rehachage automatique si nécessaire

---

## Instructions d'installation

### Prérequis
- Serveur Web (Apache/Nginx)
- PHP 7.4+
- MySQL/MariaDB
- XAMPP ou WAMP (recommandé pour Windows)

### Étapes d'installation

1. **Configurer la base de données**
   - Assurez-vous que MySQL est en cours d'exécution
   - Créez une base de données nommée `educator_platform`

2. **Initialiser les tables**
   - Ouvrez `init_database.php` dans votre navigateur
   - Cliquez sur le bouton d'initialisation

3. **Configurer la connexion**
   - Modifiez [`backend/bd.php`](backend/bd.php:7) si nécessaire :
   ```php
   $host = 'localhost';
   $dbname = 'educator_platform';
   $user = 'root';
   $password = ''; // Laissez vide pour XAMPP
   ```

4. **Tester l'installation**
   - Accédez à `test_connexion.php` pour vérifier la connexion

### Comptes par défaut

Après l'initialisation, un compte administrateur est créé :
- **Email** : admin@marelle.com
- **Mot de passe** : Admin123!

---

## Structure des fichiers

```
Marelle3/
├── index.php                 # Redirecteur automatique
├── index.html                # Page d'accueil publique
├── login_alt.php             # Page de connexion
├── register.php              # Page d'inscription
├── logout.php                # Déconnexion
├── forgot_password.php       # Mot de passe oublié
├── mon-compte.php           # Gestion du compte
├── Auth.php                  # Classe d'authentification (v1)
├── Auth_v2.php               # Classe d'authentification (v2)
├── session.php               # Gestion des sessions
├── init_database.php         # Script d'initialisation
├── Home_student.php          # Page d'accueil étudiant
├── Home_prof.php             # Page d'accueil enseignant
├── Home_admin.php            # Page d'accueil administrateur
├── Tableau_de_bord_etudiant.php
├── Tableau_de_bord_enseignat.php
├── Tableau_de_bord_administrateur_v2.php
├── backend/
│   ├── bd.php               # Connexion base de données
│   ├── schema.php           # Schéma des tables
│   ├── login_handler_v2.php # Traitement connexion
│   ├── register_handler_v2.php # Traitement inscription
│   ├── cours_handler_v2.php # Gestion des cours
│   ├── quiz_handler_v2.php  # Gestion des quiz
│   └── ...
├── css/                     # Fichiers de styles
├── sql/                     # Scripts SQL
└── assets/                  # Images et ressources
```

---

## Résumé des corrections apportées

1. **Correction du handler de connexion** : Le formulaire pointait vers un fichier inexistant
2. **Amélioration de la déconnexion** : Utilisation de la classe Auth
3. **Ajout des tables d'authentification** : remember_me_tokens, login_attempts, password_resets
4. **Correction de l'inscription** : Création automatique des enregistrements etudiants/enseignants
5. **Ajout du lien de connexion** : Dans la page d'accueil
6. **Amélioration du test de connexion** : Vérification de la base de données

---

*Document généré le 21 février 2026*
