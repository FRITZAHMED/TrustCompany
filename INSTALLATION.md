# 🚀 Guide d'Installation - Marelle

## Prérequis

- **Serveur Web** : Apache ou Nginx
- **PHP** : Version 7.4 ou supérieure
- **MySQL** : Version 5.7 ou supérieure (ou MariaDB 10.2+)
- **Extensions PHP requises** :
  - PDO
  - PDO_MySQL
  - mbstring
  - session

---

## 📦 Installation

### Méthode 1 : Installation avec XAMPP/WAMP (Recommandé pour développement)

#### Étape 1 : Placer les fichiers
```bash
# Copier le dossier Marelle3 dans le répertoire htdocs de XAMPP
# Chemin par défaut : C:\xampp\htdocs\Marelle3 (Windows)
# ou /opt/lampp/htdocs/Marelle3 (Linux)
```

#### Étape 2 : Créer la base de données

**Option A : Via phpMyAdmin**
1. Ouvrir phpMyAdmin : `http://localhost/phpmyadmin`
2. Cliquer sur "Nouvelle base de données"
3. Nom : `marelle`
4. Encodage : `utf8mb4_unicode_ci`
5. Cliquer sur "Créer"
6. Sélectionner la base `marelle`
7. Onglet "Importer"
8. Choisir le fichier `marelle_database.sql`
9. Cliquer sur "Exécuter"

**Option B : Via ligne de commande**
```bash
# Se connecter à MySQL
mysql -u root -p

# Créer et importer la base de données
source d:/Xampp/htdocs/Marelle3/marelle_database.sql
```

#### Étape 3 : Configurer la connexion à la base de données

Vérifier le fichier [`backend/bd.php`](backend/bd.php) :
```php
<?php
$host = 'localhost';
$dbname = 'marelle';
$username = 'root';
$password = ''; // Mot de passe MySQL (vide par défaut sur XAMPP)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
```

#### Étape 4 : Initialiser le système (Optionnel si vous avez importé le SQL)

Si vous n'avez pas importé le fichier SQL, vous pouvez utiliser le script d'initialisation :
```
http://localhost/Marelle3/init_database.php
```

Ce script va :
- Créer toutes les tables
- Insérer l'administrateur par défaut
- Insérer les 10 cours de langues

---

### Méthode 2 : Installation sur serveur de production

#### Étape 1 : Télécharger les fichiers
```bash
# Via FTP ou SSH, télécharger tous les fichiers dans le répertoire web
```

#### Étape 2 : Créer la base de données
```bash
# Se connecter au serveur MySQL
mysql -u votre_utilisateur -p

# Créer la base de données
CREATE DATABASE marelle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Importer le schéma
USE marelle;
SOURCE /chemin/vers/marelle_database.sql;
```

#### Étape 3 : Configurer la connexion
Modifier [`backend/bd.php`](backend/bd.php) avec vos identifiants :
```php
$host = 'localhost'; // ou l'adresse de votre serveur MySQL
$dbname = 'marelle';
$username = 'votre_utilisateur_mysql';
$password = 'votre_mot_de_passe_mysql';
```

#### Étape 4 : Sécuriser l'installation
```bash
# Supprimer ou protéger le fichier d'initialisation
rm init_database.php
# ou le protéger avec .htaccess
```

---

## 🔐 Comptes par défaut

Après l'installation, vous pouvez vous connecter avec :

### Administrateur
- **Email** : `admin@marelle.com`
- **Mot de passe** : `Admin123!`

### Enseignant de test (si données de test importées)
- **Email** : `marie.dupont@marelle.com`
- **Mot de passe** : `Admin123!`

### Étudiant de test (si données de test importées)
- **Email** : `jean.martin@marelle.com`
- **Mot de passe** : `Admin123!`

⚠️ **IMPORTANT** : Changez ces mots de passe après la première connexion !

---

## 📚 Structure de la base de données

### Tables principales

| Table | Description |
|-------|-------------|
| `users` | Tous les utilisateurs (admin, enseignants, étudiants) |
| `etudiants` | Informations spécifiques aux étudiants |
| `enseignants` | Informations spécifiques aux enseignants |
| `cours` | Cours de langues disponibles |
| `inscriptions` | Inscriptions des étudiants aux cours |
| `quiz` | Quiz/évaluations |
| `questions` | Questions des quiz |
| `reponses` | Réponses possibles aux questions |
| `tentatives` | Tentatives de quiz par les étudiants |
| `resultats` | Résultats finaux des tentatives |

### Vues disponibles

- `v_statistiques_globales` : Statistiques générales du système
- `v_cours_stats` : Cours avec statistiques d'inscription
- `v_resultats_detailles` : Résultats détaillés avec informations complètes

### Procédures stockées

