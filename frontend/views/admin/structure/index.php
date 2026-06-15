<?php
session_start();
require_once __DIR__ . '../../../../../backend/config/db.php';
require_once __DIR__ . '../../../../../backend/includes/auth_helper.php';
require_once __DIR__ . '../../../../../backend/includes/StructurePedagogique.php';

requireRole('Administrateur');
isSessionExpired();

$currentUser = getCurrentUser();
$structure = new StructurePedagogique($pdo);

$error = '';
$success = '';

if (isset($_GET['ajax']) && isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];
    
    if ($action === 'get_classe_modules' && isset($_GET['classe_id'])) {
        $classeId = (int)$_GET['classe_id'];
        $modules = $structure->obtenirClasseAvecModules($classeId);
        echo json_encode($modules);
        exit();
    }
    
    if ($action === 'get_filiere' && isset($_GET['id'])) {
        $f = $structure->obtenirFiliere((int)$_GET['id']);
        echo json_encode($f);
        exit();
    }
    
    if ($action === 'get_classe' && isset($_GET['id'])) {
        $c = $structure->obtenirClasse((int)$_GET['id']);
        echo json_encode($c);
        exit();
    }
    
    if ($action === 'get_module' && isset($_GET['id'])) {
        $m = $structure->obtenirModule((int)$_GET['id']);
        echo json_encode($m);
        exit();
    }
    
    if ($action === 'get_element' && isset($_GET['id'])) {
        $e = $structure->obtenirElement((int)$_GET['id']);
        echo json_encode($e);
        exit();
    }
    
    echo json_encode(['error' => 'Action non supportée']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        
        if ($action === 'add_filiere') {
            $structure->creerFiliere([
                'alias' => trim($_POST['alias']),
                'intitule' => trim($_POST['intitule']),
                'code_filiere' => trim($_POST['code_filiere']) ?: null,
                'annee_accreditation' => !empty($_POST['annee_accreditation']) ? (int)$_POST['annee_accreditation'] : null,
                'annee_fin_accreditation' => !empty($_POST['annee_fin_accreditation']) ? (int)$_POST['annee_fin_accreditation'] : null,
                'coordinateur_id' => !empty($_POST['coordinateur_id']) ? (int)$_POST['coordinateur_id'] : null,
                'duree_etudes' => !empty($_POST['duree_etudes']) ? (int)$_POST['duree_etudes'] : 3,
                'nombre_semestres' => !empty($_POST['nombre_semestres']) ? (int)$_POST['nombre_semestres'] : 6,
                'niveau_etude' => trim($_POST['niveau_etude']) ?: null,
                'description' => trim($_POST['description']) ?: null
            ]);
            $success = 'Filière créée avec succès !';
        } elseif ($action === 'edit_filiere') {
            $filiereId = (int)$_POST['id'];
            $structure->modifierFiliere($filiereId, [
                'alias' => trim($_POST['alias']),
                'intitule' => trim($_POST['intitule']),
                'code_filiere' => trim($_POST['code_filiere']) ?: null,
                'annee_accreditation' => !empty($_POST['annee_accreditation']) ? (int)$_POST['annee_accreditation'] : null,
                'annee_fin_accreditation' => !empty($_POST['annee_fin_accreditation']) ? (int)$_POST['annee_fin_accreditation'] : null,
                'coordinateur_id' => !empty($_POST['coordinateur_id']) ? (int)$_POST['coordinateur_id'] : null,
                'duree_etudes' => !empty($_POST['duree_etudes']) ? (int)$_POST['duree_etudes'] : 3,
                'nombre_semestres' => !empty($_POST['nombre_semestres']) ? (int)$_POST['nombre_semestres'] : 6,
                'niveau_etude' => trim($_POST['niveau_etude']) ?: null,
                'description' => trim($_POST['description']) ?: null
            ]);
            $success = 'Filière modifiée avec succès !';
        } 
        
        
        elseif ($action === 'add_classe') {
            $structure->creerClasse([
                'filiere_id' => (int)$_POST['filiere_id'],
                'code_classe' => trim($_POST['code_classe']),
                'libelle' => trim($_POST['libelle']),
                'niveau' => (int)$_POST['niveau'],
                'semestre' => !empty($_POST['semestre']) ? (int)$_POST['semestre'] : null,
                'effectif_max' => !empty($_POST['effectif_max']) ? (int)$_POST['effectif_max'] : 40,
                'responsable_id' => !empty($_POST['responsable_id']) ? (int)$_POST['responsable_id'] : null,
                'salle_principale' => trim($_POST['salle_principale']) ?: null
            ]);
            $success = 'Classe créée avec succès !';
        } elseif ($action === 'edit_classe') {
            $classeId = (int)$_POST['id'];
            $structure->modifierClasse($classeId, [
                'filiere_id' => (int)$_POST['filiere_id'],
                'code_classe' => trim($_POST['code_classe']),
                'libelle' => trim($_POST['libelle']),
                'niveau' => (int)$_POST['niveau'],
                'semestre' => !empty($_POST['semestre']) ? (int)$_POST['semestre'] : null,
                'effectif_max' => !empty($_POST['effectif_max']) ? (int)$_POST['effectif_max'] : 40,
                'responsable_id' => !empty($_POST['responsable_id']) ? (int)$_POST['responsable_id'] : null,
                'salle_principale' => trim($_POST['salle_principale']) ?: null
            ]);
            $success = 'Classe modifiée avec succès !';
        } 
        
        
        elseif ($action === 'add_module') {
            $structure->creerModule([
                'code_module' => trim($_POST['code_module']),
                'titre' => trim($_POST['titre']),
                'niveau' => (int)$_POST['niveau'],
                'semestre' => !empty($_POST['semestre']) ? (int)$_POST['semestre'] : null,
                'filiere_id' => !empty($_POST['filiere_id']) ? (int)$_POST['filiere_id'] : null,
                'credit_ects' => !empty($_POST['credit_ects']) ? (int)$_POST['credit_ects'] : 0,
                'volume_horaire' => !empty($_POST['volume_horaire']) ? (int)$_POST['volume_horaire'] : null,
                'type_module' => trim($_POST['type_module'] ?? 'Majeur'),
                'responsable_id' => !empty($_POST['responsable_id']) ? (int)$_POST['responsable_id'] : null,
                'description' => trim($_POST['description']) ?: null
            ]);
            $success = 'Module créé avec succès !';
        } elseif ($action === 'edit_module') {
            $moduleId = (int)$_POST['id'];
            $structure->modifierModule($moduleId, [
                'code_module' => trim($_POST['code_module']),
                'titre' => trim($_POST['titre']),
                'niveau' => (int)$_POST['niveau'],
                'semestre' => !empty($_POST['semestre']) ? (int)$_POST['semestre'] : null,
                'filiere_id' => !empty($_POST['filiere_id']) ? (int)$_POST['filiere_id'] : null,
                'credit_ects' => !empty($_POST['credit_ects']) ? (int)$_POST['credit_ects'] : 0,
                'volume_horaire' => !empty($_POST['volume_horaire']) ? (int)$_POST['volume_horaire'] : null,
                'type_module' => trim($_POST['type_module'] ?? 'Majeur'),
                'responsable_id' => !empty($_POST['responsable_id']) ? (int)$_POST['responsable_id'] : null,
                'description' => trim($_POST['description']) ?: null
            ]);
            $success = 'Module modifié avec succès !';
        } 
        
        
        elseif ($action === 'add_element') {
            $structure->creerElement([
                'code_element' => trim($_POST['code_element']),
                'titre' => trim($_POST['titre']),
                'module_id' => (int)$_POST['module_id'],
                'type_element' => trim($_POST['type_element'] ?? 'Cours'),
                'credit_ects' => !empty($_POST['credit_ects']) ? (int)$_POST['credit_ects'] : 0,
                'volume_horaire' => !empty($_POST['volume_horaire']) ? (int)$_POST['volume_horaire'] : null,
                'volume_cours' => !empty($_POST['volume_cours']) ? (int)$_POST['volume_cours'] : 0,
                'volume_tp' => !empty($_POST['volume_tp']) ? (int)$_POST['volume_tp'] : 0,
                'volume_td' => !empty($_POST['volume_td']) ? (int)$_POST['volume_td'] : 0,
                'enseignant_id' => !empty($_POST['enseignant_id']) ? (int)$_POST['enseignant_id'] : null,
                'evaluation_type' => trim($_POST['evaluation_type'] ?? 'Examen'),
                'poids_cc' => !empty($_POST['poids_cc']) ? (float)$_POST['poids_cc'] : 30.00,
                'poids_examen' => !empty($_POST['poids_examen']) ? (float)$_POST['poids_examen'] : 70.00,
                'note_min_passage' => !empty($_POST['note_min_passage']) ? (float)$_POST['note_min_passage'] : 10.00,
                'prerequis' => trim($_POST['prerequis']) ?: null,
                'description' => trim($_POST['description']) ?: null
            ]);
            $success = 'Élément (matière) créé avec succès !';
        } elseif ($action === 'edit_element') {
            $elementId = (int)$_POST['id'];
            $structure->modifierElement($elementId, [
                'code_element' => trim($_POST['code_element']),
                'titre' => trim($_POST['titre']),
                'module_id' => (int)$_POST['module_id'],
                'type_element' => trim($_POST['type_element'] ?? 'Cours'),
                'credit_ects' => !empty($_POST['credit_ects']) ? (int)$_POST['credit_ects'] : 0,
                'volume_horaire' => !empty($_POST['volume_horaire']) ? (int)$_POST['volume_horaire'] : null,
                'volume_cours' => !empty($_POST['volume_cours']) ? (int)$_POST['volume_cours'] : 0,
                'volume_tp' => !empty($_POST['volume_tp']) ? (int)$_POST['volume_tp'] : 0,
                'volume_td' => !empty($_POST['volume_td']) ? (int)$_POST['volume_td'] : 0,
                'enseignant_id' => !empty($_POST['enseignant_id']) ? (int)$_POST['enseignant_id'] : null,
                'evaluation_type' => trim($_POST['evaluation_type'] ?? 'Examen'),
                'poids_cc' => !empty($_POST['poids_cc']) ? (float)$_POST['poids_cc'] : 30.00,
                'poids_examen' => !empty($_POST['poids_examen']) ? (float)$_POST['poids_examen'] : 70.00,
                'note_min_passage' => !empty($_POST['note_min_passage']) ? (float)$_POST['note_min_passage'] : 10.00,
                'prerequis' => trim($_POST['prerequis']) ?: null,
                'description' => trim($_POST['description']) ?: null
            ]);
            $success = 'Élément modifié avec succès !';
        }
        
        
        elseif ($action === 'associer_module_classe') {
            $classeId = (int)$_POST['classe_id'];
            $moduleId = (int)$_POST['module_id'];
            $annee = trim($_POST['annee_academique']) ?: date('Y') . '-' . (date('Y') + 1);
            $structure->affecterModuleAClasse($classeId, $moduleId, $annee);
            $success = 'Module affecté à la classe avec succès !';
        }
        
       
        elseif ($action === 'import_structure') {
            if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Fichier non reçu ou erreur de téléchargement.");
            }
            
            $fileTmp = $_FILES['import_file']['tmp_name'];
            $fileName = $_FILES['import_file']['name'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            if ($ext === 'xml') {
                $content = file_get_contents($fileTmp);
                $imported = $structure->importerStructureXML($content);
                $success = "Importation XML réussie ! Filières créées/mises à jour: {$imported['filieres']}, Modules: {$imported['modules']}, Éléments: {$imported['elements']}";
            } elseif ($ext === 'csv') {
                $imported = $structure->importerStructureCSV($fileTmp);
                $success = "Importation CSV réussie ! Filières créées/mises à jour: {$imported['filieres']}, Modules: {$imported['modules']}, Éléments: {$imported['elements']}";
            } else {
                throw new Exception("Format de fichier non pris en charge. Veuillez fournir un fichier .xml ou .csv.");
            }
        }
    } catch (Exception $e) {
        $error = 'Erreur : ' . $e->getMessage();
    }
}

