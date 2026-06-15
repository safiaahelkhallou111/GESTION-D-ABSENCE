# 📚 Documentation - Table Etudiants & Logs Modifications

## 📋 Table `etudiants`

Table complète pour gérer les informations détaillées des étudiants avec support du **soft delete**.

### Structure

```sql
CREATE TABLE etudiants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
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
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Colonnes détaillées

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique auto-incrémenté |
| `utilisateur_id` | INT UNSIGNED | Référence à l'utilisateur (lié au compte de connexion) |
| `nom_fr` | VARCHAR(100) | Nom de famille en français |
| `prenom_fr` | VARCHAR(100) | Prénom en français |
| `nom_ar` | VARCHAR(100) | Nom de famille en arabe |
| `prenom_ar` | VARCHAR(100) | Prénom en arabe |
| `massar_id` | VARCHAR(20) | Numéro MASSAR (identifiant national Maroc) - UNIQUE |
| `cin` | VARCHAR(20) | Numéro de carte d'identité - UNIQUE |
| `email` | VARCHAR(100) | Adresse email - UNIQUE |
| `telephone` | VARCHAR(20) | Numéro de téléphone |
| `date_naissance` | DATE | Date de naissance |
| `niveau_actuel` | VARCHAR(50) | Niveau académique (ex: "1ère année", "2ème année") |
| `filiere` | VARCHAR(100) | Filière d'études (ex: "Informatique", "Gestion") |
| `classe` | VARCHAR(50) | Classe ou groupe (ex: "GI-A", "GI-B") |
| `date_inscription` | DATE | Date d'inscription à l'établissement |
| `adresse_contact` | VARCHAR(255) | Adresse de résidence |
| **`deleted_at`** | DATETIME NULL | **Soft delete** - NULL si actif, date sinon |
| `created_at` | TIMESTAMP | Timestamp d'insertion |
| `updated_at` | TIMESTAMP | Timestamp de dernière modification |

### Index

```sql
idx_etudiants_utilisateur_id    -- Recherche par utilisateur
idx_etudiants_massar_id         -- Recherche par MASSAR
idx_etudiants_cin               -- Recherche par CIN
idx_etudiants_email             -- Recherche par email
idx_etudiants_filiere           -- Filtre par filière
idx_etudiants_classe            -- Filtre par classe
idx_etudiants_niveau            -- Filtre par niveau
idx_etudiants_deleted_at        -- Soft delete
idx_etudiants_nom_prenom        -- Recherche par nom/prénom
```

---

## 🗂️ Table `logs_modifications`

Table pour tracer **toutes les modifications** effectuées sur les étudiants pour audit et conformité RGPD.

### Structure

```sql
CREATE TABLE logs_modifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    etudiant_id INT UNSIGNED NOT NULL,
    champ_modifie VARCHAR(100) NOT NULL,
    ancienne_valeur LONGTEXT,
    nouvelle_valeur LONGTEXT,
    type_modification ENUM('create', 'update', 'delete', 'restore'),
    adresse_ip VARCHAR(45),
    user_agent VARCHAR(500),
    raison_modification VARCHAR(500),
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (admin_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE
);
```

### Colonnes détaillées

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique du log |
| `admin_id` | INT UNSIGNED | ID de l'administrateur qui a effectué la modification |
| `etudiant_id` | INT UNSIGNED | ID de l'étudiant modifié |
| `champ_modifie` | VARCHAR(100) | Nom du champ modifié (ex: "email", "niveau_actuel") |
| `ancienne_valeur` | LONGTEXT | Ancienne valeur (JSON) |
| `nouvelle_valeur` | LONGTEXT | Nouvelle valeur (JSON) |
| `type_modification` | ENUM | Type: 'create', 'update', 'delete', 'restore' |
| `adresse_ip` | VARCHAR(45) | IP de l'administrateur (IPv4/IPv6) |
| `user_agent` | VARCHAR(500) | Navigateur/Client utilisé |
| `raison_modification` | VARCHAR(500) | Raison ou commentaire de la modification |
| `date_action` | DATETIME | Date/heure exacte de la modification |

### Index

```sql
idx_logs_modif_admin_id         -- Recherche par administrateur
idx_logs_modif_etudiant_id      -- Recherche par étudiant
idx_logs_modif_champ            -- Filtre par champ modifié
idx_logs_modif_type             -- Filtre par type
idx_logs_modif_date_action      -- Filtre par date
idx_logs_modif_admin_date       -- Composite: admin + date
idx_logs_modif_etudiant_date    -- Composite: étudiant + date
```

---

## 🔧 Procédures Stockées

### 1. `sp_soft_delete_etudiant()`

Effectue un soft delete (marque l'étudiant comme supprimé) et enregistre automatiquement l'action.

```php
CALL sp_soft_delete_etudiant(
    p_admin_id = 1,                           // ID de l'admin
    p_etudiant_id = 5,                        // ID étudiant
    p_adresse_ip = '192.168.1.100',          // IP de l'admin
    p_user_agent = 'Mozilla/5.0...',         // Navigateur
    p_raison_suppression = 'Double compte'    // Raison
);
```

**Résultat:** L'étudiant est marqué comme supprimé (deleted_at = NOW()) et l'action est tracée.

### 2. `sp_restore_etudiant()`

Restaure un étudiant supprimé (annule le soft delete) et enregistre l'action.

```php
CALL sp_restore_etudiant(
    p_admin_id = 1,
    p_etudiant_id = 5,
    p_adresse_ip = '192.168.1.100',
    p_user_agent = 'Mozilla/5.0...',
    p_raison_restauration = 'Erreur de suppression'
);
```

### 3. `sp_enregistrer_modification_etudiant()`

Enregistre manuellement une modification dans les logs.

```php
CALL sp_enregistrer_modification_etudiant(
    p_admin_id = 1,
    p_etudiant_id = 5,
    p_champ_modifie = 'email',
    p_ancienne_valeur = '"ancien@email.com"',
    p_nouvelle_valeur = '"nouveau@email.com"',
    p_type_modification = 'update',
    p_adresse_ip = '192.168.1.100',
    p_user_agent = 'Mozilla/5.0...',
    p_raison_modification = 'Correction coordonnées'
);
```

---

## 👁️ Vues SQL

### Vue: `vue_etudiants_actifs`

Affiche tous les étudiants actifs (non supprimés) avec les informations consolidées.

```sql
SELECT * FROM vue_etudiants_actifs
WHERE filiere = 'Informatique' AND niveau_actuel = '1ère année'
ORDER BY nom_complet_fr;
```

**Colonnes disponibles:**
- id, utilisateur_id, login, enabled, locked
- nom_complet_fr, nom_complet_ar
- email, telephone, massar_id, cin
- date_naissance, niveau_actuel, filiere, classe
- date_inscription, created_at, updated_at

### Vue: `vue_historique_modifications_etudiants`

Affiche l'historique formaté des modifications avec détails de l'administrateur.

```sql
SELECT * FROM vue_historique_modifications_etudiants
WHERE etudiant_id = 5
ORDER BY date_action DESC;
```

---

## 📊 Classe PHP: `EtudiantManager`

Classe pour gérer les opérations sur les étudiants avec traçabilité automatique.

### Initialisation

```php
require_once 'includes/EtudiantManager.php';

