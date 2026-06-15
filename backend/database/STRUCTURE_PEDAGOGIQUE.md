# 🎓 Documentation - Structure Pédagogique

## 📋 Vue d'ensemble

Structure complète pour gérer la pédagogie: filières, classes, modules et éléments (matières).

---

## 📁 Tables créées

### 1️⃣ Table `enseignants`

Informations détaillées des enseignants.

```sql
CREATE TABLE enseignants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    cin VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telephone VARCHAR(20) NOT NULL,
    specialite VARCHAR(150),
    numero_employe VARCHAR(50) UNIQUE,
    bureau VARCHAR(100),
    date_embauche DATE,
    grade_academique VARCHAR(100),
    deleted_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `utilisateur_id` | INT UNSIGNED | Référence à l'utilisateur (FK) |
| `nom` | VARCHAR(100) | Nom de famille |
| `prenom` | VARCHAR(100) | Prénom |
| `cin` | VARCHAR(20) | Numéro de carte d'identité - UNIQUE |
| `email` | VARCHAR(100) | Email professionnel - UNIQUE |
| `telephone` | VARCHAR(20) | Téléphone de contact |
| `specialite` | VARCHAR(150) | Domaine d'expertise |
| `numero_employe` | VARCHAR(50) | Numéro d'employé - UNIQUE |
| `bureau` | VARCHAR(100) | Bureau/Salle d'enseignant |
| `date_embauche` | DATE | Date d'embauche |
| `grade_academique` | VARCHAR(100) | Grade (Docteur, Ingénieur, etc.) |
| `deleted_at` | DATETIME NULL | Soft delete |
| `created_at` | TIMESTAMP | Date création |
| `updated_at` | TIMESTAMP | Date modification |

**Index:**
- `idx_enseignants_utilisateur_id`
- `idx_enseignants_cin`
- `idx_enseignants_email`
- `idx_enseignants_specialite`
- `idx_enseignants_deleted_at`

---

### 2️⃣ Table `filieres`

Filières d'études avec coordinateur.

```sql
CREATE TABLE filieres (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    alias VARCHAR(50) NOT NULL UNIQUE,
    intitule VARCHAR(200) NOT NULL,
    description LONGTEXT,
    annee_accreditation INT,
    coordinateur_id INT UNSIGNED,
    duree_etudes INT,
    nombre_semestres INT DEFAULT 6,
    niveau_etude ENUM('Bac+2', 'Bac+3', 'Bac+4', 'Bac+5'),
    code_filiere VARCHAR(20) UNIQUE,
    deleted_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (coordinateur_id) REFERENCES enseignants(id) ON DELETE SET NULL
);
```

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `alias` | VARCHAR(50) | Alias court (ex: GI, BTP) - UNIQUE |
| `intitule` | VARCHAR(200) | Intitulé complet |
| `description` | LONGTEXT | Description détaillée |
| `annee_accreditation` | INT | Année d'accréditation |
| `coordinateur_id` | INT UNSIGNED | FK - Enseignant coordinateur (SET NULL) |
| `duree_etudes` | INT | Durée en années |
| `nombre_semestres` | INT | Nombre de semestres (défaut: 6) |
| `niveau_etude` | ENUM | Niveau (Bac+2, Bac+3, Bac+4, Bac+5) |
| `code_filiere` | VARCHAR(20) | Code unique - UNIQUE |
| `deleted_at` | DATETIME NULL | Soft delete |

**Index:**
- `idx_filieres_alias`
- `idx_filieres_coordinateur_id`
- `idx_filieres_code`
- `idx_filieres_deleted_at`

---

### 3️⃣ Table `classes`

Classes d'une filière.

```sql
CREATE TABLE classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    filiere_id INT UNSIGNED NOT NULL,
    code_classe VARCHAR(50) NOT NULL UNIQUE,
    libelle VARCHAR(100) NOT NULL,
    niveau INT NOT NULL,
    semestre INT,
    effectif_max INT DEFAULT 40,
    effectif_reel INT DEFAULT 0,
    responsable_id INT UNSIGNED,
    salle_principale VARCHAR(100),
    deleted_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE,
    FOREIGN KEY (responsable_id) REFERENCES enseignants(id) ON DELETE SET NULL
);
```

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `filiere_id` | INT UNSIGNED | FK - Filière (CASCADE) |
| `code_classe` | VARCHAR(50) | Code (ex: GI-1-A) - UNIQUE |
| `libelle` | VARCHAR(100) | Libellé descriptif |
| `niveau` | INT | Niveau/Année (1, 2, 3) |
| `semestre` | INT | Semestre actuel (1, 2, 3) |
| `effectif_max` | INT | Effectif maximum (défaut: 40) |
| `effectif_reel` | INT | Effectif réel (défaut: 0) |
| `responsable_id` | INT UNSIGNED | FK - Enseignant responsable (SET NULL) |
| `salle_principale` | VARCHAR(100) | Salle/Amphi |
| `deleted_at` | DATETIME NULL | Soft delete |

**Relations:**
- **filiere_id** → filieres (ON DELETE CASCADE)
- **responsable_id** → enseignants (ON DELETE SET NULL)

---

### 4️⃣ Table `modules`

Modules d'enseignement.

```sql
CREATE TABLE modules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_module VARCHAR(50) NOT NULL UNIQUE,
    titre VARCHAR(200) NOT NULL,
    description LONGTEXT,
    niveau INT NOT NULL,
    semestre INT,
    filiere_id INT UNSIGNED,
    credit_ects INT DEFAULT 0,
    volume_horaire INT,
    type_module ENUM('Majeur', 'Mineur', 'Transversal', 'Libre') DEFAULT 'Majeur',
    responsable_id INT UNSIGNED,
    deleted_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE,
    FOREIGN KEY (responsable_id) REFERENCES enseignants(id) ON DELETE SET NULL
);
```

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `code_module` | VARCHAR(50) | Code unique - UNIQUE |
| `titre` | VARCHAR(200) | Titre du module |
| `description` | LONGTEXT | Description |
| `niveau` | INT | Niveau (1, 2, 3) |
| `semestre` | INT | Semestre (1, 2, 3, 4, 5, 6) |
| `filiere_id` | INT UNSIGNED | FK - Filière (optionnel, CASCADE) |
| `credit_ects` | INT | Crédits ECTS (défaut: 0) |
| `volume_horaire` | INT | Volume total en heures |
| `type_module` | ENUM | Type (Majeur, Mineur, Transversal, Libre) |
| `responsable_id` | INT UNSIGNED | FK - Enseignant responsable (SET NULL) |
| `deleted_at` | DATETIME NULL | Soft delete |

**Relations:**
- **filiere_id** → filieres (ON DELETE CASCADE)
- **responsable_id** → enseignants (ON DELETE SET NULL)

---

### 5️⃣ Table `elements`

Éléments/Matières d'un module.

```sql
CREATE TABLE elements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_element VARCHAR(50) NOT NULL UNIQUE,
    titre VARCHAR(200) NOT NULL,
    description LONGTEXT,
    module_id INT UNSIGNED NOT NULL,
    type_element ENUM('Cours', 'TP', 'TD', 'Projet', 'Séminaire') DEFAULT 'Cours',
    credit_ects INT DEFAULT 0,
    volume_horaire INT,
    volume_cours INT,
    volume_tp INT,
    volume_td INT,
    enseignant_id INT UNSIGNED,
    evaluation_type ENUM('Examen', 'Contrôle', 'Projet', 'Participation', 'Mixte') DEFAULT 'Examen',
    poids_cc DECIMAL(5,2) DEFAULT 30.00,
    poids_examen DECIMAL(5,2) DEFAULT 70.00,
    note_min_passage DECIMAL(5,2) DEFAULT 10.00,
    prerequis VARCHAR(255),
    deleted_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE SET NULL
);
```

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT UNSIGNED | Identifiant unique |
| `code_element` | VARCHAR(50) | Code unique - UNIQUE |
| `titre` | VARCHAR(200) | Titre de la matière |
| `description` | LONGTEXT | Description |
| `module_id` | INT UNSIGNED | FK - Module (CASCADE) |
| `type_element` | ENUM | Type (Cours, TP, TD, Projet, Séminaire) |
| `credit_ects` | INT | Crédits ECTS (défaut: 0) |
| `volume_horaire` | INT | Volume total |
| `volume_cours` | INT | Heures de cours théorique |
| `volume_tp` | INT | Heures de travaux pratiques |
| `volume_td` | INT | Heures de travaux dirigés |
| `enseignant_id` | INT UNSIGNED | FK - Enseignant (SET NULL) |
| `evaluation_type` | ENUM | Type d'évaluation |
| `poids_cc` | DECIMAL | Poids du contrôle continu (%) |
| `poids_examen` | DECIMAL | Poids de l'examen final (%) |
| `note_min_passage` | DECIMAL | Note minimale (défaut: 10) |
| `prerequis` | VARCHAR(255) | Éléments préalables |
| `deleted_at` | DATETIME NULL | Soft delete |

**Relations:**
- **module_id** → modules (ON DELETE CASCADE)
- **enseignant_id** → enseignants (ON DELETE SET NULL)

---

### 6️⃣ Table `classe_module_relation`

Relation Many-to-Many entre classes et modules.

```sql
CREATE TABLE classe_module_relation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    classe_id INT UNSIGNED NOT NULL,
    module_id INT UNSIGNED NOT NULL,
    annee_academique VARCHAR(20) NOT NULL,
    statut ENUM('Actif', 'Archivé', 'Annulé') DEFAULT 'Actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY uk_classe_module (classe_id, module_id, annee_academique),
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
);
```

**Utilité:** Un module peut être enseigné à plusieurs classes, et une classe peut avoir plusieurs modules.

---

## 👁️ Vues SQL

### Vue: `vue_structure_pedagogique`

Affiche la structure pédagogique complète.

```sql
SELECT * FROM vue_structure_pedagogique
WHERE filiere_alias = 'GI'
ORDER BY classe_libelle, module_titre;
```

### Vue: `vue_classes_actives`

Classes actives avec coordinateurs.

```sql
SELECT * FROM vue_classes_actives
WHERE filiere_alias = 'GI';
```

### Vue: `vue_modules_par_classe`

Modules affectés à chaque classe.

```sql
SELECT * FROM vue_modules_par_classe
WHERE code_classe = 'GI-1-A'
AND annee_academique = '2025-2026';
```

### Vue: `vue_elements_par_enseignant`

Éléments enseignés par chaque enseignant.

```sql
SELECT * FROM vue_elements_par_enseignant
WHERE enseignant_id = 5;
```

---

## 🛠️ Classe PHP: `StructurePedagogique`

```php
$structure = new StructurePedagogique($pdo);

