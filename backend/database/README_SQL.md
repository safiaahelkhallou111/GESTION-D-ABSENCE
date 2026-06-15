# 📊 Script SQL - Gestion des Absences

## 📋 Vue d'ensemble

Ce script crée une base de données complète pour un **système de gestion des absences** avec:
- ✅ Gestion des utilisateurs avec rôles (Administrateur, Enseignant, Étudiant)
- ✅ Suivi complet des logs de connexion
- ✅ Gestion des étudiants et enseignants
- ✅ Enregistrement des absences
- ✅ Vues et procédures stockées pour analyses

**Caractéristiques techniques:**
- 🔧 **Engine:** InnoDB (transactions, clés étrangères)
- 🌍 **Charset:** utf8mb4 (support Unicode complet)
- 🔐 **Sécurité:** Mots de passe hashés BCRYPT

---

## 📁 Structure des tables

### 1️⃣ Table `utilisateurs`

Stocke les informations des utilisateurs du système.

```sql
CREATE TABLE utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Administrateur', 'Enseignant', 'Etudiant'),
    enabled BOOLEAN DEFAULT TRUE,
    locked BOOLEAN DEFAULT FALSE,
    email VARCHAR(100),
    nom_complet VARCHAR(255),
    derniere_connexion DATETIME,
    tentatives_connexion INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Colonnes:**

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique auto-incrémenté |
| `login` | VARCHAR(100) | Nom d'utilisateur (unique et indexé) |
| `password` | VARCHAR(255) | Mot de passe hashé BCRYPT |
| `role` | ENUM | Rôle de l'utilisateur (3 choix) |
| `enabled` | BOOLEAN | Compte activé par défaut |
| `locked` | BOOLEAN | Compte verrouillé après tentatives |
| `email` | VARCHAR(100) | Adresse email |
| `nom_complet` | VARCHAR(255) | Nom complet de l'utilisateur |
| `derniere_connexion` | DATETIME | Suivi de l'activité |
| `tentatives_connexion` | INT | Pour la sécurité (brute force) |
| `created_at` | TIMESTAMP | Date d'insertion |
| `updated_at` | TIMESTAMP | Date de modification |

**Index:**
```sql
idx_utilisateurs_login
idx_utilisateurs_role
idx_utilisateurs_enabled
idx_utilisateurs_locked
idx_utilisateurs_email
```

---

### 2️⃣ Table `logs_connexions`

Enregistre chaque tentative de connexion et activité utilisateur.

```sql
CREATE TABLE logs_connexions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED,
    login VARCHAR(100) NOT NULL,
    role VARCHAR(50),
    adresse_ip VARCHAR(45) NOT NULL,
    date_heure DATETIME DEFAULT CURRENT_TIMESTAMP,
    pages_visitees LONGTEXT,
    type_action ENUM('login', 'logout', 'page_visit', 'failed_login', 'locked', 'disabled'),
    user_agent VARCHAR(500),
    dispositif VARCHAR(100),
    duree_session INT,
    statut ENUM('success', 'failed', 'expired', 'locked'),
    message_erreur VARCHAR(255),
    
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);
```

**Colonnes principales:**

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique du log |
| `utilisateur_id` | INT UNSIGNED | Référence à l'utilisateur (FK) |
| `login` | VARCHAR(100) | Login au moment de la connexion |
| `adresse_ip` | VARCHAR(45) | IPv4 ou IPv6 du client |
| `date_heure` | DATETIME | Timestamp exact de l'action |
| `pages_visitees` | LONGTEXT | Historique en JSON |
| `type_action` | ENUM | Type de l'action (6 types) |
| `user_agent` | VARCHAR(500) | Navigateur/Client utilisé |
| `dispositif` | VARCHAR(100) | Type (mobile, desktop, tablet) |
| `duree_session` | INT | Durée en secondes |
| `statut` | ENUM | Résultat (success, failed, etc.) |
| `message_erreur` | VARCHAR(255) | Détail en cas d'erreur |

**Index:**
```sql
idx_logs_utilisateur_id      -- Recherches par utilisateur
idx_logs_date_heure          -- Recherches par date
idx_logs_adresse_ip          -- Recherches par IP
idx_logs_type_action         -- Filtre par type d'action
idx_logs_statut              -- Filtre par statut
idx_logs_utilisateur_date    -- Index composite
```

---

### 3️⃣ Table `etudiants`

Informations détaillées des étudiants.

```sql
CREATE TABLE etudiants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
    nom_fr VARCHAR(100) NOT NULL,
    nom_ar VARCHAR(100),
    massar VARCHAR(20) UNIQUE NOT NULL,
    cin VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    filiere VARCHAR(100) NOT NULL,
    classe VARCHAR(50),
    date_inscription DATE,
    tel_contact VARCHAR(20),
    adresse_contact VARCHAR(255),
    
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
```

---

### 4️⃣ Table `absences`

Enregistrement des absences des étudiants.

```sql
CREATE TABLE absences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT UNSIGNED NOT NULL,
    date_absence DATE NOT NULL,
    justifiee BOOLEAN DEFAULT FALSE,
    justification TEXT,
    enregistree_par INT UNSIGNED,
    heure_debut TIME,
    heure_fin TIME,
    type_absence ENUM('full_day', 'morning', 'afternoon', 'partial'),
    
    UNIQUE KEY (etudiant_id, date_absence),
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (enregistree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
);
```

---

### 5️⃣ Table `enseignants`

Informations détaillées des enseignants.

```sql
CREATE TABLE enseignants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
    nom_fr VARCHAR(100) NOT NULL,
    nom_ar VARCHAR(100),
    specialite VARCHAR(100),
    numero_employe VARCHAR(50) UNIQUE,
    tel_contact VARCHAR(20),
    bureau VARCHAR(50),
    date_embauche DATE,
    
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
```

---

## 🔍 Vues SQL

### Vue: `vue_historique_connexions`

Permet de consulter l'historique formaté des connexions:

```sql
SELECT 
    id,
    utilisateur_id,
    login,
    role,
    adresse_ip,
    date_heure,
    type_action,
    statut,
    user_agent,
    duree_session,
    message_erreur,
    date_heure_formatee
