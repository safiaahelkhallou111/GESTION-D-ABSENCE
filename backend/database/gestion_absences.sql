


CREATE DATABASE IF NOT EXISTS gestion_absences 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;


USE gestion_absences;

SET FOREIGN_KEY_CHECKS = 0;


CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    login VARCHAR(100) NOT NULL UNIQUE COMMENT 'Nom d''utilisateur (unique)',
    password VARCHAR(255) NOT NULL COMMENT 'Mot de passe hashé (BCRYPT)',
    role ENUM('Administrateur', 'Enseignant', 'Etudiant') NOT NULL DEFAULT 'Etudiant' COMMENT 'Rôle de l''utilisateur',
    enabled BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Compte activé (1) ou désactivé (0)',
    locked BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Compte verrouillé (1) ou non (0)',
    email VARCHAR(100) COMMENT 'Adresse email',
    nom_complet VARCHAR(255) COMMENT 'Nom complet de l''utilisateur',
    derniere_connexion DATETIME COMMENT 'Date/heure de la dernière connexion',
    tentatives_connexion INT DEFAULT 0 COMMENT 'Nombre de tentatives échouées',
    remember_token VARCHAR(255) NULL COMMENT 'Token de connexion automatique (Se souvenir de moi)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des utilisateurs du système';


CREATE INDEX idx_utilisateurs_login ON utilisateurs(login);
CREATE INDEX idx_utilisateurs_role ON utilisateurs(role);
CREATE INDEX idx_utilisateurs_enabled ON utilisateurs(enabled);
CREATE INDEX idx_utilisateurs_locked ON utilisateurs(locked);
CREATE INDEX idx_utilisateurs_email ON utilisateurs(email);


CREATE TABLE IF NOT EXISTS logs_connexions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique du log',
    utilisateur_id INT UNSIGNED COMMENT 'Référence à l''utilisateur (FK)',
    login VARCHAR(100) NOT NULL COMMENT 'Login de l''utilisateur au moment de la connexion',
    role VARCHAR(50) COMMENT 'Rôle de l''utilisateur au moment de la connexion',
    adresse_ip VARCHAR(45) NOT NULL COMMENT 'Adresse IP du client (IPv4 ou IPv6)',
    date_heure DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de la connexion',
    pages_visitees LONGTEXT COMMENT 'Liste des pages visitées (JSON)',
    type_action ENUM('login', 'logout', 'page_visit', 'failed_login', 'locked', 'disabled') NOT NULL DEFAULT 'login' COMMENT 'Type d''action effectuée',
    user_agent VARCHAR(500) COMMENT 'Navigateur/Agent utilisateur',
    dispositif VARCHAR(100) COMMENT 'Type de dispositif (mobile, desktop, tablet)',
    duree_session INT COMMENT 'Durée de la session en secondes',
    statut ENUM('success', 'failed', 'expired', 'locked') DEFAULT 'success' COMMENT 'Statut de l''action',
    message_erreur VARCHAR(255) COMMENT 'Message d''erreur en cas d''échec',
    
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historique des connexions et activités';


CREATE INDEX idx_logs_utilisateur_id ON logs_connexions(utilisateur_id);
CREATE INDEX idx_logs_date_heure ON logs_connexions(date_heure);
CREATE INDEX idx_logs_adresse_ip ON logs_connexions(adresse_ip);
CREATE INDEX idx_logs_type_action ON logs_connexions(type_action);
CREATE INDEX idx_logs_statut ON logs_connexions(statut);
CREATE INDEX idx_logs_utilisateur_date ON logs_connexions(utilisateur_id, date_heure);

CREATE TABLE IF NOT EXISTS absences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    etudiant_id INT UNSIGNED NOT NULL COMMENT 'Référence à l''étudiant (FK)',
    enseignant_id INT UNSIGNED NULL COMMENT 'Référence à l''enseignant responsable/enregistrant (FK)',
    element_id INT UNSIGNED NULL COMMENT 'Référence à l''élément/matière (FK)',
    date_heure DATETIME NOT NULL COMMENT 'Date et heure de la séance/absence',
    type_seance ENUM('Cours', 'TP', 'TD') NOT NULL COMMENT 'Type de séance',
    etat ENUM('justifiee', 'non_justifiee', 'annulee') NOT NULL DEFAULT 'non_justifiee' COMMENT 'État de l''absence',
    annee_academique VARCHAR(20) NOT NULL COMMENT 'Année académique (ex: 2025-2026)',
    justificatif_path VARCHAR(255) DEFAULT NULL COMMENT 'Chemin vers le fichier justificatif (PDF/Image)',
    remarque LONGTEXT COMMENT 'Remarques complémentaires',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date d''enregistrement',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',

    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE SET NULL,
    FOREIGN KEY (element_id) REFERENCES elements(id) ON DELETE SET NULL
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des absences (par séance)';