$manager = new EtudiantManager(
    $pdo,           // Objet PDO
    $admin_id,      // ID de l'administrateur actuel
    $ip_address,    // Adresse IP (optionnel)
    $user_agent     // User-Agent (optionnel)
);
```

### Créer un étudiant

```php
$donnees = [
    'utilisateur_id' => 10,
    'nom_fr' => 'Dupont',
    'prenom_fr' => 'Jean',
    'nom_ar' => 'دوبون',
    'prenom_ar' => 'جان',
    'massar_id' => '123456789',
    'cin' => 'AB123456',
    'email' => 'jean.dupont@email.com',
    'telephone' => '+212612345678',
    'date_naissance' => '2005-03-15',
    'niveau_actuel' => '1ère année',
    'filiere' => 'Informatique',
    'classe' => 'GI-A'
];

$etudiant_id = $manager->creer($donnees, 'Inscription nouvelle année');
```

### Modifier un étudiant

```php
$donnees = [
    'email' => 'nouveau.email@email.com',
    'telephone' => '+212687654321'
];

$manager->modifier(5, $donnees, 'Mise à jour coordonnées');
```

### Supprimer un étudiant (soft delete)

```php
$manager->supprimer(5, 'Retrait de formation');
```

### Restaurer un étudiant supprimé

```php
$manager->restaurer(5, 'Erreur de suppression');
```

### Lister les étudiants actifs

```php
// Sans filtres
$etudiants = $manager->lister();

// Avec filtres
$etudiants = $manager->lister([
    'filiere' => 'Informatique',
    'niveau' => '1ère année',
    'classe' => 'GI-A'
]);

// Recherche textuelle
$etudiants = $manager->lister([
    'search' => 'dupont'  // Recherche dans nom, email, massar
]);
```

### Obtenir l'historique des modifications

```php
$historique = $manager->obtenirHistorique(5);

