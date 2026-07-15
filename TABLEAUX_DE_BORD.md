# Documentation des Tableaux de Bord - Marelle

## Vue d'ensemble

Le système Marelle dispose de trois tableaux de bord distincts, chacun adapté aux besoins spécifiques des différents rôles utilisateurs :

1. **Tableau de bord Administrateur** - Gestion complète de la plateforme
2. **Tableau de bord Enseignant** - Création et gestion du contenu pédagogique
3. **Tableau de bord Étudiant** - Apprentissage et évaluation

---

## 👨‍💼 Tableau de Bord Administrateur

**Fichier:** `Tableau_de_bord_administrateur.php`

### Fonctionnalités

#### 1. Vue d'ensemble statistique
- **Total Utilisateurs** : Nombre total d'utilisateurs (étudiants + enseignants + admins)
- **Cours Disponibles** : Nombre de cours de langues dans le système
- **Quiz Créés** : Nombre total de quiz/évaluations
- **Inscriptions** : Nombre total d'inscriptions aux cours

#### 2. Gestion des utilisateurs
- Visualisation des utilisateurs récents
- Affichage du rôle (Administrateur, Enseignant, Étudiant)
- Actions disponibles :
  - 👁️ Voir les détails
  - ✏️ Modifier l'utilisateur
  - 🗑️ Supprimer l'utilisateur

#### 3. Activités récentes
- Suivi des inscriptions récentes
- Affichage chronologique des activités
- Informations sur les étudiants et cours

#### 4. Navigation
- **Dashboard** : Vue d'ensemble
- **Utilisateurs** : Gestion complète des utilisateurs (lien vers `admin_users.php`)
- **Cours** : Gestion des cours
- **Statistiques** : Analyses détaillées
- **Configuration** : Paramètres système
- **Déconnexion** : Sortie sécurisée

### Permissions
- Gérer tous les utilisateurs (création, modification, suppression)
- Gérer tous les cours
- Superviser tous les quiz et résultats
- Accès complet aux statistiques

---

## 👨‍🏫 Tableau de Bord Enseignant

**Fichier:** `Tableau_de_bord_enseignat.php`

### Fonctionnalités

#### 1. Statistiques personnelles
- **Mes Cours** : Nombre de cours créés
- **Quiz Créés** : Nombre de quiz/évaluations créés
- **Étudiants** : Nombre d'étudiants inscrits à ses cours

#### 2. Gestion des cours
- Liste de tous les cours créés par l'enseignant
- Informations affichées :
  - Titre du cours
  - Description
  - Nombre d'étudiants inscrits
  - Date de création
- Actions disponibles :
  - 👁️ Voir le cours
  - ✏️ Modifier le cours
  - ➕ Créer un quiz pour ce cours

#### 3. Gestion des quiz
- Liste des quiz récents
- Informations affichées :
  - Titre du quiz
  - Cours associé
  - Durée en minutes
  - Dates de début et fin
- Actions disponibles :
  - 👁️ Voir le quiz
  - ✏️ Modifier le quiz
  - 📊 Consulter les résultats

#### 4. Navigation
- **Tableau de bord** : Vue d'ensemble
- **Mes cours** : Gestion des cours
- **Mes quiz** : Gestion des quiz
- **Mes étudiants** : Liste des étudiants
- **Résultats** : Consultation des résultats

### Permissions
- Créer des cours
- Créer des quiz pour ses cours
- Ajouter des questions et réponses aux quiz
- Consulter les résultats des étudiants inscrits à ses cours
- Modifier uniquement ses propres cours et quiz

---

## 👨‍🎓 Tableau de Bord Étudiant

**Fichier:** `Tableau_de_bord_etudiant.php`

### Fonctionnalités

#### 1. Statistiques personnelles
- **Cours suivis** : Nombre de cours auxquels l'étudiant est inscrit
- **Quiz passés** : Nombre total de tentatives de quiz
- **Cours disponibles** : Nombre de cours non encore suivis
- **Moyenne générale** : Note moyenne sur 20

#### 2. Mes Cours
- Liste des cours auxquels l'étudiant est inscrit
- Informations affichées :
  - Titre du cours
  - Description
  - Date d'inscription
  - Nombre de quiz disponibles
- Actions disponibles :
  - ▶️ Continuer le cours

#### 3. Cours Disponibles
- Liste des cours auxquels l'étudiant peut s'inscrire
- Informations affichées :
  - Titre du cours
  - Description
  - Nombre d'étudiants inscrits
- Actions disponibles :
  - ➕ S'inscrire au cours

#### 4. Quiz Disponibles
- Liste des quiz accessibles pour les cours suivis
- Informations affichées :
  - Titre du quiz
  - Cours associé
  - Durée
  - Date limite
  - Nombre de tentatives déjà effectuées
- Actions disponibles :
  - ▶️ Commencer le quiz

#### 5. Mes Résultats
- Historique de tous les quiz passés
- Informations affichées :
  - Titre du quiz
  - Cours associé
  - Note obtenue (/20)
  - Mention (Très bien, Bien, Assez bien, Passable, Insuffisant)
  - Statut (Réussi/Échoué)
  - Date de passage