- `sp_inscrire_etudiant(id_etudiant, id_cours)` : Inscrire un étudiant
- `sp_moyenne_etudiant(id_etudiant)` : Calculer la moyenne d'un étudiant
- `sp_stats_cours(id_cours)` : Statistiques d'un cours

---

## 🎯 Cours préenregistrés

Le système inclut automatiquement 10 cours de langues :

1. **Anglais** - Débutant & Intermédiaire
2. **Français** - Débutant & Intermédiaire
3. **Allemand** - Débutant & Intermédiaire
4. **Espagnol** - Débutant & Intermédiaire
5. **Chinois Mandarin** - Débutant & Intermédiaire

---

## 🔧 Configuration avancée

### Modifier les paramètres de session

Fichier [`session.php`](session.php) :
```php
session_start();
// Durée de vie de la session : 2 heures
ini_set('session.gc_maxlifetime', 7200);
```

### Activer le mode debug

Dans [`backend/bd.php`](backend/bd.php) :
```php
// Afficher les erreurs SQL en développement
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
```

### Configurer les permissions des fichiers (Linux)
```bash
# Donner les bonnes permissions
chmod 755 /chemin/vers/Marelle3
chmod 644 /chemin/vers/Marelle3/*.php
chmod 600 /chemin/vers/Marelle3/backend/bd.php
```

---

## 🧪 Tester l'installation

### 1. Vérifier la connexion à la base de données
```
http://localhost/Marelle3/backend/bd.php
```
Vous ne devriez voir aucune erreur.

### 2. Accéder à la page d'accueil
```
http://localhost/Marelle3/
```

### 3. Se connecter en tant qu'administrateur
```
http://localhost/Marelle3/login_alt.php
```
Utilisez les identifiants par défaut.

### 4. Vérifier les tableaux de bord

**Administrateur :**
```
http://localhost/Marelle3/Tableau_de_bord_administrateur.php
```

**Enseignant :**
```
http://localhost/Marelle3/Tableau_de_bord_enseignat.php
```

**Étudiant :**
```
http://localhost/Marelle3/Tableau_de_bord_etudiant.php
```

---

## 🐛 Dépannage

### Erreur : "Connection refused"
- Vérifier que MySQL est démarré
- Vérifier les identifiants dans `backend/bd.php`

### Erreur : "Access denied"
- Vérifier le nom d'utilisateur et mot de passe MySQL
- Vérifier que l'utilisateur a les permissions sur la base `marelle`

### Erreur : "Table doesn't exist"
- Importer le fichier `marelle_database.sql`
- Ou exécuter `init_database.php`

### Page blanche
- Activer l'affichage des erreurs PHP :
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Session non persistante
- Vérifier que le dossier de sessions PHP est accessible en écriture
- Vérifier la configuration de `session.save_path`

---

## 📊 Vérification de l'installation

Exécuter cette requête SQL pour vérifier :
```sql
USE marelle;

-- Vérifier les tables
SHOW TABLES;

-- Vérifier les statistiques
SELECT * FROM v_statistiques_globales;

-- Vérifier les cours
SELECT id_cours, titre FROM cours;

-- Vérifier l'administrateur
SELECT id_user, email, role FROM users WHERE role = 'ADMIN';
```

Résultat attendu :
- 10 tables créées
- 10 cours de langues
- 1 administrateur

---

## 🔄 Mise à jour

Pour mettre à jour le système :

1. **Sauvegarder la base de données**
```bash
mysqldump -u root -p marelle > backup_marelle.sql
```

2. **Sauvegarder les fichiers**
```bash
cp -r Marelle3 Marelle3_backup
```

3. **Appliquer les mises à jour**
- Remplacer les fichiers PHP
- Exécuter les scripts SQL de migration si nécessaire

---

## 📞 Support

En cas de problème :

1. Vérifier les logs d'erreur PHP
2. Vérifier les logs MySQL
3. Consulter la documentation : [`TABLEAUX_DE_BORD.md`](TABLEAUX_DE_BORD.md)
4. Vérifier la configuration : [`DATABASE_SETUP.md`](DATABASE_SETUP.md)

---

## ✅ Checklist d'installation

- [ ] XAMPP/WAMP installé et démarré
- [ ] Base de données `marelle` créée
- [ ] Fichier SQL importé
- [ ] Configuration `backend/bd.php` correcte
- [ ] Connexion à la base de données fonctionnelle
- [ ] Page d'accueil accessible
- [ ] Connexion administrateur réussie
- [ ] 10 cours de langues visibles
- [ ] Tableaux de bord accessibles
- [ ] Mots de passe par défaut changés

---

## 🎉 Installation terminée !

Votre plateforme Marelle est maintenant opérationnelle.

**Prochaines étapes :**
1. Créer des enseignants via le tableau de bord admin
2. Créer des étudiants
3. Les enseignants créent des quiz
4. Les étudiants s'inscrivent et passent les quiz

Bonne utilisation ! 🚀