CREATE INDEX idx_absences_etudiant_id ON absences(etudiant_id);
CREATE INDEX idx_absences_enseignant_id ON absences(enseignant_id);
CREATE INDEX idx_absences_element_id ON absences(element_id);
CREATE INDEX idx_absences_date_heure ON absences(date_heure);
CREATE INDEX idx_absences_type_seance ON absences(type_seance);
CREATE INDEX idx_absences_etat ON absences(etat);
CREATE INDEX idx_absences_annee_academique ON absences(annee_academique);

CREATE TABLE IF NOT EXISTS etudiants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED UNIQUE,
    nom_fr VARCHAR(100) NOT NULL,
    prenom_fr VARCHAR(100) NOT NULL,
    nom_ar VARCHAR(100),
    prenom_ar VARCHAR(100),
    massar_id VARCHAR(20) UNIQUE NOT NULL,
    cin VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telephone VARCHAR(20) NOT NULL,
    date_naissance DATE NOT NULL,
    niveau_actuel VARCHAR(50) NOT NULL,
    filiere VARCHAR(100),
    classe VARCHAR(50),
    date_inscription DATE,
    adresse_contact VARCHAR(255),
    deleted_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des etudiants';


CREATE INDEX idx_etudiants_utilisateur_id ON etudiants(utilisateur_id);
CREATE INDEX idx_etudiants_massar_id ON etudiants(massar_id);
CREATE INDEX idx_etudiants_cin ON etudiants(cin);
CREATE INDEX idx_etudiants_email ON etudiants(email);
CREATE INDEX idx_etudiants_filiere ON etudiants(filiere);
CREATE INDEX idx_etudiants_classe ON etudiants(classe);
CREATE INDEX idx_etudiants_niveau ON etudiants(niveau_actuel);
CREATE INDEX idx_etudiants_deleted_at ON etudiants(deleted_at);
CREATE INDEX idx_etudiants_nom_prenom ON etudiants(nom_fr, prenom_fr);