- Actions disponibles :
  - 👁️ Voir les détails

#### 6. Navigation
- **Tableau de bord** : Vue d'ensemble
- **Mes cours** : Cours suivis
- **Cours disponibles** : Inscription aux cours
- **Quiz disponibles** : Quiz à passer
- **Mes résultats** : Historique des notes

### Permissions
- S'inscrire aux cours disponibles
- Consulter les quiz des cours suivis
- Passer les quiz
- Voir ses propres notes et résultats

---

## 🌐 Cours de Langues Préenregistrés

Lors de l'initialisation du système (`init_database.php`), les cours suivants sont automatiquement créés :

### Langues disponibles
1. **Anglais**
   - Niveau Débutant
   - Niveau Intermédiaire

2. **Français**
   - Niveau Débutant
   - Niveau Intermédiaire

3. **Allemand**
   - Niveau Débutant
   - Niveau Intermédiaire

4. **Espagnol**
   - Niveau Débutant
   - Niveau Intermédiaire

5. **Chinois Mandarin**
   - Niveau Débutant
   - Niveau Intermédiaire

**Total : 10 cours de langues préenregistrés**

---

## 🔧 API Backend

### Gestion des Cours (`backend/cours_handler.php`)

#### Actions disponibles :
- `list` : Lister tous les cours
- `get` : Obtenir un cours spécifique
- `create` : Créer un nouveau cours (enseignant/admin)
- `update` : Modifier un cours (propriétaire/admin)
- `delete` : Supprimer un cours (admin uniquement)
- `my_courses` : Obtenir les cours d'un enseignant
- `enroll` : Inscrire un étudiant à un cours
- `unenroll` : Désinscrire un étudiant d'un cours

### Gestion des Quiz (`backend/quiz_handler.php`)

#### Actions disponibles :
- `list` : Lister tous les quiz
- `get` : Obtenir un quiz avec ses questions
- `create` : Créer un nouveau quiz (enseignant/admin)
- `add_question` : Ajouter une question à un quiz
- `add_answer` : Ajouter une réponse à une question
- `start_attempt` : Démarrer une tentative de quiz (étudiant)
- `submit_attempt` : Soumettre une tentative de quiz
- `my_results` : Obtenir les résultats d'un étudiant
- `course_results` : Obtenir les résultats d'un cours (enseignant)

---

## 🔐 Sécurité

### Authentification
- Tous les tableaux de bord nécessitent une authentification
- Vérification du rôle utilisateur via `Auth::requireRole()`
- Redirection automatique si non autorisé

### Permissions par rôle
- **Admin** : Accès complet à toutes les fonctionnalités
- **Enseignant** : Accès limité à ses propres cours et quiz
- **Étudiant** : Accès limité à ses inscriptions et résultats

### Protection des données
- Utilisation de requêtes préparées (PDO)
- Échappement des données affichées avec `htmlspecialchars()`
- Validation des entrées utilisateur
- Gestion des erreurs sécurisée

---

## 🎨 Interface Utilisateur

### Caractéristiques communes
- Design moderne et responsive
- Sidebar de navigation fixe
- Barre de recherche en temps réel
- Notifications
- Statistiques visuelles avec icônes
- Cartes interactives avec effet hover
- Tableaux de données structurés

### Couleurs du thème
- **Primaire** : #004aad (Bleu)
- **Secondaire** : #001242 (Bleu foncé)
- **Succès** : #22c55e (Vert)
- **Avertissement** : #ff5c28 (Orange)
- **Accent** : #ffff00 (Jaune)

---

## 📱 Responsive Design

Tous les tableaux de bord sont optimisés pour :
- 💻 Desktop (> 1024px)
- 📱 Tablette (768px - 1024px)
- 📱 Mobile (< 768px)

Sur mobile, la sidebar se cache automatiquement pour optimiser l'espace d'affichage.

---

## 🚀 Utilisation

### Pour démarrer :

1. **Initialiser la base de données**
   ```
   Accéder à : http://localhost/Marelle3/init_database.php
   ```

2. **Se connecter**
   - Admin par défaut : `admin@marelle.com` / `Admin123!`
   - Créer des enseignants et étudiants via le tableau de bord admin

3. **Workflow typique**
   - **Admin** : Créer des utilisateurs
   - **Enseignant** : Créer des cours et quiz
   - **Étudiant** : S'inscrire aux cours et passer les quiz

---

## 📝 Notes importantes

- Les cours de langues sont créés automatiquement lors de l'initialisation
- Un enseignant ne peut modifier que ses propres cours
- Un étudiant doit être inscrit à un cours pour accéder à ses quiz
- Les résultats sont calculés automatiquement lors de la soumission d'un quiz
- La moyenne générale est calculée sur tous les quiz passés

---

## 🔄 Mises à jour futures

Fonctionnalités prévues :
- Système de messagerie entre utilisateurs
- Calendrier des cours et quiz
- Certificats de réussite
- Statistiques avancées avec graphiques
- Export des résultats en PDF
- Système de badges et récompenses
- Forum de discussion par cours
