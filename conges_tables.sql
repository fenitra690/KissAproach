-- =====================================================
-- MODULE DE GESTION DES CONGÉS
-- =====================================================
-- Fichier SQL unique à intégrer dans la base de données
-- Calcul des droits : 2.5 jours/mois = 30 jours/an, cumulable sur 3 ans (90 jours max)

-- Table de référence pour les types de congés
CREATE TABLE IF NOT EXISTS types_conges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    libelle VARCHAR(100) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    est_paye BOOLEAN DEFAULT TRUE,
    duree_max_jours INT DEFAULT NULL COMMENT 'Durée maximale en jours (NULL = illimité)',
    necessite_justificatif BOOLEAN DEFAULT FALSE,
    description TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table de référence pour les statuts des demandes de congés
CREATE TABLE IF NOT EXISTS statuts_demande_conge (
    id INT PRIMARY KEY AUTO_INCREMENT,
    libelle VARCHAR(50) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des soldes de congés par employé
CREATE TABLE IF NOT EXISTS soldes_conges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employe_id INT NOT NULL,
    annee INT NOT NULL,
    solde_initial DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Solde au début de l\'année',
    jours_acquis DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Jours acquis dans l\'année (2.5/mois)',
    jours_pris DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Jours pris dans l\'année',
    jours_reports DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Jours reportés de l\'année précédente',
    solde_actuel DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Solde actuel calculé',
    solde_max DECIMAL(5,2) DEFAULT 90.00 COMMENT 'Solde maximum autorisé (90 jours sur 3 ans)',
    date_derniere_mise_a_jour DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employe_id) REFERENCES employes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employe_annee (employe_id, annee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des demandes de congés
CREATE TABLE IF NOT EXISTS demandes_conges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employe_id INT NOT NULL,
    type_conge_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    nombre_jours DECIMAL(5,2) NOT NULL COMMENT 'Nombre de jours ouvrés demandés',
    motif TEXT COMMENT 'Motif de la demande',
    justificatif VARCHAR(255) COMMENT 'Chemin vers le fichier justificatif si nécessaire',
    statut_demande_id INT NOT NULL DEFAULT 1 COMMENT '1=En attente, 2=Approuvée, 3=Refusée, 4=Annulée',
    approuve_par INT DEFAULT NULL COMMENT 'ID de l\'employé qui a approuvé',
    date_approbation DATETIME DEFAULT NULL,
    commentaire_approbation TEXT COMMENT 'Commentaire du responsable lors de l\'approbation/refus',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employe_id) REFERENCES employes(id) ON DELETE CASCADE,
    FOREIGN KEY (type_conge_id) REFERENCES types_conges(id),
    FOREIGN KEY (statut_demande_id) REFERENCES statuts_demande_conge(id),
    FOREIGN KEY (approuve_par) REFERENCES employes(id) ON DELETE SET NULL,
    INDEX idx_employe (employe_id),
    INDEX idx_statut (statut_demande_id),
    INDEX idx_dates (date_debut, date_fin),
    INDEX idx_annee (YEAR(date_debut))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table d'historique des congés (pour traçabilité)
