<?php
/**
 * =============================================================================
 * COUCHE D'ACCÈS AUX DONNÉES - MARELLE
 * =============================================================================
 * UNIQUE point de connexion à la base de données pour tout le projet.
 * Charge la configuration (config.php), ouvre la connexion PDO,
 * expose la classe Database et toutes les fonctions utilitaires.
 *
 * Toute page/handler doit inclure bootstrap.php (qui inclut ce fichier),
 * ou inclure directement db.php pour obtenir $pdo.
 * =============================================================================
 */

$db_config = require __DIR__ . '/config.php';

$host     = $db_config['host'];
$dbname   = $db_config['dbname'];
$user     = $db_config['username'];
$password = $db_config['password'];
$charset  = $db_config['charset'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=$charset", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // En production : error_log($e->getMessage());
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// =============================================================================
// CLASSE DATABASE - Helper pour les opérations SQL
// =============================================================================

class Database {
    private static $pdo = null;

    public static function init($pdo) {
        self::$pdo = $pdo;
    }

    public static function getConnection() {
        return self::$pdo;
    }

    public static function query($sql, $params = []) {
        try {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur SQL: " . $e->getMessage());
            return false;
        }
    }

    public static function queryOne($sql, $params = []) {
        try {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur SQL: " . $e->getMessage());
            return false;
        }
    }

    public static function insert($table, $data) {
        try {
            $columns = implode(', ', array_keys($data));
            $placeholders = ':' . implode(', :', array_keys($data));
            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($data);
            return self::$pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur INSERT: " . $e->getMessage());
            return false;
        }
    }

    public static function update($table, $data, $where, $whereParams = []) {
        try {
            $set = [];
            foreach (array_keys($data) as $key) {
                $set[] = "$key = :$key";
            }
            $set = implode(', ', $set);
            $sql = "UPDATE $table SET $set WHERE $where";
            $params = array_merge($data, $whereParams);
            $stmt = self::$pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Erreur UPDATE: " . $e->getMessage());
            return false;
        }
    }

    public static function delete($table, $where, $params = []) {
        try {
            $sql = "DELETE FROM $table WHERE $where";
            $stmt = self::$pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Erreur DELETE: " . $e->getMessage());
            return false;
        }
    }

    public static function count($table, $where = '', $params = []) {
        try {
            $sql = "SELECT COUNT(*) as count FROM $table";
            if ($where) {
                $sql .= " WHERE $where";
            }
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            error_log("Erreur COUNT: " . $e->getMessage());
            return 0;
        }
    }

    public static function exists($table, $where, $params = []) {
        return self::count($table, $where, $params) > 0;
    }
}

// =============================================================================
// FONCTIONS UTILITAIRES - UTILISATEURS
// =============================================================================

function getAllUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT id_user, nom, prenom, email, role, actif, date_creation FROM users ORDER BY date_creation DESC");
    return $stmt->fetchAll();
}

function getUserById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function emailExists($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

function createUser($nom, $prenom, $email, $password, $role) {
    global $pdo;
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nom, $prenom, $email, $hash, $role]);
    return $pdo->lastInsertId();
}

function updateUser($id, $data) {
    global $pdo;
    $fields = [];
    $params = [];
    foreach ($data as $key => $value) {
        $fields[] = "$key = ?";
        $params[] = $value;
    }
    $params[] = $id;
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id_user = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

function deleteUser($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
    return $stmt->execute([$id]);
}

function getAllAdmins() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'ADMIN'");
    return $stmt->fetchAll();
}

function getAllStudents() {
    global $pdo;
    $stmt = $pdo->query("SELECT u.*, e.id_etudiant, e.matricule, e.niveau, e.filiere
                          FROM users u
                          JOIN etudiants e ON u.id_user = e.id_user
                          WHERE u.role = 'ETUDIANT'");
    return $stmt->fetchAll();
}

function getAllTeachers() {
    global $pdo;
    $stmt = $pdo->query("SELECT u.*, e.id_enseignant, e.specialite, e.grade
                          FROM users u
                          JOIN enseignants e ON u.id_user = e.id_user
                          WHERE u.role = 'ENSEIGNANT'");
    return $stmt->fetchAll();
}

function createStudent($id_user, $matricule = '', $niveau = '', $filiere = '') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO etudiants (id_user, matricule, niveau, filiere) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_user, $matricule, $niveau, $filiere]);
    return $pdo->lastInsertId();
}

function createTeacher($id_user, $specialite = '', $grade = '') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO enseignants (id_user, specialite, grade) VALUES (?, ?, ?)");
    $stmt->execute([$id_user, $specialite, $grade]);
    return $pdo->lastInsertId();
}

// =============================================================================
// FONCTIONS UTILITAIRES - COURS
// =============================================================================