// Filieres
$filieres = $structure->listerFilieres();
$filiere_id = $structure->creerFiliere([...]);

// Classes
$classes = $structure->listerClasses($filiere_id);
$classe_id = $structure->creerClasse([...]);

// Modules
$modules = $structure->listerModules($niveau, $semestre);
$module_id = $structure->creerModule([...]);
$structure->affecterModuleAClasse($classe_id, $module_id);

// Éléments
$elements = $structure->listerElements($module_id);
$element_id = $structure->creerElement([...]);

// Enseignants
$enseignants = $structure->listerEnseignants();
$elements_ens = $structure->obtenirElementsEnseignant($enseignant_id);

// Statistiques
$stats = $structure->obtenirStatistiquesFiliere($filiere_id);
```

---

## 📊 Relations et Hiérarchie

```
FILIERE (alias, intitule)
    ├── CLASSE (code_classe, niveau)
    │   └── CLASS_MODULE_RELATION (annee_academique)
    │       └── MODULE (code_module, titre)
    │           └── ELEMENT (code_element, titre, type)
    │               └── ENSEIGNANT
    │
    └── COORDINATEUR (FK enseignants)

CLASSE
    └── RESPONSABLE (FK enseignants)

MODULE
    ├── RESPONSABLE (FK enseignants)
    └── ELEMENT
        └── ENSEIGNANT