FROM vue_historique_connexions
ORDER BY date_heure DESC;
```

---

## 🔧 Procédures Stockées

### `sp_enregistrer_connexion()`

Enregistre automatiquement une tentative de connexion:

```php
CALL sp_enregistrer_connexion(
    p_utilisateur_id = 1,
    p_login = 'admin',
    p_role = 'Administrateur',
    p_adresse_ip = '192.168.1.1',
    p_type_action = 'login',
    p_user_agent = 'Mozilla/5.0...',
    p_statut = 'success',
    p_message_erreur = NULL
);
```

---

## 👤 Utilisateurs d'initialisation

Le script crée 3 utilisateurs d'exemple:

### 1. Administrateur
```
Login: admin
Mot de passe: admin123
Rôle: Administrateur
Email: admin@gestion-absences.local
```

### 2. Enseignant
```
```
Login: prof
Mot de passe: prof2026
Rôle: Enseignant
Email: prof@gestion-absences.local
```

### 3. Étudiant(s)
```
Login: student1 – student5
Mot de passe: student123
Rôle: Étudiant
Email: student1@demo.local – student5@demo.local
```
```

⚠️ **IMPORTANT:** Changez les mots de passe par défaut en production!

---

## 🚀 Installation

### 1. Exécuter le script SQL

```bash
# Via MySQL CLI
mysql -u root -p < gestion_absences.sql

# Via phpMyAdmin
1. Allez dans "Importer"
2. Sélectionnez le fichier gestion_absences.sql
3. Cliquez sur "Exécuter"
```

### 2. Vérifier la création

```sql
-- Vérifier les tables
SHOW TABLES;

-- Vérifier les utilisateurs
SELECT login, role, enabled, locked FROM utilisateurs;

-- Vérifier les logs
SELECT * FROM logs_connexions LIMIT 10;
```

---

## 📊 Requêtes utiles

### Compter les connexions réussies par jour

```sql
SELECT 
    DATE(date_heure) as jour,
    COUNT(*) as nb_connexions
FROM logs_connexions
WHERE type_action = 'login' AND statut = 'success'
GROUP BY DATE(date_heure)
ORDER BY jour DESC;
```

### Lister les tentatives échouées

```sql
SELECT 
    login,
    adresse_ip,
    date_heure,
    message_erreur