CREATE TABLE IF NOT EXISTS logs_modifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique du log',
    admin_id INT UNSIGNED NOT NULL COMMENT 'ID de l''administrateur qui a effectué la modification (FK)',
    etudiant_id INT UNSIGNED NOT NULL COMMENT 'ID de l''étudiant modifié (FK)',
    champ_modifie VARCHAR(100) NOT NULL COMMENT 'Nom du champ qui a été modifié',
    ancienne_valeur LONGTEXT COMMENT 'Valeur précédente du champ',
    nouvelle_valeur LONGTEXT COMMENT 'Nouvelle valeur du champ',
    type_modification ENUM('create', 'update', 'delete', 'restore') NOT NULL DEFAULT 'update' COMMENT 'Type de modification effectuée',
    adresse_ip VARCHAR(45) COMMENT 'Adresse IP de l''administrateur',
    user_agent VARCHAR(500) COMMENT 'Navigateur de l''administrateur',
    raison_modification VARCHAR(500) COMMENT 'Raison ou commentaire de la modification',
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date et heure de la modification',
    
    FOREIGN KEY (admin_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historique des modifications sur la table etudiants';


CREATE INDEX idx_logs_modif_admin_id ON logs_modifications(admin_id);
CREATE INDEX idx_logs_modif_etudiant_id ON logs_modifications(etudiant_id);
CREATE INDEX idx_logs_modif_champ ON logs_modifications(champ_modifie);
CREATE INDEX idx_logs_modif_type ON logs_modifications(type_modification);
CREATE INDEX idx_logs_modif_date_action ON logs_modifications(date_action);
CREATE INDEX idx_logs_modif_admin_date ON logs_modifications(admin_id, date_action);
CREATE INDEX idx_logs_modif_etudiant_date ON logs_modifications(etudiant_id, date_action);

CREATE TABLE IF NOT EXISTS enseignants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    utilisateur_id INT UNSIGNED UNIQUE COMMENT 'Référence à l\'utilisateur (FK)',
    nom VARCHAR(100) NOT NULL COMMENT 'Nom de famille de l''enseignant',
    prenom VARCHAR(100) NOT NULL COMMENT 'Prénom de l''enseignant',
    cin VARCHAR(20) UNIQUE NOT NULL COMMENT 'Numéro de carte d''identité',
    email VARCHAR(100) NOT NULL UNIQUE COMMENT 'Adresse email professionnelle',
    telephone VARCHAR(20) NOT NULL COMMENT 'Numéro de téléphone',
    specialite VARCHAR(150) COMMENT 'Spécialité ou domaine d''expertise',
    numero_employe VARCHAR(50) UNIQUE COMMENT 'Numéro d''employé',
    bureau VARCHAR(100) COMMENT 'Bureau/Salle d''enseignant',
    date_embauche DATE COMMENT 'Date d''embauche',
    grade_academique VARCHAR(100) COMMENT 'Grade académique (Docteur, Ingénieur, etc.)',
    deleted_at DATETIME NULL DEFAULT NULL COMMENT 'Soft delete',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des enseignants';

-- Index sur enseignants
CREATE INDEX idx_enseignants_utilisateur_id ON enseignants(utilisateur_id);
CREATE INDEX idx_enseignants_cin ON enseignants(cin);
CREATE INDEX idx_enseignants_email ON enseignants(email);
CREATE INDEX idx_enseignants_specialite ON enseignants(specialite);
CREATE INDEX idx_enseignants_deleted_at ON enseignants(deleted_at);

-- ================================================================
-- TABLE: filieres
-- Description: Filières d'études avec coordinateur
-- ================================================================
CREATE TABLE IF NOT EXISTS filieres (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    alias VARCHAR(50) NOT NULL UNIQUE COMMENT 'Alias court de la filière (ex: GI, BTP, etc.)',
    intitule VARCHAR(200) NOT NULL COMMENT 'Intitulé complet de la filière',
    description LONGTEXT COMMENT 'Description de la filière',
    annee_accreditation INT COMMENT 'Année d''accréditation',
    annee_fin_accreditation INT COMMENT 'Année de fin d''accréditation',
    coordinateur_id INT UNSIGNED COMMENT 'ID de l''enseignant coordinateur (FK)',
    duree_etudes INT COMMENT 'Durée des études en années',
    nombre_semestres INT DEFAULT 6 COMMENT 'Nombre de semestres',
    niveau_etude ENUM('Bac+2', 'Bac+3', 'Bac+4', 'Bac+5') COMMENT 'Niveau d''étude',
    code_filiere VARCHAR(20) UNIQUE COMMENT 'Code unique de la filière',
    deleted_at DATETIME NULL DEFAULT NULL COMMENT 'Soft delete',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    FOREIGN KEY (coordinateur_id) REFERENCES enseignants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des filières d''études';


CREATE INDEX idx_filieres_alias ON filieres(alias);
CREATE INDEX idx_filieres_coordinateur_id ON filieres(coordinateur_id);
CREATE INDEX idx_filieres_code ON filieres(code_filiere);
CREATE INDEX idx_filieres_deleted_at ON filieres(deleted_at);


CREATE TABLE IF NOT EXISTS classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    filiere_id INT UNSIGNED NOT NULL COMMENT 'Référence à la filière (FK)',
    code_classe VARCHAR(50) NOT NULL UNIQUE COMMENT 'Code unique de la classe (ex: GI-1-A)',
    libelle VARCHAR(100) NOT NULL COMMENT 'Libellé descriptif de la classe',
    niveau INT NOT NULL COMMENT 'Niveau/année (1, 2, 3, etc.)',
    semestre INT COMMENT 'Semestre actuel (1, 2, 3, etc.)',
    effectif_max INT DEFAULT 40 COMMENT 'Effectif maximum de la classe',
    effectif_reel INT DEFAULT 0 COMMENT 'Effectif réel',
    responsable_id INT UNSIGNED COMMENT 'ID de l''enseignant responsable (FK)',
    salle_principale VARCHAR(100) COMMENT 'Salle/Amphi principal',
    deleted_at DATETIME NULL DEFAULT NULL COMMENT 'Soft delete',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE,
    FOREIGN KEY (responsable_id) REFERENCES enseignants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des classes';


CREATE INDEX idx_classes_filiere_id ON classes(filiere_id);
CREATE INDEX idx_classes_code_classe ON classes(code_classe);
CREATE INDEX idx_classes_niveau ON classes(niveau);
CREATE INDEX idx_classes_semestre ON classes(semestre);
CREATE INDEX idx_classes_responsable_id ON classes(responsable_id);
CREATE INDEX idx_classes_deleted_at ON classes(deleted_at);


CREATE TABLE IF NOT EXISTS modules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    code_module VARCHAR(50) NOT NULL UNIQUE COMMENT 'Code unique du module',
    titre VARCHAR(200) NOT NULL COMMENT 'Titre/Libellé du module',
    description LONGTEXT COMMENT 'Description détaillée du module',
    niveau INT NOT NULL COMMENT 'Niveau/Année du module (1, 2, 3, etc.)',
    semestre INT COMMENT 'Semestre du module (1, 2, 3, 4, etc.)',
    filiere_id INT UNSIGNED COMMENT 'Référence à la filière (FK optionnelle)',
    credit_ects INT DEFAULT 0 COMMENT 'Crédits ECTS',
    volume_horaire INT COMMENT 'Volume horaire total en heures',
    type_module ENUM('Majeur', 'Mineur', 'Transversal', 'Libre') DEFAULT 'Majeur' COMMENT 'Type de module',
    responsable_id INT UNSIGNED COMMENT 'ID de l''enseignant responsable (FK)',
    deleted_at DATETIME NULL DEFAULT NULL COMMENT 'Soft delete',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE,
    FOREIGN KEY (responsable_id) REFERENCES enseignants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des modules d''enseignement';


CREATE INDEX idx_modules_code_module ON modules(code_module);
CREATE INDEX idx_modules_filiere_id ON modules(filiere_id);
CREATE INDEX idx_modules_niveau ON modules(niveau);
CREATE INDEX idx_modules_semestre ON modules(semestre);
CREATE INDEX idx_modules_responsable_id ON modules(responsable_id);
CREATE INDEX idx_modules_type ON modules(type_module);
CREATE INDEX idx_modules_deleted_at ON modules(deleted_at);


CREATE TABLE IF NOT EXISTS elements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    code_element VARCHAR(50) NOT NULL UNIQUE COMMENT 'Code unique de l''élément',
    titre VARCHAR(200) NOT NULL COMMENT 'Titre/Libellé de l''élément',
    description LONGTEXT COMMENT 'Description de l''élément (matière)',
    module_id INT UNSIGNED NOT NULL COMMENT 'Référence au module (FK)',
    type_element ENUM('Cours', 'TP', 'TD', 'Projet', 'Séminaire') DEFAULT 'Cours' COMMENT 'Type de cours',
    credit_ects INT DEFAULT 0 COMMENT 'Crédits ECTS',
    volume_horaire INT COMMENT 'Volume horaire en heures',
    volume_cours INT COMMENT 'Heures de cours théorique',
    volume_tp INT COMMENT 'Heures de travaux pratiques',
    volume_td INT COMMENT 'Heures de travaux dirigés',
    enseignant_id INT UNSIGNED COMMENT 'ID de l''enseignant (FK)',
    evaluation_type ENUM('Examen', 'Contrôle', 'Projet', 'Participation', 'Mixte') DEFAULT 'Examen' COMMENT 'Type d''évaluation',
    poids_cc DECIMAL(5,2) DEFAULT 30.00 COMMENT 'Poids du contrôle continu (%)',
    poids_examen DECIMAL(5,2) DEFAULT 70.00 COMMENT 'Poids de l''examen final (%)',
    note_min_passage DECIMAL(5,2) DEFAULT 10.00 COMMENT 'Note minimale pour valider',
    prerequis VARCHAR(255) COMMENT 'Éléments préalables',
    deleted_at DATETIME NULL DEFAULT NULL COMMENT 'Soft delete',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des éléments (matières) d''enseignement';


CREATE INDEX idx_elements_code_element ON elements(code_element);
CREATE INDEX idx_elements_module_id ON elements(module_id);
CREATE INDEX idx_elements_type_element ON elements(type_element);
CREATE INDEX idx_elements_enseignant_id ON elements(enseignant_id);
CREATE INDEX idx_elements_deleted_at ON elements(deleted_at);

CREATE TABLE IF NOT EXISTS classe_module_relation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique',
    classe_id INT UNSIGNED NOT NULL COMMENT 'Référence à la classe (FK)',
    module_id INT UNSIGNED NOT NULL COMMENT 'Référence au module (FK)',
    annee_academique VARCHAR(20) NOT NULL COMMENT 'Année académique (ex: 2025-2026)',
    statut ENUM('Actif', 'Archivé', 'Annulé') DEFAULT 'Actif' COMMENT 'Statut de la relation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY uk_classe_module (classe_id, module_id, annee_academique),
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Relation Many-to-Many entre classes et modules';


CREATE INDEX idx_classe_module_classe_id ON classe_module_relation(classe_id);
CREATE INDEX idx_classe_module_module_id ON classe_module_relation(module_id);
CREATE INDEX idx_classe_module_annee ON classe_module_relation(annee_academique);


CREATE OR REPLACE VIEW vue_structure_pedagogique AS
SELECT 
    f.id as filiere_id,
    f.alias as filiere_alias,
    f.intitule as filiere_intitule,
    f.code_filiere,
    c.id as classe_id,
    c.code_classe,
    c.libelle as classe_libelle,
    c.niveau,
    c.semestre,
    c.effectif_reel,
    m.id as module_id,
    m.code_module,
    m.titre as module_titre,
    m.credit_ects,
    e.id as element_id,
    e.code_element,
    e.titre as element_titre,
    e.type_element,
    e.volume_horaire,
    ens.id as enseignant_id,
    CONCAT(ens.prenom, ' ', ens.nom) as enseignant_nom
FROM filieres f
LEFT JOIN classes c ON f.id = c.filiere_id AND c.deleted_at IS NULL
LEFT JOIN classe_module_relation cmr ON c.id = cmr.classe_id AND cmr.statut = 'Actif'
LEFT JOIN modules m ON cmr.module_id = m.id AND m.deleted_at IS NULL
LEFT JOIN elements e ON m.id = e.module_id AND e.deleted_at IS NULL
LEFT JOIN enseignants ens ON e.enseignant_id = ens.id AND ens.deleted_at IS NULL
WHERE f.deleted_at IS NULL
ORDER BY f.alias, c.code_classe, m.code_module, e.code_element;


CREATE OR REPLACE VIEW vue_classes_actives AS
SELECT 
    c.id,
    c.code_classe,
    c.libelle,
    c.niveau,
    c.semestre,
    c.effectif_reel,
    c.effectif_max,
    f.alias as filiere_alias,
    f.intitule as filiere_intitule,
    CONCAT(resp.prenom, ' ', resp.nom) as responsable_nom,
    resp.email as responsable_email,
    resp.telephone as responsable_tel,
    c.created_at,
    c.updated_at
FROM classes c
LEFT JOIN filieres f ON c.filiere_id = f.id AND f.deleted_at IS NULL
LEFT JOIN enseignants resp ON c.responsable_id = resp.id AND resp.deleted_at IS NULL
WHERE c.deleted_at IS NULL
ORDER BY f.alias, c.code_classe;


CREATE OR REPLACE VIEW vue_modules_par_classe AS
SELECT 
    c.id as classe_id,
    c.code_classe,
    c.niveau,
    c.semestre,
    m.id as module_id,
    m.code_module,
    m.titre as module_titre,
    m.credit_ects,
    m.volume_horaire,
    m.type_module,
    COUNT(e.id) as nb_elements,
    GROUP_CONCAT(CONCAT(e.titre, ' (', e.type_element, ')') SEPARATOR ', ') as elements_list,
    cmr.annee_academique,
    cmr.statut
FROM classes c
LEFT JOIN classe_module_relation cmr ON c.id = cmr.classe_id AND cmr.statut = 'Actif'
LEFT JOIN modules m ON cmr.module_id = m.id AND m.deleted_at IS NULL
LEFT JOIN elements e ON m.id = e.module_id AND e.deleted_at IS NULL
WHERE c.deleted_at IS NULL
GROUP BY c.id, m.id, cmr.id
ORDER BY c.code_classe, m.code_module;


CREATE OR REPLACE VIEW vue_elements_par_enseignant AS
SELECT 
    ens.id as enseignant_id,
    CONCAT(ens.prenom, ' ', ens.nom) as enseignant_nom,
    ens.email,
    ens.telephone,
    ens.specialite,
    e.id as element_id,
    e.code_element,
    e.titre as element_titre,
    e.type_element,
    m.id as module_id,
    m.code_module,
    m.titre as module_titre,
    m.credit_ects,
    c.code_classe,
    c.niveau,
    f.alias as filiere_alias,
    COUNT(et.id) as nb_etudiants_potentiels
FROM enseignants ens
LEFT JOIN elements e ON ens.id = e.enseignant_id AND e.deleted_at IS NULL
LEFT JOIN modules m ON e.module_id = m.id AND m.deleted_at IS NULL
LEFT JOIN classe_module_relation cmr ON m.id = cmr.module_id AND cmr.statut = 'Actif'
LEFT JOIN classes c ON cmr.classe_id = c.id AND c.deleted_at IS NULL
LEFT JOIN filieres f ON c.filiere_id = f.id AND f.deleted_at IS NULL
LEFT JOIN etudiants et ON c.id = (SELECT id FROM classes WHERE id = c.id) AND et.deleted_at IS NULL
WHERE ens.deleted_at IS NULL
GROUP BY ens.id, e.id
ORDER BY ens.nom, e.code_element;



CREATE OR REPLACE VIEW vue_historique_connexions AS
SELECT 
    lc.id,
    u.id as utilisateur_id,
    u.login,
    u.role,
    lc.adresse_ip,
    lc.date_heure,
    lc.type_action,
    lc.statut,
    lc.user_agent,
    lc.duree_session,
    lc.message_erreur,
    DATE_FORMAT(lc.date_heure, '%d/%m/%Y %H:%i:%s') as date_heure_formatee
FROM logs_connexions lc
LEFT JOIN utilisateurs u ON lc.utilisateur_id = u.id
ORDER BY lc.date_heure DESC;


CREATE OR REPLACE VIEW vue_etudiants_actifs AS
SELECT 
    e.id,
    e.utilisateur_id,
    u.login,
    u.enabled,
    u.locked,
    CONCAT(e.prenom_fr, ' ', e.nom_fr) as nom_complet_fr,
    CONCAT(e.prenom_ar, ' ', e.nom_ar) as nom_complet_ar,
    e.email,
    e.telephone,
    e.massar_id,
    e.cin,
    e.date_naissance,
    e.niveau_actuel,
    e.filiere,
    e.classe,
    e.date_inscription,
    e.created_at,
    e.updated_at
FROM etudiants e
LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
WHERE e.deleted_at IS NULL
ORDER BY e.nom_fr, e.prenom_fr;

CREATE OR REPLACE VIEW vue_historique_modifications_etudiants AS
SELECT 
    lm.id,
    lm.admin_id,
    u.login as admin_login,
    lm.etudiant_id,
    CONCAT(e.prenom_fr, ' ', e.nom_fr) as etudiant_nom,
    e.massar_id,
    lm.champ_modifie,
    lm.ancienne_valeur,
    lm.nouvelle_valeur,
    lm.type_modification,
    lm.adresse_ip,
    lm.raison_modification,
    lm.date_action,
    DATE_FORMAT(lm.date_action, '%d/%m/%Y %H:%i:%s') as date_action_formatee
FROM logs_modifications lm
LEFT JOIN utilisateurs u ON lm.admin_id = u.id
LEFT JOIN etudiants e ON lm.etudiant_id = e.id
ORDER BY lm.date_action DESC;

DELIMITER //

CREATE PROCEDURE IF NOT EXISTS sp_enregistrer_connexion(
    IN p_utilisateur_id INT UNSIGNED,
    IN p_login VARCHAR(100),
    IN p_role VARCHAR(50),
    IN p_adresse_ip VARCHAR(45),
    IN p_type_action VARCHAR(50),
    IN p_user_agent VARCHAR(500),
    IN p_statut VARCHAR(50),
    IN p_message_erreur VARCHAR(255)
)
BEGIN
    INSERT INTO logs_connexions (
        utilisateur_id,
        login,
        role,
        adresse_ip,
        type_action,
        user_agent,
        statut,
        message_erreur,
        date_heure
    ) VALUES (
        p_utilisateur_id,
        p_login,
        p_role,
        p_adresse_ip,
        p_type_action,
        p_user_agent,
        p_statut,
        p_message_erreur,
        NOW()
    );
END //

CREATE PROCEDURE IF NOT EXISTS sp_enregistrer_modification_etudiant(
    IN p_admin_id INT UNSIGNED,
    IN p_etudiant_id INT UNSIGNED,
    IN p_champ_modifie VARCHAR(100),
    IN p_ancienne_valeur LONGTEXT,
    IN p_nouvelle_valeur LONGTEXT,
    IN p_type_modification VARCHAR(50),
    IN p_adresse_ip VARCHAR(45),
    IN p_user_agent VARCHAR(500),
    IN p_raison_modification VARCHAR(500)
)
BEGIN
    INSERT INTO logs_modifications (
        admin_id,
        etudiant_id,
        champ_modifie,
        ancienne_valeur,
        nouvelle_valeur,
        type_modification,
        adresse_ip,
        user_agent,
        raison_modification,
        date_action
    ) VALUES (
        p_admin_id,
        p_etudiant_id,
        p_champ_modifie,
        p_ancienne_valeur,
        p_nouvelle_valeur,
        p_type_modification,
        p_adresse_ip,
        p_user_agent,
        p_raison_modification,
        NOW()
    );
END //


CREATE PROCEDURE IF NOT EXISTS sp_soft_delete_etudiant(
    IN p_admin_id INT UNSIGNED,
    IN p_etudiant_id INT UNSIGNED,
    IN p_adresse_ip VARCHAR(45),
    IN p_user_agent VARCHAR(500),
    IN p_raison_suppression VARCHAR(500)
)
BEGIN
    DECLARE v_old_deleted_at DATETIME;
    

    SELECT deleted_at INTO v_old_deleted_at 
    FROM etudiants 
    WHERE id = p_etudiant_id;
    

    UPDATE etudiants 
    SET deleted_at = NOW() 
    WHERE id = p_etudiant_id 
    AND deleted_at IS NULL;
    

    IF ROW_COUNT() > 0 THEN
        CALL sp_enregistrer_modification_etudiant(
            p_admin_id,
            p_etudiant_id,
            'deleted_at',
            v_old_deleted_at,
            NOW(),
            'delete',
            p_adresse_ip,
            p_user_agent,
            p_raison_suppression
        );
    END IF;
END //


CREATE PROCEDURE IF NOT EXISTS sp_restore_etudiant(
    IN p_admin_id INT UNSIGNED,
    IN p_etudiant_id INT UNSIGNED,
    IN p_adresse_ip VARCHAR(45),
    IN p_user_agent VARCHAR(500),
    IN p_raison_restauration VARCHAR(500)
)
BEGIN
    DECLARE v_old_deleted_at DATETIME;
    

    SELECT deleted_at INTO v_old_deleted_at 
    FROM etudiants 
    WHERE id = p_etudiant_id;
    

    UPDATE etudiants 
    SET deleted_at = NULL 
    WHERE id = p_etudiant_id 
    AND deleted_at IS NOT NULL;

    IF ROW_COUNT() > 0 THEN
        CALL sp_enregistrer_modification_etudiant(
            p_admin_id,
            p_etudiant_id,
            'deleted_at',
            v_old_deleted_at,
            NULL,
            'restore',
            p_adresse_ip,
            p_user_agent,
            p_raison_restauration
        );
    END IF;
END //

DELIMITER ;


INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet) 
VALUES (
    'admin',
    '$2y$10$92IXUNpkm9kgyS9xgKnJVuPvMKMXPOcQCcqxRa/bfXA.nUbKNEh3O',
    'Administrateur',
    TRUE,
    FALSE,
    'admin@gestion-absences.local',
    'Administrateur Système'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;


INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet) 
VALUES (
    'prof',
    '$2y$10$LCfW.5D.K0LPcjVJC7fZ1OJ3x3bQmYv9bNV.Q8bQLqh5eIV1cU0Ea',
    'Enseignant',
    TRUE,
    FALSE,
    'prof@gestion-absences.local',
    'Professeur Principal'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;


INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet) 
VALUES (
    'student',
    '$2y$10$F1PsCqJX1L7Hh5khwN/zR.7gu/lzrCXsM5w7Io6XeH7dB3OFjVRIi',
    'Etudiant',
    TRUE,
    FALSE,
    'student@gestion-absences.local',
    'Étudiant Exemple'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

SET FOREIGN_KEY_CHECKS = 1;