```

---

## 🔐 Règles de suppression

### ON DELETE CASCADE
- **filiere_id** dans classes → Supprimer les classes
- **filiere_id** dans modules → Supprimer les modules
- **module_id** dans elements → Supprimer les éléments
- **classe_id/module_id** dans classe_module_relation → Supprimer les relations

### ON DELETE SET NULL
- **coordinateur_id** dans filieres → NULL
- **responsable_id** dans classes → NULL
- **responsable_id** dans modules → NULL
- **enseignant_id** dans elements → NULL

---

## 📝 Exemples d'utilisation

### 1. Créer une filière avec coordinateur

```php
$structure = new StructurePedagogique($pdo);

$filiere_id = $structure->creerFiliere([
    'alias' => 'GI',
    'intitule' => 'Génie Informatique',
    'description' => 'Formation en informatique',
    'coordinateur_id' => 5,  // ID de l'enseignant
    'duree_etudes' => 3,
    'nombre_semestres' => 6,
    'niveau_etude' => 'Bac+3',
    'code_filiere' => 'GI-001',
    'annee_accreditation' => 2020
]);
```

### 2. Créer des classes

```php
$classe_id = $structure->creerClasse([
    'filiere_id' => $filiere_id,
    'code_classe' => 'GI-1-A',
    'libelle' => 'Génie Informatique - 1ère année - Groupe A',
    'niveau' => 1,
    'semestre' => 1,
    'effectif_max' => 40,
    'responsable_id' => 3,
    'salle_principale' => 'Amphi A'
]);
```

### 3. Créer un module

```php
$module_id = $structure->creerModule([
    'code_module' => 'ALG-101',
    'titre' => 'Algèbre Linéaire',
    'description' => 'Module de mathématiques fondamentales',
    'niveau' => 1,
    'semestre' => 1,
    'filiere_id' => $filiere_id,
    'credit_ects' => 6,
    'volume_horaire' => 40,
    'type_module' => 'Majeur',
    'responsable_id' => 4
]);
```

### 4. Affecter un module à une classe

```php
$structure->affecterModuleAClasse(
    $classe_id,
    $module_id,
    '2025-2026'
);
```

### 5. Créer un élément (matière)

```php
$element_id = $structure->creerElement([
    'code_element' => 'ALG-101-COURS',
    'titre' => 'Algèbre Linéaire - Cours',
    'module_id' => $module_id,
    'type_element' => 'Cours',
    'volume_horaire' => 30,
    'volume_cours' => 30,
    'enseignant_id' => 5,
    'evaluation_type' => 'Examen',
    'poids_cc' => 30,
    'poids_examen' => 70,
    'note_min_passage' => 10
]);
```

### 6. Lister la structure pédagogique

```php
// Structure complète
$structure_complete = $structure->obtenirStructureComplete();

// Modules d'une classe
$modules = $structure->obtenirClasseAvecModules($classe_id, '2025-2026');

// Éléments enseignés par un enseignant
$mes_elements = $structure->obtenirElementsEnseignant($enseignant_id);

// Statistiques
$stats = $structure->obtenirStatistiquesFiliere($filiere_id);
echo "Classes: {$stats['nb_classes']}";
echo "Étudiants: {$stats['nb_etudiants']}";
echo "Modules: {$stats['nb_modules']}";
echo "Enseignants: {$stats['nb_enseignants']}";
```

---

## ✅ Vérification de l'intégrité

### Requête pour vérifier les données orphelines

```sql
-- Modules sans filière
SELECT * FROM modules WHERE filiere_id IS NULL AND deleted_at IS NULL;

-- Éléments sans module
SELECT * FROM elements WHERE module_id IS NULL AND deleted_at IS NULL;

-- Classes sans filière
SELECT * FROM classes WHERE filiere_id IS NULL AND deleted_at IS NULL;
```

---

**Date:** 2026-05-19  
**Version:** 1.0  
**Status:** Production Ready ✓