FROM logs_connexions
WHERE statut = 'failed'
ORDER BY date_heure DESC
LIMIT 50;
```

### Identifier les IPs suspectes

```sql
SELECT 
    adresse_ip,
    COUNT(*) as nb_tentatives,
    COUNT(DISTINCT login) as nb_utilisateurs
FROM logs_connexions
WHERE statut = 'failed'
AND date_heure > DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY adresse_ip
HAVING nb_tentatives > 5
ORDER BY nb_tentatives DESC;
```

### Absences par étudiant sur une période

```sql
SELECT 
    e.nom_fr,
    e.massar,
    e.filiere,
    COUNT(a.id) as nb_absences,
    SUM(CASE WHEN a.justifiee = TRUE THEN 1 ELSE 0 END) as nb_justifiees,
    SUM(CASE WHEN a.justifiee = FALSE THEN 1 ELSE 0 END) as nb_injustifiees
FROM absences a
JOIN etudiants e ON a.etudiant_id = e.id
WHERE a.date_absence BETWEEN '2026-01-01' AND '2026-12-31'
GROUP BY a.etudiant_id
ORDER BY nb_absences DESC;
```

---

## 🔐 Sécurité

### Points de sécurité

✅ **Engine InnoDB** - Support des transactions ACID  
✅ **Clés étrangères** - Intégrité référentielle  
✅ **Constraints UNIQUE** - Pas de doublons  
✅ **Charset utf8mb4** - Prévention des erreurs d'encodage  
✅ **Mots de passe BCRYPT** - Hachage sécurisé  
✅ **Tracking complet** - Audit trail des connexions  
✅ **Statuts de compte** - Gestion des comptes verrouillés/désactivés  

### À faire en production

- [ ] Ajouter une limite de tentatives de connexion (brute force protection)
- [ ] Configurer les sauvegardes automatiques
- [ ] Mettre en place la réplication/failover
- [ ] Ajouter une archivage des anciens logs
- [ ] Chiffrer les données sensibles
- [ ] Configurer les permissions MySQL par utilisateur
- [ ] Mettre en place une politique de rétention des données (RGPD)

---

## 📝 Gestion de la rétention des logs

### Archiver les logs de plus de 1 an

```sql
-- Créer une table d'archive
CREATE TABLE logs_connexions_archive LIKE logs_connexions;

-- Déplacer les anciens logs
INSERT INTO logs_connexions_archive 
SELECT * FROM logs_connexions 
WHERE date_heure < DATE_SUB(NOW(), INTERVAL 1 YEAR);

-- Supprimer les logs archivés
DELETE FROM logs_connexions 
WHERE date_heure < DATE_SUB(NOW(), INTERVAL 1 YEAR);
```

### Nettoyer les tentatives échouées anciennes (>30 jours)

```sql
DELETE FROM logs_connexions 
WHERE statut = 'failed' 
AND date_heure < DATE_SUB(NOW(), INTERVAL 30 DAY);
```

---

## 🐛 Dépannage

### Erreur: "Charset utf8mb4 non supporté"
```sql
-- Vérifier le support
SHOW CHARSET LIKE 'utf8mb4';

-- Mettre à jour si nécessaire
ALTER DATABASE gestion_absences CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Erreur: "Clé étrangère impossible"
```sql
-- Vérifier le mode des clés étrangères
SHOW VARIABLES LIKE 'foreign_key_checks';

-- Activer si nécessaire
SET FOREIGN_KEY_CHECKS = 1;
```

### Performance lente des logs
```sql
-- Ajouter des partitions par date
ALTER TABLE logs_connexions 
PARTITION BY RANGE (YEAR(date_heure)) (
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p2026 VALUES LESS THAN (2027)
);
```

---

## 📞 Génération des hashs

Pour créer de nouveaux utilisateurs avec des mots de passe:

```php
<?php
// Générer un hash BCRYPT
$password = 'mon_mot_de_passe';
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

// Insérer en base
$sql = "INSERT INTO utilisateurs (login, password, role) 
        VALUES ('user123', ?, 'Etudiant')";
// ...
?>
```

---

**Date:** 2026-05-19  
**Version:** 1.0  
**Moteur:** MySQL 5.7+ / 8.0+