function getAllCourses() {
    global $pdo;
    $stmt = $pdo->query("SELECT c.*, u.nom as nom_enseignant, u.prenom as prenom_enseignant
                          FROM cours c
                          LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                          LEFT JOIN users u ON e.id_user = u.id_user
                          ORDER BY c.date_creation DESC");
    return $stmt->fetchAll();
}

function getCourseById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT c.*, u.nom as nom_enseignant, u.prenom as prenom_enseignant
                            FROM cours c
                            LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                            LEFT JOIN users u ON e.id_user = u.id_user
                            WHERE c.id_cours = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getCoursesByTeacher($teacherId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE id_enseignant = ? ORDER BY titre");
    $stmt->execute([$teacherId]);
    return $stmt->fetchAll();
}

function createCourse($titre, $description, $id_enseignant, $categorie = '', $statut = 'ACTIF') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO cours (titre, description, id_enseignant, categorie, statut) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$titre, $description, $id_enseignant, $categorie, $statut]);
    return $pdo->lastInsertId();
}

function updateCourse($id, $data) {
    global $pdo;
    $fields = [];
    $params = [];
    foreach ($data as $key => $value) {
        $fields[] = "$key = ?";
        $params[] = $value;
    }
    $params[] = $id;
    $sql = "UPDATE cours SET " . implode(', ', $fields) . " WHERE id_cours = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

function deleteCourse($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cours WHERE id_cours = ?");
    return $stmt->execute([$id]);
}

function countCourses($statut = '') {
    global $pdo;
    $sql = "SELECT COUNT(*) as count FROM cours";
    if ($statut) {
        $sql .= " WHERE statut = '$statut'";
    }
    $stmt = $pdo->query($sql);
    $result = $stmt->fetch();
    return $result['count'];
}

// =============================================================================
// FONCTIONS UTILITAIRES - INSCRIPTIONS
// =============================================================================

function getAllInscriptions() {
    global $pdo;
    $stmt = $pdo->query("SELECT i.*, u.nom, u.prenom, u.email, c.titre as cours_titre
                          FROM inscriptions i
                          JOIN etudiants e ON i.id_etudiant = e.id_etudiant
                          JOIN users u ON e.id_user = u.id_user
                          JOIN cours c ON i.id_cours = c.id_cours
                          ORDER BY i.date_inscription DESC");
    return $stmt->fetchAll();
}

function getInscriptionsByStudent($studentId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT i.*, c.titre, c.description
                            FROM inscriptions i
                            JOIN cours c ON i.id_cours = c.id_cours
                            WHERE i.id_etudiant = ?
                            ORDER BY i.date_inscription DESC");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function inscriptionStudentToCourse($id_etudiant, $id_cours) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO inscriptions (id_etudiant, id_cours) VALUES (?, ?)");
    try {
        $stmt->execute([$id_etudiant, $id_cours]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        return false;
    }
}

function desinscriptionStudentFromCourse($id_etudiant, $id_cours) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id_etudiant = ? AND id_cours = ?");
    return $stmt->execute([$id_etudiant, $id_cours]);
}

function isStudentInscrit($id_etudiant, $id_cours) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM inscriptions WHERE id_etudiant = ? AND id_cours = ? AND statut = 'ACTIF'");
    $stmt->execute([$id_etudiant, $id_cours]);
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

// =============================================================================
// FONCTIONS UTILITAIRES - QUIZ
// =============================================================================

function getAllQuizzes() {
    global $pdo;
    $stmt = $pdo->query("SELECT q.*, c.titre as cours_titre, u.nom as nom_enseignant
                          FROM quiz q
                          JOIN cours c ON q.id_cours = c.id_cours
                          LEFT JOIN enseignants e ON c.id_enseignant = e.id_enseignant
                          LEFT JOIN users u ON e.id_user = u.id_user
                          ORDER BY q.titre");
    return $stmt->fetchAll();
}

function getQuizById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT q.*, c.titre as cours_titre
                            FROM quiz q
                            JOIN cours c ON q.id_cours = c.id_cours
                            WHERE q.id_quiz = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getQuizzesByCourse($courseId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM quiz WHERE id_cours = ? ORDER BY titre");
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

function createQuiz($titre, $description, $id_cours, $duree_minutes = 30) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO quiz (titre, description, id_cours, duree_minutes) VALUES (?, ?, ?, ?)");
    $stmt->execute([$titre, $description, $id_cours, $duree_minutes]);
    return $pdo->lastInsertId();
}

function updateQuiz($id, $data) {
    global $pdo;
    $fields = [];
    $params = [];
    foreach ($data as $key => $value) {
        $fields[] = "$key = ?";
        $params[] = $value;
    }
    $params[] = $id;
    $sql = "UPDATE quiz SET " . implode(', ', $fields) . " WHERE id_quiz = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

function deleteQuiz($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM quiz WHERE id_quiz = ?");
    return $stmt->execute([$id]);
}

// =============================================================================
// FONCTIONS UTILITAIRES - QUESTIONS
// =============================================================================

function getQuestionsByQuiz($quizId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE id_quiz = ? ORDER BY id_question");
    $stmt->execute([$quizId]);
    return $stmt->fetchAll();
}

function createQuestion($id_quiz, $texte_question, $type = 'QCM', $points = 1) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO questions (id_quiz, texte_question, type, points) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_quiz, $texte_question, $type, $points]);
    return $pdo->lastInsertId();
}