if (isset($_GET['delete']) && isset($_GET['id'])) {
    $deleteType = $_GET['delete'];
    $deleteId = (int)$_GET['id'];
    
    try {
        if ($deleteType === 'filiere') {
            $structure->supprimerFiliere($deleteId);
            $success = 'Filière supprimée avec succès (Archivée) !';
        } elseif ($deleteType === 'classe') {
            $structure->supprimerClasse($deleteId);
            $success = 'Classe supprimée avec succès (Archivée) !';
        } elseif ($deleteType === 'module') {
            $structure->supprimerModule($deleteId);
            $success = 'Module supprimé avec succès (Archivé) !';
        } elseif ($deleteType === 'element') {
            $structure->supprimerElement($deleteId);
            $success = 'Élément supprimé avec succès (Archivé) !';
        } elseif ($deleteType === 'relation' && isset($_GET['classe_id']) && isset($_GET['module_id']) && isset($_GET['annee'])) {
            $structure->dissocierModuleDeClasseParDetails((int)$_GET['classe_id'], (int)$_GET['module_id'], $_GET['annee']);
            $success = 'Module dissocié de la classe avec succès !';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression : ' . $e->getMessage();
    }
}

$filieres = $structure->listerFilieres();
$classes = $structure->listerClasses();
$modules = $structure->listerModules();
$enseignants = $structure->listerEnseignants();

$stmt = $pdo->query('
    SELECT e.*, m.code_module, m.titre as module_titre, CONCAT(ens.prenom, " ", ens.nom) as enseignant_nom
    FROM elements e
    LEFT JOIN modules m ON e.module_id = m.id
    LEFT JOIN enseignants ens ON e.enseignant_id = ens.id
    WHERE e.deleted_at IS NULL
    ORDER BY e.code_element
');
$elements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$countFilieres = count($filieres);
$countClasses = count($classes);
$countModules = count($modules);
$countElements = count($elements);

$activeTab = $_GET['tab'] ?? 'filieres';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Structure Pédagogique - Administration</title>
    <meta name="description" content="Dashboard d'administration de la structure pédagogique. Filières, classes, modules et matières.">
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .nav-tabs .nav-link {
            border: none;
            color: var(--text-muted);
            font-weight: 600;
            padding: 12px 20px;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .nav-tabs .nav-link.active {
            color: var(--admin-primary);
            border-bottom-color: var(--admin-primary);
            background: transparent;
        }
        .tab-content {
            padding-top: 20px;
        }
    </style>
</head>
<body class="role-admin">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-admin sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="../dashboard.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item"><a class="nav-link" href="../dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="../users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                    <li class="nav-item"><a class="nav-link" href="../etudiants.php"><i class="fas fa-user-graduate"></i> Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-book"></i> Filières</a></li>
                    <li class="nav-item"><a class="nav-link" href="../logs.php"><i class="fas fa-history"></i> Logs</a></li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle bg-white bg-opacity-10 rounded px-3" href="#" id="userMenu" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($currentUser['login']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                            <li><a class="dropdown-item" href="../../account/profile.php"><i class="fas fa-user me-2"></i> Mon Profil</a></li>
                            <li><a class="dropdown-item" href="../../account/settings.php"><i class="fas fa-cog me-2"></i> Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-5">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 animate-fade-in-up">
            <div>
                <h1 class="fw-800 text-primary mb-1">Structure Pédagogique</h1>
                <p class="text-muted mb-0">Configurez et gérez les filières, classes, modules et matières (éléments).</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-premium d-flex align-items-center gap-2" style="background: var(--admin-gradient);" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Nouveau
                </button>
            </div>
        </div>

       
        <div class="row g-3 mb-4 animate-fade-in-up">
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-graduation-cap"></i></div>
                    <div class="stat-number text-primary"><?php echo $countFilieres; ?></div>
                    <div class="stat-label">Filières</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-school"></i></div>
                    <div class="stat-number text-success"><?php echo $countClasses; ?></div>
                    <div class="stat-label">Classes</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-cubes"></i></div>
                    <div class="stat-number text-info"><?php echo $countModules; ?></div>
                    <div class="stat-label">Modules</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-book-open"></i></div>
                    <div class="stat-number text-warning"><?php echo $countElements; ?></div>
                    <div class="stat-label">Matières (Éléments)</div>
                </div>
            </div>
        </div>

        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-exclamation-circle fs-5"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-check-circle fs-5"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        
        <div class="card-glass p-4 animate-fade-in-up">
            <ul class="nav nav-tabs border-bottom" id="pedagogiqueTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link <?php echo $activeTab === 'filieres' ? 'active' : ''; ?>" id="filieres-tab" data-bs-toggle="tab" data-bs-target="#filieres" type="button" role="tab">
                        <i class="fas fa-graduation-cap me-1"></i> Filières
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link <?php echo $activeTab === 'classes' ? 'active' : ''; ?>" id="classes-tab" data-bs-toggle="tab" data-bs-target="#classes" type="button" role="tab">
                        <i class="fas fa-school me-1"></i> Classes
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link <?php echo $activeTab === 'modules' ? 'active' : ''; ?>" id="modules-tab" data-bs-toggle="tab" data-bs-target="#modules" type="button" role="tab">
                        <i class="fas fa-cubes me-1"></i> Modules
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link <?php echo $activeTab === 'elements' ? 'active' : ''; ?>" id="elements-tab" data-bs-toggle="tab" data-bs-target="#elements" type="button" role="tab">
                        <i class="fas fa-book-open me-1"></i> Matières (Éléments)
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link <?php echo $activeTab === 'import' ? 'active' : ''; ?>" id="import-tab" data-bs-toggle="tab" data-bs-target="#import" type="button" role="tab">
                        <i class="fas fa-file-import me-1"></i> Importer
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="pedagogiqueTabsContent">
               
                <div class="tab-pane fade <?php echo $activeTab === 'filieres' ? 'show active' : ''; ?>" id="filieres" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-700 text-dark mb-0">Filières Actives</h5>
                        <input type="text" class="form-control form-control-sm" style="max-width: 250px;" placeholder="Rechercher..." data-table-search="filieresTable">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle" id="filieresTable">
                            <thead>
                                <tr>
                                    <th>Alias</th>
                                    <th>Intitulé Complet</th>
                                    <th>Code</th>
                                    <th>Accréditation</th>
                                    <th>Coordonnateur</th>
                                    <th>Durée (Semestres)</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($filieres)): ?>
                                    <tr><td colspan="7" class="text-center text-muted">Aucune filière configurée.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($filieres as $f): ?>
                                        <tr>
                                            <td><span class="badge-custom badge-custom-info"><?php echo htmlspecialchars($f['alias']); ?></span></td>
                                            <td class="fw-600"><?php echo htmlspecialchars($f['intitule']); ?></td>
                                            <td class="small fw-600 text-secondary"><?php echo htmlspecialchars($f['code_filiere'] ?? '-'); ?></td>
                                            <td class="small">
                                                <?php 
                                                    echo !empty($f['annee_accreditation']) ? htmlspecialchars($f['annee_accreditation']) : '-';
                                                    echo !empty($f['annee_fin_accreditation']) ? ' à ' . htmlspecialchars($f['annee_fin_accreditation']) : '';
                                                ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($f['coordinateur_nom'])): ?>
                                                    <span class="small fw-600 text-dark"><i class="fas fa-user-tie text-muted me-1"></i> <?php echo htmlspecialchars($f['coordinateur_nom']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">Non affecté</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $f['duree_etudes'] ?? 3; ?> ans (<?php echo $f['nombre_semestres'] ?? 6; ?> S)</td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-light border" onclick="editFiliere(<?php echo $f['id']; ?>)"><i class="fas fa-edit text-primary"></i></button>
                                                    <a class="btn btn-sm btn-light border text-danger" href="index.php?delete=filiere&id=<?php echo $f['id']; ?>" onclick="return confirm('Voulez-vous archiver cette filière ?');"><i class="fas fa-trash-alt"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                
                <div class="tab-pane fade <?php echo $activeTab === 'classes' ? 'show active' : ''; ?>" id="classes" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-700 text-dark mb-0">Classes Actives</h5>
                        <input type="text" class="form-control form-control-sm" style="max-width: 250px;" placeholder="Rechercher..." data-table-search="classesTable">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle" id="classesTable">
                            <thead>
                                <tr>
                                    <th>Code Classe</th>
                                    <th>Libellé</th>
                                    <th>Filière</th>
                                    <th>Niveau & Semestre</th>
                                    <th>Responsable</th>
                                    <th>Salle</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($classes)): ?>
                                    <tr><td colspan="7" class="text-center text-muted">Aucune classe configurée.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($classes as $c): ?>
                                        <tr>
                                            <td class="fw-600"><?php echo htmlspecialchars($c['code_classe']); ?></td>
                                            <td><?php echo htmlspecialchars($c['libelle']); ?></td>
                                            <td><span class="badge-custom badge-custom-info"><?php echo htmlspecialchars($c['filiere_alias']); ?></span></td>
                                            <td>A<?php echo $c['niveau']; ?> / S<?php echo $c['semestre'] ?? '-'; ?></td>
                                            <td>
                                                <?php if (!empty($c['responsable_nom'])): ?>
                                                    <span class="small fw-600 text-dark"><?php echo htmlspecialchars($c['responsable_nom']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">Aucun</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="small text-muted"><i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($c['salle_principale'] ?? '-'); ?></span></td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-light border" onclick="viewClasseModules(<?php echo $c['id']; ?>, '<?php echo htmlspecialchars($c['code_classe']); ?>')"><i class="fas fa-eye text-info"></i> Modules</button>
                                                    <button class="btn btn-sm btn-light border" onclick="editClasse(<?php echo $c['id']; ?>)"><i class="fas fa-edit text-primary"></i></button>
                                                    <a class="btn btn-sm btn-light border text-danger" href="index.php?delete=classe&id=<?php echo $c['id']; ?>" onclick="return confirm('Archiver cette classe ?');"><i class="fas fa-trash-alt"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                
                <div class="tab-pane fade <?php echo $activeTab === 'modules' ? 'show active' : ''; ?>" id="modules" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-700 text-dark mb-0">Modules d'Enseignement</h5>
                        <input type="text" class="form-control form-control-sm" style="max-width: 250px;" placeholder="Rechercher..." data-table-search="modulesTable">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle" id="modulesTable">
                            <thead>
                                <tr>
                                    <th>Code Module</th>
                                    <th>Titre</th>
                                    <th>Filière</th>
                                    <th>Niveau & Semestre</th>
                                    <th>Type</th>
                                    <th>Responsable</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($modules)): ?>
                                    <tr><td colspan="7" class="text-center text-muted">Aucun module configuré.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($modules as $m): ?>
                                        <tr>
                                            <td class="fw-600"><?php echo htmlspecialchars($m['code_module']); ?></td>
                                            <td class="fw-600"><?php echo htmlspecialchars($m['titre']); ?></td>
                                            <td>
                                                <?php if ($m['filiere_id']): ?>
                                                    <span class="badge-custom badge-custom-info"><?php echo htmlspecialchars($m['filiere_id']); 
                                                <?php else: ?>
                                                    <span class="text-muted small">Aucune</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>Année <?php echo $m['niveau']; ?> / Semestre <?php echo $m['semestre'] ?? '-'; ?></td>
                                            <td>
                                                <span class="badge-custom <?php echo $m['type_module'] === 'Majeur' ? 'badge-custom-info' : 'badge-custom-warning'; ?>">
                                                    <?php echo htmlspecialchars($m['type_module']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                    
                                                    $respName = '';
                                                    foreach ($enseignants as $ens) {
                                                        if ($ens['id'] == $m['responsable_id']) {
                                                            $respName = $ens['nom'] . ' ' . $ens['prenom'];
                                                            break;
                                                        }
                                                    }
                                                    echo $respName ? htmlspecialchars($respName) : '<span class="text-muted small">Non affecté</span>';
                                                ?>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-light border" onclick="openAffectationModal(<?php echo $m['id']; ?>, '<?php echo htmlspecialchars($m['code_module'] . ' - ' . $m['titre']); ?>')"><i class="fas fa-link text-success"></i> Classe</button>
                                                    <button class="btn btn-sm btn-light border" onclick="editModule(<?php echo $m['id']; ?>)"><i class="fas fa-edit text-primary"></i></button>
                                                    <a class="btn btn-sm btn-light border text-danger" href="index.php?delete=module&id=<?php echo $m['id']; ?>" onclick="return confirm('Archiver ce module ?');"><i class="fas fa-trash-alt"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                
                <div class="tab-pane fade <?php echo $activeTab === 'elements' ? 'show active' : ''; ?>" id="elements" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-700 text-dark mb-0">Éléments (Matières)</h5>
                        <input type="text" class="form-control form-control-sm" style="max-width: 250px;" placeholder="Rechercher..." data-table-search="elementsTable">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle" id="elementsTable">
                            <thead>
                                <tr>
                                    <th>Code Matière</th>
                                    <th>Titre</th>
                                    <th>Module Associé</th>
                                    <th>Type</th>
                                    <th>Heures (C/TP/TD)</th>
                                    <th>Enseignant</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($elements)): ?>
                                    <tr><td colspan="7" class="text-center text-muted">Aucun élément/matière configuré.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($elements as $el): ?>
                                        <tr>
                                            <td class="fw-600"><?php echo htmlspecialchars($el['code_element']); ?></td>
                                            <td class="fw-600"><?php echo htmlspecialchars($el['titre']); ?></td>
                                            <td><span class="small fw-600 text-secondary"><?php echo htmlspecialchars($el['code_module'] . ' - ' . $el['module_titre']); ?></span></td>
                                            <td><span class="badge-custom badge-custom-info"><?php echo htmlspecialchars($el['type_element']); ?></span></td>
                                            <td class="small">
                                                <strong><?php echo $el['volume_horaire'] ?? 0; ?>h</strong> 
                                                (<?php echo $el['volume_cours'] ?? 0; ?>/<?php echo $el['volume_tp'] ?? 0; ?>/<?php echo $el['volume_td'] ?? 0; ?>)
                                            </td>
                                            <td>
                                                <?php if (!empty($el['enseignant_nom'])): ?>
                                                    <span class="small fw-600 text-dark"><i class="fas fa-user-chalkboard text-muted me-1"></i> <?php echo htmlspecialchars($el['enseignant_nom']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">Non affecté</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-light border" onclick="editElement(<?php echo $el['id']; ?>)"><i class="fas fa-edit text-primary"></i></button>
                                                    <a class="btn btn-sm btn-light border text-danger" href="index.php?delete=element&id=<?php echo $el['id']; ?>" onclick="return confirm('Archiver cette matière ?');"><i class="fas fa-trash-alt"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                
                <div class="tab-pane fade <?php echo $activeTab === 'import' ? 'show active' : ''; ?>" id="import" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h5 class="fw-700 text-dark mb-3"><i class="fas fa-file-upload text-primary me-2"></i>Importer la Structure</h5>
                            <p class="text-muted">Importez des filières, des modules et des éléments d'enseignement de manière groupée à partir d'un fichier CSV ou XML.</p>
                            
                            <form method="POST" action="index.php" enctype="multipart/form-data" class="card p-4 border border-light rounded-4 bg-light bg-opacity-50">
                                <input type="hidden" name="action" value="import_structure">
                                <div class="mb-4">
                                    <label class="form-label fw-600 text-dark">Sélectionner le fichier (.csv ou .xml)</label>
                                    <input type="file" name="import_file" class="form-control" accept=".csv, .xml" required>
                                </div>
                                <button type="submit" class="btn btn-premium w-100 py-3" style="background: var(--admin-gradient);">
                                    <i class="fas fa-upload me-2"></i> Lancer l'Importation
                                </button>
                            </form>
                        </div>
                        
                        <div class="col-lg-6">
                            <div class="card p-4 border border-light rounded-4 bg-white">
                                <h6 class="fw-700 text-dark mb-3"><i class="fas fa-info-circle text-info me-2"></i>Format et Directives d'Import</h6>
                                <div class="accordion" id="importGuidelines">
                                    <div class="accordion-item border-0 border-bottom">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed fw-600 text-dark px-0 bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#csvFormatGuide">
                                                Format CSV (Séparateur Point-Virgule)
                                            </button>
                                        </h2>
                                        <div id="csvFormatGuide" class="accordion-collapse collapse" data-bs-parent="#importGuidelines">
                                            <div class="accordion-body px-0 text-muted small">
                                                Le fichier CSV doit contenir les colonnes suivantes dans l'ordre, avec en-tête facultatif :<br>
                                                <code>Filiere_Alias;Filiere_Intitule;Filiere_Code;Filiere_Annee_Accred;Filiere_Annee_Fin;Module_Code;Module_Titre;Module_Niveau;Module_Semestre;Module_Type;Element_Code;Element_Titre;Element_Type;Element_Volume;Enseignant_Numero_Employe</code>
                                                <br><br>
                                                <strong>Exemple de ligne :</strong><br>
                                                <code>GI;Génie Informatique;GI-2026;2020;2026;ALG-101;Algèbre;1;1;Majeur;ALG-101-C;Algèbre - Cours;Cours;30;EMP-0001</code>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="accordion-item border-0">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed fw-600 text-dark px-0 bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#xmlFormatGuide">
                                                Structure XML Attendue
                                            </button>
                                        </h2>
                                        <div id="xmlFormatGuide" class="accordion-collapse collapse" data-bs-parent="#importGuidelines">
                                            <div class="accordion-body px-0 text-muted small">
                                                Structure de base du XML :
                                                <pre class="bg-light p-2 rounded mt-2" style="font-size: 0.75rem;">
&lt;structure&gt;
  &lt;filiere alias="GI" intitule="Génie Informatique" code="GI-2026" annee_accreditation="2020" annee_fin_accreditation="2026" niveau_etude="Bac+3"&gt;
    &lt;module code="ALG-101" titre="Algèbre" niveau="1" semestre="1" type="Majeur" responsable_employe_num="EMP-0001"&gt;
      &lt;element code="ALG-101-C" titre="Algèbre - Cours" type="Cours" volume_horaire="30" volume_cours="30" volume_tp="0" volume_td="0" enseignant_employe_num="EMP-0001" evaluation_type="Examen"/&gt;
    &lt;/module&gt;
  &lt;/filiere&gt;
&lt;/structure&gt;</pre>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

  
    <div class="modal fade" id="crudModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark" id="crudModalTitle">Chargement...</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div id="crudModalBody">
                </div>
            </div>
        </div>
    </div>

   
    <div class="modal fade" id="affectationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark">Affecter le Module à une Classe</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="associer_module_classe">
                    <input type="hidden" name="module_id" id="affect_module_id">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Module sélectionné</label>
                            <input type="text" class="form-control" id="affect_module_name" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Choisir la Classe <span class="text-danger">*</span></label>
                            <select class="form-select" name="classe_id" required>
                                <option value="">-- Sélectionner une classe --</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['code_classe'] . ' (' . $c['libelle'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Année Académique <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="annee_academique" value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>" required placeholder="Ex: 2026-2027">
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Affecter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="classeModulesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark">Modules de la Classe : <span id="classeTitleName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Code Module</th>
                                    <th>Titre</th>
                                    <th>Année Académique</th>
                                    <th>Matières (Éléments)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="classeModulesBody">
                                
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../../assets/js/main.js"></script>
    
    
    <script>
        const enseignants = <?php echo json_encode($enseignants); ?>;
        const filieres = <?php echo json_encode($filieres); ?>;
        const classes = <?php echo json_encode($classes); ?>;
        const modules = <?php echo json_encode($modules); ?>;

        function getEnseignantsOptions(selectedId = null) {
            let html = '<option value="">-- Aucun enseignant affecté --</option>';
            enseignants.forEach(ens => {
                const selected = ens.id == selectedId ? 'selected' : '';
                html += `<option value="${ens.id}" ${selected}>${ens.nom} ${ens.prenom} (${ens.specialite || 'Sans spécialité'})</option>`;
            });
            return html;
        }

        function getFilieresOptions(selectedId = null) {
            let html = '<option value="">-- Aucune filière --</option>';
            filieres.forEach(f => {
                const selected = f.id == selectedId ? 'selected' : '';
                html += `<option value="${f.id}" ${selected}>${f.alias} - ${f.intitule}</option>`;
            });
            return html;
        }

        function getModulesOptions(selectedId = null) {
            let html = '<option value="">-- Choisir un module --</option>';
            modules.forEach(m => {
                const selected = m.id == selectedId ? 'selected' : '';
                html += `<option value="${m.id}" ${selected}>${m.code_module} - ${m.titre}</option>`;
            });
            return html;
        }

        function openAddModal() {

            const activeTabButton = document.querySelector('#pedagogiqueTabs .nav-link.active');
            const target = activeTabButton.getAttribute('data-bs-target');
            
            let title = '';
            let bodyHtml = '';
            
            if (target === '#filieres') {
                title = 'Créer une Filière';
                bodyHtml = `
                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="add_filiere">
                        <div class="modal-body p-4 row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Alias de la Filière <span class="text-danger">*</span></label>
                                <input type="text" name="alias" class="form-control" placeholder="Ex: GI, GEE, GC" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Code Filière</label>
                                <input type="text" name="code_filiere" class="form-control" placeholder="Ex: FI-GI-2026">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600 text-dark">Intitulé Complet <span class="text-danger">*</span></label>
                                <input type="text" name="intitule" class="form-control" placeholder="Ex: Génie Informatique" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Année de Début d'Accréditation</label>
                                <input type="number" name="annee_accreditation" class="form-control" value="2020" min="2000" max="2100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Année de Fin d'Accréditation</label>
                                <input type="number" name="annee_fin_accreditation" class="form-control" value="2026" min="2000" max="2100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Durée des études (années)</label>
                                <input type="number" name="duree_etudes" class="form-control" value="3" min="1" max="5">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Nombre de Semestres</label>
                                <input type="number" name="nombre_semestres" class="form-control" value="6" min="1" max="10">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Niveau d'accréditation</label>
                                <input type="text" name="niveau_etude" class="form-control" placeholder="Ex: Bac+3, Bac+5">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Coordonnateur Pédagogique</label>
                                <select name="coordinateur_id" class="form-select">
                                    ${getEnseignantsOptions()}
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600 text-dark">Description pédagogique</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Description sommaire..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-top border-light p-4">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Créer la Filière</button>
                        </div>
                    </form>
                `;
            } else if (target === '#classes') {
                title = 'Créer une Classe';
                bodyHtml = `
                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="add_classe">
                        <div class="modal-body p-4 row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Filière d'appartenance <span class="text-danger">*</span></label>
                                <select name="filiere_id" class="form-select" required>
                                    ${getFilieresOptions()}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Code Classe <span class="text-danger">*</span></label>
                                <input type="text" name="code_classe" class="form-control" placeholder="Ex: GI-1-A" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600 text-dark">Libellé de la classe <span class="text-danger">*</span></label>
                                <input type="text" name="libelle" class="form-control" placeholder="Ex: Génie Informatique - 1ère année - Groupe A" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Niveau/Année (1, 2, 3...) <span class="text-danger">*</span></label>
                                <input type="number" name="niveau" class="form-control" value="1" min="1" max="5" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Semestre actuel</label>
                                <input type="number" name="semestre" class="form-control" placeholder="Ex: 1" min="1" max="10">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Effectif Max</label>
                                <input type="number" name="effectif_max" class="form-control" value="40" min="1" max="200">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Enseignant Responsable</label>
                                <select name="responsable_id" class="form-select">
                                    ${getEnseignantsOptions()}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Salle principale</label>
                                <input type="text" name="salle_principale" class="form-control" placeholder="Ex: Amphi B, Salle 4">
                            </div>
                        </div>
                        <div class="modal-footer border-top border-light p-4">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Créer la Classe</button>
                        </div>
                    </form>
                `;
            } else if (target === '#modules') {
                title = 'Créer un Module';
                bodyHtml = `
                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="add_module">
                        <div class="modal-body p-4 row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Code Module <span class="text-danger">*</span></label>
                                <input type="text" name="code_module" class="form-control" placeholder="Ex: M101, ALG-101" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Titre du module <span class="text-danger">*</span></label>
                                <input type="text" name="titre" class="form-control" placeholder="Ex: Mathématiques Fondamentales" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Niveau/Année <span class="text-danger">*</span></label>
                                <input type="number" name="niveau" class="form-control" value="1" min="1" max="5" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Semestre</label>
                                <input type="number" name="semestre" class="form-control" placeholder="Ex: 1" min="1" max="10">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Filière liée</label>
                                <select name="filiere_id" class="form-select">
                                    ${getFilieresOptions()}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Type de Module</label>
                                <select name="type_module" class="form-select">
                                    <option value="Majeur">Majeur</option>
                                    <option value="Mineur">Mineur</option>
                                    <option value="Transversal">Transversal</option>
                                    <option value="Libre">Libre</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Crédits ECTS</label>
                                <input type="number" name="credit_ects" class="form-control" value="6" min="0" max="30">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Volume Horaire (heures)</label>
                                <input type="number" name="volume_horaire" class="form-control" placeholder="Ex: 40">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Enseignant Responsable</label>
                                <select name="responsable_id" class="form-select">
                                    ${getEnseignantsOptions()}
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600 text-dark">Description</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-top border-light p-4">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Créer le Module</button>
                        </div>
                    </form>
                `;
            } else if (target === '#elements') {
                title = 'Créer une Matière (Élément)';
                bodyHtml = `
                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="add_element">
                        <div class="modal-body p-4 row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Module parent <span class="text-danger">*</span></label>
                                <select name="module_id" class="form-select" required>
                                    ${getModulesOptions()}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Code Élément/Matière <span class="text-danger">*</span></label>
                                <input type="text" name="code_element" class="form-control" placeholder="Ex: ALG-101-C" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600 text-dark">Titre de la matière <span class="text-danger">*</span></label>
                                <input type="text" name="titre" class="form-control" placeholder="Ex: Algèbre Linéaire - Cours" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Type d'élément</label>
                                <select name="type_element" class="form-select">
                                    <option value="Cours">Cours</option>
                                    <option value="TP">TP</option>
                                    <option value="TD">TD</option>
                                    <option value="Projet">Projet</option>
                                    <option value="Séminaire">Séminaire</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Volume Horaire Global</label>
                                <input type="number" name="volume_horaire" class="form-control" placeholder="Ex: 30" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Crédits ECTS</label>
                                <input type="number" name="credit_ects" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Heures de Cours</label>
                                <input type="number" name="volume_cours" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Heures de TP</label>
                                <input type="number" name="volume_tp" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Heures de TD</label>
                                <input type="number" name="volume_td" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Enseignant de la matière</label>
                                <select name="enseignant_id" class="form-select">
                                    ${getEnseignantsOptions()}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-600 text-dark">Type d'évaluation</label>
                                <select name="evaluation_type" class="form-select">
                                    <option value="Examen">Examen</option>
                                    <option value="Contrôle">Contrôle</option>
                                    <option value="Projet">Projet</option>
                                    <option value="Participation">Participation</option>
                                    <option value="Mixte">Mixte</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Poids CC (%)</label>
                                <input type="number" name="poids_cc" class="form-control" value="30.00" step="0.01">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Poids Examen (%)</label>
                                <input type="number" name="poids_examen" class="form-control" value="70.00" step="0.01">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-600 text-dark">Note min passage</label>
                                <input type="number" name="note_min_passage" class="form-control" value="10.00" step="0.01">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-600 text-dark">Prérequis</label>
                                <input type="text" name="prerequis" class="form-control" placeholder="Ex: ALG-100 ou Notions d'algèbre">
                            </div>
                        </div>
                        <div class="modal-footer border-top border-light p-4">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Créer la Matière</button>
                        </div>
                    </form>
                `;
            } else {
                return; 
            }

            document.getElementById('crudModalTitle').textContent = title;
            document.getElementById('crudModalBody').innerHTML = bodyHtml;
            const modal = new bootstrap.Modal(document.getElementById('crudModal'));
            modal.show();
        }

        function editFiliere(id) {
            fetch(`index.php?ajax=1&action=get_filiere&id=${id}`)
                .then(r => r.json())
                .then(f => {
                    const html = `
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="edit_filiere">
                            <input type="hidden" name="id" value="${f.id}">
                            <div class="modal-body p-4 row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Alias de la Filière <span class="text-danger">*</span></label>
                                    <input type="text" name="alias" class="form-control" value="${f.alias}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Code Filière</label>
                                    <input type="text" name="code_filiere" class="form-control" value="${f.code_filiere || ''}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Intitulé Complet <span class="text-danger">*</span></label>
                                    <input type="text" name="intitule" class="form-control" value="${f.intitule}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Année de Début d'Accréditation</label>
                                    <input type="number" name="annee_accreditation" class="form-control" value="${f.annee_accreditation || ''}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Année de Fin d'Accréditation</label>
                                    <input type="number" name="annee_fin_accreditation" class="form-control" value="${f.annee_fin_accreditation || ''}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Durée des études (années)</label>
                                    <input type="number" name="duree_etudes" class="form-control" value="${f.duree_etudes || 3}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Nombre de Semestres</label>
                                    <input type="number" name="nombre_semestres" class="form-control" value="${f.nombre_semestres || 6}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Niveau d'accréditation</label>
                                    <input type="text" name="niveau_etude" class="form-control" value="${f.niveau_etude || ''}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Coordonnateur Pédagogique</label>
                                    <select name="coordinateur_id" class="form-select">
                                        ${getEnseignantsOptions(f.coordinateur_id)}
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Description pédagogique</label>
                                    <textarea name="description" class="form-control" rows="3">${f.description || ''}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-top border-light p-4">
                                <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer Modifications</button>
                            </div>
                        </form>
                    `;
                    document.getElementById('crudModalTitle').textContent = 'Modifier la Filière : ' + f.alias;
                    document.getElementById('crudModalBody').innerHTML = html;
                    const modal = new bootstrap.Modal(document.getElementById('crudModal'));
                    modal.show();
                });
        }

        function editClasse(id) {
            fetch(`index.php?ajax=1&action=get_classe&id=${id}`)
                .then(r => r.json())
                .then(c => {
                    const html = `
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="edit_classe">
                            <input type="hidden" name="id" value="${c.id}">
                            <div class="modal-body p-4 row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Filière d'appartenance <span class="text-danger">*</span></label>
                                    <select name="filiere_id" class="form-select" required>
                                        ${getFilieresOptions(c.filiere_id)}
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Code Classe <span class="text-danger">*</span></label>
                                    <input type="text" name="code_classe" class="form-control" value="${c.code_classe}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Libellé de la classe <span class="text-danger">*</span></label>
                                    <input type="text" name="libelle" class="form-control" value="${c.libelle}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Niveau/Année <span class="text-danger">*</span></label>
                                    <input type="number" name="niveau" class="form-control" value="${c.niveau}" min="1" max="5" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Semestre actuel</label>
                                    <input type="number" name="semestre" class="form-control" value="${c.semestre || ''}" min="1" max="10">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Effectif Max</label>
                                    <input type="number" name="effectif_max" class="form-control" value="${c.effectif_max || 40}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Enseignant Responsable</label>
                                    <select name="responsable_id" class="form-select">
                                        ${getEnseignantsOptions(c.responsable_id)}
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Salle principale</label>
                                    <input type="text" name="salle_principale" class="form-control" value="${c.salle_principale || ''}">
                                </div>
                            </div>
                            <div class="modal-footer border-top border-light p-4">
                                <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer Modifications</button>
                            </div>
                        </form>
                    `;
                    document.getElementById('crudModalTitle').textContent = 'Modifier la Classe : ' + c.code_classe;
                    document.getElementById('crudModalBody').innerHTML = html;
                    const modal = new bootstrap.Modal(document.getElementById('crudModal'));
                    modal.show();
                });
        }

        function editModule(id) {
            fetch(`index.php?ajax=1&action=get_module&id=${id}`)
                .then(r => r.json())
                .then(m => {
                    const html = `
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="edit_module">
                            <input type="hidden" name="id" value="${m.id}">
                            <div class="modal-body p-4 row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Code Module <span class="text-danger">*</span></label>
                                    <input type="text" name="code_module" class="form-control" value="${m.code_module}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Titre du module <span class="text-danger">*</span></label>
                                    <input type="text" name="titre" class="form-control" value="${m.titre}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Niveau/Année <span class="text-danger">*</span></label>
                                    <input type="number" name="niveau" class="form-control" value="${m.niveau}" min="1" max="5" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Semestre</label>
                                    <input type="number" name="semestre" class="form-control" value="${m.semestre || ''}" min="1" max="10">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Filière liée</label>
                                    <select name="filiere_id" class="form-select">
                                        ${getFilieresOptions(m.filiere_id)}
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Type de Module</label>
                                    <select name="type_module" class="form-select">
                                        <option value="Majeur" ${m.type_module === 'Majeur' ? 'selected' : ''}>Majeur</option>
                                        <option value="Mineur" ${m.type_module === 'Mineur' ? 'selected' : ''}>Mineur</option>
                                        <option value="Transversal" ${m.type_module === 'Transversal' ? 'selected' : ''}>Transversal</option>
                                        <option value="Libre" ${m.type_module === 'Libre' ? 'selected' : ''}>Libre</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Crédits ECTS</label>
                                    <input type="number" name="credit_ects" class="form-control" value="${m.credit_ects || 0}" min="0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Volume Horaire (heures)</label>
                                    <input type="number" name="volume_horaire" class="form-control" value="${m.volume_horaire || ''}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Enseignant Responsable</label>
                                    <select name="responsable_id" class="form-select">
                                        ${getEnseignantsOptions(m.responsable_id)}
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Description</label>
                                    <textarea name="description" class="form-control" rows="2">${m.description || ''}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-top border-light p-4">
                                <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer Modifications</button>
                            </div>
                        </form>
                    `;
                    document.getElementById('crudModalTitle').textContent = 'Modifier le Module : ' + m.code_module;
                    document.getElementById('crudModalBody').innerHTML = html;
                    const modal = new bootstrap.Modal(document.getElementById('crudModal'));
                    modal.show();
                });
        }

        function editElement(id) {
            fetch(`index.php?ajax=1&action=get_element&id=${id}`)
                .then(r => r.json())
                .then(el => {
                    const html = `
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="edit_element">
                            <input type="hidden" name="id" value="${el.id}">
                            <div class="modal-body p-4 row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Module parent <span class="text-danger">*</span></label>
                                    <select name="module_id" class="form-select" required>
                                        ${getModulesOptions(el.module_id)}
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Code Élément/Matière <span class="text-danger">*</span></label>
                                    <input type="text" name="code_element" class="form-control" value="${el.code_element}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Titre de la matière <span class="text-danger">*</span></label>
                                    <input type="text" name="titre" class="form-control" value="${el.titre}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Type d'élément</label>
                                    <select name="type_element" class="form-select">
                                        <option value="Cours" ${el.type_element === 'Cours' ? 'selected' : ''}>Cours</option>
                                        <option value="TP" ${el.type_element === 'TP' ? 'selected' : ''}>TP</option>
                                        <option value="TD" ${el.type_element === 'TD' ? 'selected' : ''}>TD</option>
                                        <option value="Projet" ${el.type_element === 'Projet' ? 'selected' : ''}>Projet</option>
                                        <option value="Séminaire" ${el.type_element === 'Séminaire' ? 'selected' : ''}>Séminaire</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Volume Horaire Global</label>
                                    <input type="number" name="volume_horaire" class="form-control" value="${el.volume_horaire || ''}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Crédits ECTS</label>
                                    <input type="number" name="credit_ects" class="form-control" value="${el.credit_ects || 0}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Heures de Cours</label>
                                    <input type="number" name="volume_cours" class="form-control" value="${el.volume_cours || 0}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Heures de TP</label>
                                    <input type="number" name="volume_tp" class="form-control" value="${el.volume_tp || 0}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Heures de TD</label>
                                    <input type="number" name="volume_td" class="form-control" value="${el.volume_td || 0}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Enseignant de la matière</label>
                                    <select name="enseignant_id" class="form-select">
                                        ${getEnseignantsOptions(el.enseignant_id)}
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Type d'évaluation</label>
                                    <select name="evaluation_type" class="form-select">
                                        <option value="Examen" ${el.evaluation_type === 'Examen' ? 'selected' : ''}>Examen</option>
                                        <option value="Contrôle" ${el.evaluation_type === 'Contrôle' ? 'selected' : ''}>Contrôle</option>
                                        <option value="Projet" ${el.evaluation_type === 'Projet' ? 'selected' : ''}>Projet</option>
                                        <option value="Participation" ${el.evaluation_type === 'Participation' ? 'selected' : ''}>Participation</option>
                                        <option value="Mixte" ${el.evaluation_type === 'Mixte' ? 'selected' : ''}>Mixte</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Poids CC (%)</label>
                                    <input type="number" name="poids_cc" class="form-control" value="${el.poids_cc}" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Poids Examen (%)</label>
                                    <input type="number" name="poids_examen" class="form-control" value="${el.poids_examen}" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Note min passage</label>
                                    <input type="number" name="note_min_passage" class="form-control" value="${el.note_min_passage}" step="0.01">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Prérequis</label>
                                    <input type="text" name="prerequis" class="form-control" value="${el.prerequis || ''}">
                                </div>
                            </div>
                            <div class="modal-footer border-top border-light p-4">
                                <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer Modifications</button>
                            </div>
                        </form>
                    `;
                    document.getElementById('crudModalTitle').textContent = 'Modifier la Matière : ' + el.code_element;
                    document.getElementById('crudModalBody').innerHTML = html;
                    const modal = new bootstrap.Modal(document.getElementById('crudModal'));
                    modal.show();
                });
        }

        function openAffectationModal(moduleId, moduleName) {
            document.getElementById('affect_module_id').value = moduleId;
            document.getElementById('affect_module_name').value = moduleName;
            
            const modal = new bootstrap.Modal(document.getElementById('affectationModal'));
            modal.show();
        }

        function viewClasseModules(classeId, classeName) {
            document.getElementById('classeTitleName').innerText = classeName;
            const body = document.getElementById('classeModulesBody');
            body.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin me-2"></i>Chargement...</td></tr>';
            
            const modal = new bootstrap.Modal(document.getElementById('classeModulesModal'));
            modal.show();

            fetch(`index.php?ajax=1&action=get_classe_modules&classe_id=${classeId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.length === 0) {
                        body.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">Aucun module n\'est affecté à cette classe pour le moment.</td></tr>';
                        return;
                    }
                    body.innerHTML = '';
                    data.forEach(item => {
                        body.innerHTML += `
                            <tr>
                                <td class="fw-bold">${item.code_module}</td>
                                <td>${item.module_titre}</td>
                                <td>${item.annee_academique}</td>
                                <td class="small text-muted">${item.elements_list || 'Aucune matière'}</td>
                                <td>
                                    <a class="btn btn-sm btn-light border text-danger" href="index.php?delete=relation&classe_id=${classeId}&module_id=${item.module_id}&annee=${item.annee_academique}" onclick="return confirm('Dissocier ce module de la classe ?');">
                                        <i class="fas fa-unlink"></i> Dissocier
                                    </a>
                                </td>
                            </tr>
                        `;
                    });
                })
                .catch(err => {
                    body.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Erreur lors de la récupération des modules.</td></tr>';
                });
        }
    </script>
</body>
</html>