# Configuration de la Base de Données - Marelle3

## Structure de la Base de Données

Le système utilise une base de données MySQL avec les tables suivantes :

### 1. Table `users`
Table principale des utilisateurs du système.

```sql
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','ENSEIGNANT','ETUDIANT') NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 2. Table `etudiants`
Informations spécifiques aux étudiants.

```sql
CREATE TABLE etudiants (
    id_etudiant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    matricule VARCHAR(50),
    niveau VARCHAR(50),
    filiere VARCHAR(100),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);
```

### 3. Table `enseignants`
Informations spécifiques aux enseignants.

```sql
CREATE TABLE enseignants (
    id_enseignant INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    specialite VARCHAR(100),
    grade VARCHAR(100),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);
```

### 4. Table `cours`
Cours disponibles dans le système.

```sql
CREATE TABLE cours (
    id_cours INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    id_enseignant INT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_enseignant) REFERENCES enseignants(id_enseignant) ON DELETE SET NULL
);
```

### 5. Table `inscriptions`
Inscriptions des étudiants aux cours.

```sql
CREATE TABLE inscriptions (
    id_inscription INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT,
    id_cours INT,
    date_inscription DATE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE
);
```

### 6. Table `quiz`
Quiz associés aux cours.

```sql
CREATE TABLE quiz (
    id_quiz INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150),
    description TEXT,
    id_cours INT,
    duree_minutes INT,
    date_debut DATETIME,
    date_fin DATETIME,
    FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE
);
```

### 7. Table `questions`
Questions des quiz.

```sql
CREATE TABLE questions (
    id_question INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    texte_question TEXT,
    type ENUM('QCM','VRAI_FAUX','TEXTE'),
    points INT DEFAULT 1,
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE
);
```

### 8. Table `reponses`
Réponses possibles aux questions.

```sql
CREATE TABLE reponses (
    id_reponse INT AUTO_INCREMENT PRIMARY KEY,
    id_question INT,
    texte_reponse TEXT,
    est_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (id_question) REFERENCES questions(id_question) ON DELETE CASCADE
);
```

### 9. Table `tentatives`
Tentatives des étudiants aux quiz.

```sql
CREATE TABLE tentatives (
    id_tentative INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT,
    id_etudiant INT,
    date_debut DATETIME,
    date_fin DATETIME,
    score_total DECIMAL(5,2),
    FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz) ON DELETE CASCADE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE
);
```

### 10. Table `resultats`
Résultats finaux des tentatives.

```sql
CREATE TABLE resultats (
    id_resultat INT AUTO_INCREMENT PRIMARY KEY,
    id_tentative INT UNIQUE,
    note DECIMAL(5,2),
    mention VARCHAR(50),
    statut ENUM('REUSSI','ECHEC'),
    FOREIGN KEY (id_tentative) REFERENCES tentatives(id_tentative) ON DELETE CASCADE
);
```

## Installation

### Étape 1 : Configuration de la base de données

1. Ouvrez phpMyAdmin ou votre outil de gestion MySQL
2. Créez une nouvelle base de données nommée `educator_platform`
3. Assurez-vous que les paramètres dans `backend/bd.php` sont corrects :

```php
$host = 'localhost';
$dbname = 'educator_platform';
$user = 'root';
$password = '';
```

### Étape 2 : Initialisation automatique

Visitez `http://localhost/Marelle3/init_database.php` dans votre navigateur.

Ce script va :
- Créer toutes les tables nécessaires
- Créer un utilisateur administrateur par défaut

**Identifiants administrateur par défaut :**
- Email : `admin@marelle.com`
- Mot de passe : `Admin123!`

⚠️ **Important** : Changez ce mot de passe après la première connexion !

### Étape 3 : Vérification

Après l'initialisation, vous pouvez :
1. Vous connecter avec les identifiants administrateur
2. Créer de nouveaux utilisateurs (enseignants et étudiants)
3. Commencer à utiliser le système

## Mapping des Rôles

Le système utilise deux formats de rôles :

### Format Base de Données (ENUM)
- `ADMIN` - Administrateur
- `ENSEIGNANT` - Enseignant/Professeur
- `ETUDIANT` - Étudiant

### Format Application (interne)
- `admin` - Administrateur
- `teacher` - Enseignant/Professeur
- `student` - Étudiant

La conversion est automatique dans les fichiers :
- `login_handler.php` - Conversion lors de la connexion
- `backend/register_handler_v2.php` - Conversion lors de l'inscription
- `backend/add_user_handler_v2.php` - Conversion lors de l'ajout d'utilisateur

## Schéma des Couleurs

Le système utilise la palette de couleurs suivante :

- **#001242** - Bleu foncé (couleur secondaire, sidebar)
- **#ff5c28** - Orange (couleur d'accent, alertes)
- **#004aad** - Bleu moyen (couleur primaire)
- **#ffff00** - Jaune (couleur d'accent supplémentaire)

## Fichiers Importants

- `backend/bd.php` - Configuration de la connexion à la base de données
- `backend/schema.php` - Définition du schéma de la base de données
- `init_database.php` - Script d'initialisation de la base de données
- `Auth.php` - Gestion de l'authentification et des sessions
- `login_handler.php` - Traitement de la connexion
- `backend/register_handler_v2.php` - Traitement de l'inscription

## Sécurité

Le système implémente plusieurs mesures de sécurité :

1. **Hachage des mots de passe** : Utilisation de `password_hash()` avec `PASSWORD_DEFAULT`
2. **Protection CSRF** : Tokens CSRF pour les formulaires sensibles
3. **Sessions sécurisées** : Régénération d'ID de session lors de la connexion
4. **Timeout de session** : Déconnexion automatique après 30 minutes d'inactivité
5. **Validation des entrées** : Validation et nettoyage de toutes les entrées utilisateur
6. **Requêtes préparées** : Utilisation de PDO avec requêtes préparées pour prévenir les injections SQL

## Dépannage

### Erreur de connexion à la base de données
- Vérifiez que MySQL est démarré
- Vérifiez les identifiants dans `backend/bd.php`
- Assurez-vous que la base de données `educator_platform` existe

### Les tables ne se créent pas
- Vérifiez les permissions de l'utilisateur MySQL
- Consultez les logs d'erreur PHP
- Essayez de créer les tables manuellement via phpMyAdmin

### Problèmes de connexion
- Vérifiez que l'utilisateur existe dans la table `users`
- Assurez-vous que le mot de passe est correctement haché
- Vérifiez que le rôle est au format correct (ADMIN, ENSEIGNANT, ETUDIANT)

## Support

Pour toute question ou problème, consultez la documentation ou contactez l'équipe de développement.