function deleteQuestion($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM questions WHERE id_question = ?");
    return $stmt->execute([$id]);
}

// =============================================================================
// FONCTIONS UTILITAIRES - RÉPONSES
// =============================================================================

function getReponsesByQuestion($questionId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM reponses WHERE id_question = ? ORDER BY id_reponse");
    $stmt->execute([$questionId]);
    return $stmt->fetchAll();
}

function addReponse($id_question, $texte_reponse, $est_correct = false) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO reponses (id_question, texte_reponse, est_correct) VALUES (?, ?, ?)");
    $stmt->execute([$id_question, $texte_reponse, $est_correct ? 1 : 0]);
    return $pdo->lastInsertId();
}

function deleteReponse($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM reponses WHERE id_reponse = ?");
    return $stmt->execute([$id]);
}

// =============================================================================
// FONCTIONS UTILITAIRES - TENTATIVES & RÉSULTATS
// =============================================================================

function getStudentQuizAttempts($studentId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT t.*, q.titre as quiz_titre, q.description, c.titre as cours_titre
                           FROM tentatives t
                           JOIN quiz q ON t.id_quiz = q.id_quiz
                           JOIN cours c ON q.id_cours = c.id_cours
                           WHERE t.id_etudiant = ?
                           ORDER BY t.date_debut DESC");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function getTentativeById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT t.*, q.titre as quiz_titre, q.duree_minutes
                            FROM tentatives t
                            JOIN quiz q ON t.id_quiz = q.id_quiz
                            WHERE t.id_tentative = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createTentative($id_quiz, $id_etudiant) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO tentatives (id_quiz, id_etudiant, date_debut) VALUES (?, ?, NOW())");
    $stmt->execute([$id_quiz, $id_etudiant]);
    return $pdo->lastInsertId();
}

function finishTentative($id, $score) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE tentatives SET date_fin = NOW(), score_total = ? WHERE id_tentative = ?");
    return $stmt->execute([$score, $id]);
}

function addResult($id_tentative, $note, $mention, $statut) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO resultats (id_tentative, note, mention, statut) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_tentative, $note, $mention, $statut]);
    return $pdo->lastInsertId();
}

function getResultByTentative($tentativeId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM resultats WHERE id_tentative = ?");
    $stmt->execute([$tentativeId]);
    return $stmt->fetch();
}

// =============================================================================
// FONCTIONS UTILITAIRES - STATISTIQUES
// =============================================================================

function countTotalUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    return $result['count'];
}

function countStudents() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM etudiants");
    $result = $stmt->fetch();
    return $result['count'];
}

function countTeachers() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enseignants");
    $result = $stmt->fetch();
    return $result['count'];
}

function countTotalCourses() {
    return countCourses();
}

function countQuizzes() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM quiz");
    $result = $stmt->fetch();
    return $result['count'];
}

function countTentatives() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tentatives");
    $result = $stmt->fetch();
    return $result['count'];
}

// =============================================================================
// FONCTIONS UTILITAIRES - LOGS
// =============================================================================

function addLog($id_user, $action, $description = '') {
    global $pdo;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $stmt = $pdo->prepare("INSERT INTO logs (id_user, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$id_user, $action, $description, $ip, $user_agent]);
    return $pdo->lastInsertId();
}

function getRecentLogs($limit = 50) {
    global $pdo;
    $stmt = $pdo->query("SELECT l.*, u.nom, u.prenom, u.email
                          FROM logs l
                          LEFT JOIN users u ON l.id_user = u.id_user
                          ORDER BY l.date_log DESC
                          LIMIT $limit");
    return $stmt->fetchAll();
}

// =============================================================================
// FONCTIONS D'AUTHENTIFICATION
// =============================================================================

function verifyLogin($email, $password) {
    $user = getUserByEmail($email);
    if (!$user) {
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
    }
    if (!password_verify($password, $user['mot_de_passe'])) {
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
    }
    return ['success' => true, 'user' => $user];
}

function updateLastLogin($userId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET dernier_login = NOW() WHERE id_user = ?");
    return $stmt->execute([$userId]);
}
