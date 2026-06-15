-- Seed test data for verification of joins
-- Date: 2026-05-19
USE gestion_absences;

-- 1) Ensure admin user exists (reuse existing bcrypt hash)
INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES (
  'admin',
  '$2y$10$92IXUNpkm9kgyS9xgKnJVuPvMKMXPOcQCcqxRa/bfXA.nUbKNEh3O',
  'Administrateur', TRUE, FALSE, 'admin@gestion-absences.local', 'Administrateur Système'
) ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- 2) Ensure teacher account exists (used as coordinateur/responsable)
INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES (
  'prof',
  '$2y$10$LCfW.5D.K0LPcjVJC7fZ1OJ3x3bQmYv9bNV.Q8bQLqh5eIV1cU0Ea',
  'Enseignant', TRUE, FALSE, 'prof@gestion-absences.local', 'Professeur Principal'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- 3) Create enseignants row for 'prof' (idempotent)
INSERT INTO enseignants (utilisateur_id, nom, prenom, cin, email, telephone, specialite, numero_employe)
VALUES (
  (SELECT id FROM utilisateurs WHERE login='prof'),
  'Ben', 'Ahmed', 'PROF-CIN-001', 'prof@gestion-absences.local', '+212600000001', 'Informatique', 'EMP-0001'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- 4) Create a filière and a class for the test group
INSERT INTO filieres (alias, intitule, code_filiere, coordinateur_id, duree_etudes, nombre_semestres, niveau_etude)
VALUES (
  'GI', 'Génie Informatique', 'GI-2026',
  (SELECT id FROM enseignants WHERE utilisateur_id = (SELECT id FROM utilisateurs WHERE login='prof')),
  3, 6, 'Bac+3'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO classes (filiere_id, code_classe, libelle, niveau, semestre, effectif_max, responsable_id, salle_principale)
VALUES (
  (SELECT id FROM filieres WHERE alias='GI'),
  'GI-1-A', 'Génie Informatique - 1ère année - Groupe A', 1, 1, 50,
  (SELECT id FROM enseignants WHERE utilisateur_id = (SELECT id FROM utilisateurs WHERE login='prof')),
  'Amphi A'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- 5) Create 5 student users and etudiants rows
-- Use the same sample bcrypt password used elsewhere for convenience
SET @pwd = '$2y$10$F1PsCqJX1L7Hh5khwN/zR.7gu/lzrCXsM5w7Io6XeH7dB3OFjVRIi';

-- Helper: insert user and etudiant for each student
INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES ('student1', @pwd, 'Etudiant', TRUE, FALSE, 'student1@demo.local', 'Etudiant 1')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES ('student2', @pwd, 'Etudiant', TRUE, FALSE, 'student2@demo.local', 'Etudiant 2')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES ('student3', @pwd, 'Etudiant', TRUE, FALSE, 'student3@demo.local', 'Etudiant 3')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES ('student4', @pwd, 'Etudiant', TRUE, FALSE, 'student4@demo.local', 'Etudiant 4')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO utilisateurs (login, password, role, enabled, locked, email, nom_complet)
VALUES ('student5', @pwd, 'Etudiant', TRUE, FALSE, 'student5@demo.local', 'Etudiant 5')
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- Insert corresponding etudiants rows
INSERT INTO etudiants (utilisateur_id, nom_fr, prenom_fr, massar_id, cin, email, telephone, date_naissance, niveau_actuel, filiere, classe, date_inscription, adresse_contact)
VALUES (
  (SELECT id FROM utilisateurs WHERE login='student1'), 'El', 'Youssef', 'MASSAR0001', 'CIN0001', 'student1@demo.local', '+212600000011', '2004-01-10', '1ère année', 'GI', 'GI-1-A', CURDATE(), 'Rue Exemple 1'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO etudiants (utilisateur_id, nom_fr, prenom_fr, massar_id, cin, email, telephone, date_naissance, niveau_actuel, filiere, classe, date_inscription, adresse_contact)
VALUES (
  (SELECT id FROM utilisateurs WHERE login='student2'), 'Ou', 'Sara', 'MASSAR0002', 'CIN0002', 'student2@demo.local', '+212600000012', '2004-02-12', '1ère année', 'GI', 'GI-1-A', CURDATE(), 'Rue Exemple 2'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO etudiants (utilisateur_id, nom_fr, prenom_fr, massar_id, cin, email, telephone, date_naissance, niveau_actuel, filiere, classe, date_inscription, adresse_contact)
VALUES (
  (SELECT id FROM utilisateurs WHERE login='student3'), 'Ma', 'Ibrahim', 'MASSAR0003', 'CIN0003', 'student3@demo.local', '+212600000013', '2004-03-15', '1ère année', 'GI', 'GI-1-A', CURDATE(), 'Rue Exemple 3'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO etudiants (utilisateur_id, nom_fr, prenom_fr, massar_id, cin, email, telephone, date_naissance, niveau_actuel, filiere, classe, date_inscription, adresse_contact)
VALUES (
  (SELECT id FROM utilisateurs WHERE login='student4'), 'Sa', 'Khadija', 'MASSAR0004', 'CIN0004', 'student4@demo.local', '+212600000014', '2004-04-20', '1ère année', 'GI', 'GI-1-A', CURDATE(), 'Rue Exemple 4'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

INSERT INTO etudiants (utilisateur_id, nom_fr, prenom_fr, massar_id, cin, email, telephone, date_naissance, niveau_actuel, filiere, classe, date_inscription, adresse_contact)
VALUES (
  (SELECT id FROM utilisateurs WHERE login='student5'), 'Ba', 'Omar', 'MASSAR0005', 'CIN0005', 'student5@demo.local', '+212600000015', '2004-05-25', '1ère année', 'GI', 'GI-1-A', CURDATE(), 'Rue Exemple 5'
)
ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP;

-- 6) Quick select to verify joins (for manual testing)
-- Vérifier la jointure entre classes, filieres, etudiants et utilisateurs
SELECT e.id as etudiant_id, u.login as login, CONCAT(e.prenom_fr, ' ', e.nom_fr) as nom, e.massar_id, e.cin,
       e.filiere, e.classe, c.code_classe, f.alias as filiere_alias,
       CONCAT(ens.prenom, ' ', ens.nom) as responsable_nom
FROM etudiants e
LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
LEFT JOIN classes c ON c.code_classe = e.classe
LEFT JOIN filieres f ON f.alias = e.filiere
LEFT JOIN enseignants ens ON c.responsable_id = ens.id
WHERE e.filiere = 'GI' AND e.classe = 'GI-1-A'
ORDER BY e.id;