// Afficher
foreach ($historique as $log) {
    echo $log['date_action_formatee'] . ': ';
    echo $log['admin_login'] . ' a modifié ';
    echo $log['champ_modifie'] . ' ';
    echo "de '" . $log['ancienne_valeur'] . "' ";
    echo "à '" . $log['nouvelle_valeur'] . "'";
}
```

---

## 📝 Requêtes SQL utiles

### Lister les étudiants supprimés

```sql
SELECT id, nom_fr, prenom_fr, email, deleted_at
FROM etudiants
WHERE deleted_at IS NOT NULL
ORDER BY deleted_at DESC;
```

### Historique complet d'une modification

```sql
SELECT 
    lm.date_action_formatee,
    u.login as admin,
    lm.champ_modifie,
    lm.ancienne_valeur,
    lm.nouvelle_valeur,
    lm.raison_modification
FROM vue_historique_modifications_etudiants lm
LEFT JOIN utilisateurs u ON lm.admin_id = u.id
WHERE lm.etudiant_id = 5
ORDER BY lm.date_action DESC;
```

### Modifications d'un administrateur

```sql
SELECT 
    lm.date_action_formatee,
    lm.etudiant_nom,
    lm.champ_modifie,
    lm.type_modification
FROM vue_historique_modifications_etudiants lm
WHERE lm.admin_id = 1
AND lm.date_action > DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY lm.date_action DESC;
```

### Statistiques par administrateur

```sql
SELECT 
    u.login,
    COUNT(DISTINCT lm.etudiant_id) as nb_etudiants_modifies,
    COUNT(lm.id) as nb_modifications,
    COUNT(CASE WHEN lm.type_modification = 'delete' THEN 1 END) as nb_suppressions
FROM logs_modifications lm
LEFT JOIN utilisateurs u ON lm.admin_id = u.id
GROUP BY lm.admin_id
ORDER BY nb_modifications DESC;
```

---

## 🔐 Sécurité & Conformité RGPD

### Points clés

✅ **Soft Delete** - Pas de perte de données, l'étudiant est marqué comme supprimé  
✅ **Traçabilité complète** - Qui a modifié quoi et quand  
✅ **Audit trail** - Admin ID, IP, navigateur enregistrés  
✅ **Raison de modification** - Justification documentée  
✅ **Restauration possible** - Les données supprimées peuvent être restaurées  
✅ **Intégrité référentielle** - Clés étrangères avec CASCADE  

### Conformité RGPD

- ✅ Droit à l'oubli respecté (soft delete + archivage)
- ✅ Traçabilité des modifications
- ✅ Conservation justifiée des données
- ✅ Audit trail complet

### À implémenter

- [ ] Archivage des données de plus de X ans
- [ ] Chiffrement des données sensibles (CIN, MASSAR, email)
- [ ] Suppression irréversible après délai d'archivage
- [ ] Audit automatique périodique
- [ ] Alertes sur modifications sensibles

---

## 📋 Exemple complet d'utilisation

```php
<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth_helper.php';
require_once 'includes/EtudiantManager.php';

// Vérifier que l'utilisateur est connecté ET est admin
requireRole('Administrateur');

$current_user = getCurrentUser();
$manager = new EtudiantManager($pdo, $current_user['id']);

// Créer un nouvel étudiant
try {
    $etudiant_id = $manager->creer([
        'utilisateur_id' => 10,
        'nom_fr' => 'Ahmed',
        'prenom_fr' => 'Mohammed',
        'nom_ar' => 'محمد',
        'prenom_ar' => 'أحمد',
        'massar_id' => '123456789',
        'cin' => 'AB123456',
        'email' => 'ahmed@email.com',
        'telephone' => '+212612345678',
        'date_naissance' => '2004-05-20',
        'niveau_actuel' => '1ère année',
        'filiere' => 'Informatique',
        'classe' => 'GI-A'
    ], 'Inscription nouvelle année 2026');
    
    echo "Étudiant créé: ID $etudiant_id";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage();
}

// Modifier l'étudiant
try {
    $manager->modifier($etudiant_id, [
        'telephone' => '+212687654321',
        'email' => 'ahmed.new@email.com'
    ], 'Mise à jour coordonnées');
    
    echo "Étudiant modifié";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage();
}

// Afficher l'historique
$historique = $manager->obtenirHistorique($etudiant_id);
foreach ($historique as $log) {
    echo $log['date_action_formatee'] . ': ';
    echo $log['admin_login'] . ' a modifié ';
    echo $log['champ_modifie'] . "\n";
}

// Supprimer l'étudiant
try {
    $manager->supprimer($etudiant_id, 'Retrait de formation');
    echo "Étudiant supprimé";
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage();
}
?>
```

---

**Date:** 2026-05-19  
**Version:** 1.0  
**Status:** Production Ready
