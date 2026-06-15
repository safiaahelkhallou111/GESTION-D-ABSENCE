

SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE absences
  MODIFY COLUMN type_seance ENUM('Cours','TP','TD','Visite') NOT NULL DEFAULT 'Cours';

CREATE TABLE IF NOT EXISTS demandes_permission (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id   INT UNSIGNED NOT NULL,
    enseignant_id INT UNSIGNED NOT NULL,
    element_id    INT UNSIGNED NULL,
    date_seance   DATE NOT NULL           COMMENT 'Date de la séance concernée',
    message       TEXT NOT NULL           COMMENT 'Message de l''étudiant',
    statut        ENUM('en_attente','approuvee','refusee') NOT NULL DEFAULT 'en_attente',
    reponse       TEXT NULL               COMMENT 'Réponse de l''enseignant',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id)   REFERENCES etudiants(id)   ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE,
    FOREIGN KEY (element_id)    REFERENCES elements(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Demandes de permission d''absence (étudiant → enseignant)';

CREATE INDEX IF NOT EXISTS idx_dp_etudiant   ON demandes_permission(etudiant_id);
CREATE INDEX IF NOT EXISTS idx_dp_enseignant ON demandes_permission(enseignant_id);
CREATE INDEX IF NOT EXISTS idx_dp_statut     ON demandes_permission(statut);


CREATE TABLE IF NOT EXISTS reclamations (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    absence_id  INT UNSIGNED NOT NULL,
    etudiant_id INT UNSIGNED NOT NULL,
    message     TEXT NOT NULL             COMMENT 'Message de réclamation',
    statut      ENUM('en_attente','traitee','refusee') NOT NULL DEFAULT 'en_attente',
    reponse_admin TEXT NULL               COMMENT 'Réponse de l''administrateur',
    admin_id    INT UNSIGNED NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (absence_id)  REFERENCES absences(id)      ON DELETE CASCADE,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id)     ON DELETE CASCADE,
    FOREIGN KEY (admin_id)    REFERENCES utilisateurs(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Réclamations d''absence (étudiant → administrateur)';

CREATE INDEX IF NOT EXISTS idx_recl_absence  ON reclamations(absence_id);
CREATE INDEX IF NOT EXISTS idx_recl_etudiant ON reclamations(etudiant_id);
CREATE INDEX IF NOT EXISTS idx_recl_statut   ON reclamations(statut);

CREATE TABLE IF NOT EXISTS notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT UNSIGNED NOT NULL,
    type            ENUM('permission','reclamation','avertissement','info') NOT NULL DEFAULT 'info',
    titre           VARCHAR(255) NOT NULL,
    message         TEXT NOT NULL,
    lien            VARCHAR(255) NULL,
    lue             BOOLEAN NOT NULL DEFAULT FALSE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Notifications in-app';

CREATE INDEX IF NOT EXISTS idx_notif_user ON notifications(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_notif_lue  ON notifications(lue);


CREATE TABLE IF NOT EXISTS app_config (
    cle         VARCHAR(100) PRIMARY KEY,
    valeur      VARCHAR(500) NOT NULL,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Paramètres de configuration de l''application';


INSERT INTO app_config (cle, valeur, description) VALUES
    ('seuil_annulation_heures',    '24', 'Délai maximum en heures pour qu''un enseignant annule une absence'),
    ('seuil_avertissement_absences', '3', 'Nombre d''absences par matière déclenchant un avertissement étudiant')
ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), description = VALUES(description);

SET FOREIGN_KEY_CHECKS = 1;
