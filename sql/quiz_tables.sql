-- ============================================
-- Tables supplementaires pour les quiz
-- ============================================

-- Table: reponses_etudiant
-- Stocke les reponses Selectionnees par les etudiants
CREATE TABLE IF NOT EXISTS reponses_etudiant (
    id_reponse_etudiant INT AUTO_INCREMENT PRIMARY KEY,
    id_tentative INT NOT NULL,
    id_question INT NOT NULL,
    id_reponse INT NOT NULL,
    date_reponse TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_tentative) REFERENCES tentatives(id_tentative) ON DELETE CASCADE,
    FOREIGN KEY (id_question) REFERENCES questions(id_question) ON DELETE CASCADE,
    FOREIGN KEY (id_reponse) REFERENCES reponses(id_reponse) ON DELETE CASCADE,
    UNIQUE KEY unique_tentative_question (id_tentative, id_question)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