CREATE TABLE IF NOT EXISTS historiques_conges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_conge_id INT NOT NULL,
    employe_id INT NOT NULL,
    action VARCHAR(50) NOT NULL COMMENT 'CREATION, MODIFICATION, APPROBATION, REFUS, ANNULATION, PRISE',
    ancien_statut_id INT DEFAULT NULL,
    nouveau_statut_id INT DEFAULT NULL,
    effectue_par INT DEFAULT NULL COMMENT 'ID de l\'utilisateur qui a effectué l\'action',
    commentaire TEXT,
    date_action DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_conge_id) REFERENCES demandes_conges(id) ON DELETE CASCADE,
    FOREIGN KEY (employe_id) REFERENCES employes(id) ON DELETE CASCADE,
    FOREIGN KEY (ancien_statut_id) REFERENCES statuts_demande_conge(id) ON DELETE SET NULL,
    FOREIGN KEY (nouveau_statut_id) REFERENCES statuts_demande_conge(id) ON DELETE SET NULL,
    FOREIGN KEY (effectue_par) REFERENCES employes(id) ON DELETE SET NULL,
    INDEX idx_demande (demande_conge_id),
    INDEX idx_employe (employe_id),
    INDEX idx_date (date_action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table de configuration des règles de congés (optionnel, pour flexibilité future)
CREATE TABLE IF NOT EXISTS regles_conges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type_conge_id INT DEFAULT NULL COMMENT 'NULL = règle générale',
    taux_acquisition DECIMAL(4,2) DEFAULT 2.50 COMMENT 'Jours acquis par mois (défaut: 2.5)',
    duree_cumul_annees INT DEFAULT 3 COMMENT 'Durée de cumul en années (défaut: 3)',
    solde_maximum DECIMAL(5,2) DEFAULT 90.00 COMMENT 'Solde maximum cumulable (défaut: 90 jours)',
    delai_preavis_jours INT DEFAULT 15 COMMENT 'Délai de préavis minimum en jours',
    actif BOOLEAN DEFAULT TRUE,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (type_conge_id) REFERENCES types_conges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- INSERTION DES DONNÉES DE RÉFÉRENCE
-- =====================================================

-- Insertion des types de congés
INSERT INTO types_conges (libelle, code, est_paye, duree_max_jours, necessite_justificatif, description) VALUES
('Congés Payés', 'CP', TRUE, NULL, FALSE, 'Congés payés annuels (2.5 jours/mois, cumulable 3 ans)'),
('Congés Sans Solde', 'CS', FALSE, NULL, FALSE, 'Absence autorisée sans rémunération'),
('Congé de Mariage', 'CM', TRUE, 3, FALSE, 'Congé pour mariage (3 jours)'),
('Congé de Décès', 'CD', TRUE, 3, FALSE, 'Congé en cas de décès d\'un proche (3 jours)'),
('Congé de Naissance', 'CN', TRUE, 1, FALSE, 'Congé pour naissance d\'un enfant (1 jour)'),
('Congé Maladie', 'MAL', TRUE, NULL, TRUE, 'Absence pour maladie avec certificat médical'),
('Congé de Maternité', 'MAT', TRUE, 98, TRUE, 'Congé de maternité (98 jours)'),
('Congé de Paternité', 'PAT', TRUE, 14, TRUE, 'Congé de paternité (14 jours)'),
('Congé d\'Adoption', 'ADOPT', TRUE, 98, TRUE, 'Congé pour adoption (98 jours)'),
('Congé Sabbatique', 'SABBAT', FALSE, 365, FALSE, 'Congé sabbatique prolongé sans rémunération'),
('Congé Formation', 'FORM', TRUE, NULL, TRUE, 'Congé pour suivre une formation professionnelle')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

-- Insertion des statuts de demande
INSERT INTO statuts_demande_conge (libelle, code) VALUES
('En Attente', 'EN_ATTENTE'),
('Approuvée', 'APPROUVEE'),
('Refusée', 'REFUSEE'),
('Annulée', 'ANNULEE')
ON DUPLICATE KEY UPDATE libelle=VALUES(libelle);

-- Insertion de la règle générale par défaut
INSERT INTO regles_conges (type_conge_id, taux_acquisition, duree_cumul_annees, solde_maximum, delai_preavis_jours, actif) VALUES
(NULL, 2.50, 3, 90.00, 15, TRUE)
ON DUPLICATE KEY UPDATE taux_acquisition=VALUES(taux_acquisition);

-- =====================================================
-- TRIGGERS ET VUES (optionnel pour automatisation)
-- =====================================================

-- Trigger pour créer automatiquement un solde pour un nouvel employé
DELIMITER //
CREATE TRIGGER IF NOT EXISTS creer_solde_nouvel_employe
AFTER INSERT ON employes
FOR EACH ROW
BEGIN
    DECLARE annee_courante INT;
    SET annee_courante = YEAR(CURDATE());
    
    -- Créer le solde pour l'année en cours si n'existe pas
    INSERT IGNORE INTO soldes_conges (employe_id, annee, solde_initial, solde_actuel)
    VALUES (NEW.id, annee_courante, 0, 0);
END//
DELIMITER ;

-- Vue pour faciliter les requêtes sur les demandes avec détails
CREATE OR REPLACE VIEW v_demandes_conges_completes AS
SELECT 
    dc.id,
    dc.employe_id,
    e.utilisateur_id,
    u.nom as employe_nom,
    u.prenom as employe_prenom,
    u.email as employe_email,
    tc.libelle as type_conge_libelle,
    tc.code as type_conge_code,
    tc.est_paye,
    dc.date_debut,
    dc.date_fin,
    dc.nombre_jours,
    dc.motif,
    dc.justificatif,
    sdc.libelle as statut_libelle,
    sdc.code as statut_code,
    dc.approuve_par,
    approuveur.nom as approuveur_nom,
    approuveur.prenom as approuveur_prenom,
    dc.date_approbation,
    dc.commentaire_approbation,
    dc.date_creation,
    dc.date_modification,
    sc.solde_actuel as solde_employe_actuel,
    YEAR(dc.date_debut) as annee
FROM demandes_conges dc
JOIN employes e ON dc.employe_id = e.id
JOIN utilisateurs u ON e.utilisateur_id = u.id
JOIN types_conges tc ON dc.type_conge_id = tc.id
JOIN statuts_demande_conge sdc ON dc.statut_demande_id = sdc.id
LEFT JOIN soldes_conges sc ON sc.employe_id = e.id AND sc.annee = YEAR(dc.date_debut)
LEFT JOIN employes e_app ON dc.approuve_par = e_app.id
LEFT JOIN utilisateurs approuveur ON e_app.utilisateur_id = approuveur.id;

