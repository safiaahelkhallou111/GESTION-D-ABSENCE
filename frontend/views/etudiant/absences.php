<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/AbsenceManager.php';

requireRole('Etudiant');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';
$success = '';

$absenceManager = new AbsenceManager($pdo);

$studentId = null;
$studentClasse = '';
try {
    $stmt = $pdo->prepare('SELECT id, classe FROM etudiants WHERE utilisateur_id = ? AND deleted_at IS NULL');
    $stmt->execute([$currentUser['id']]);
    $student = $stmt->fetch();
    if ($student) {
        $studentId = $student['id'];
        $studentClasse = $student['classe'];
    }
} catch (Exception $e) {}

$activeTab = $_GET['tab'] ?? ($_POST['tab'] ?? 'dossier');
if (!in_array($activeTab, ['dossier', 'justifs', 'reclamations', 'permissions'])) {
    $activeTab = 'dossier';
}

$academicYears = $absenceManager->getAcademicYears();
$selectedYear = $_GET['annee'] ?? ($_POST['annee'] ?? (date('Y') . '-' . (date('Y') + 1)));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'upload_justificatif') {
        $activeTab = 'justifs';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        
        if ($studentId && $absenceId > 0 && isset($_FILES['justificatif'])) {
            $file = $_FILES['justificatif'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Erreur lors du transfert du fichier.';
            } else {
                $allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg'];
                $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                if (!in_array($fileExtension, $allowedExtensions)) {
                    $error = 'Seuls les formats PDF, PNG, JPG, JPEG sont autorisés.';
                } elseif ($file['size'] > 5 * 1024 * 1024) { 
                    $error = 'Le fichier est trop volumineux (max 5 Mo).';
                } else {
                    $targetDir = __DIR__ . '/../uploads/justificatifs/';
                    if (!is_dir($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    
                    $newFilename = 'justif_' . $absenceId . '_' . uniqid() . '.' . $fileExtension;
                    $targetFilePath = $targetDir . $newFilename;
                    
                    if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                        try {
                            $stmt = $pdo->prepare('
                                UPDATE absences 
                                SET justificatif_path = ?, remarque = CONCAT(IFNULL(remarque, ""), " [Justificatif déposé par l\'étudiant]")
                                WHERE id = ? AND etudiant_id = ?
                            ');
                            $stmt->execute(['uploads/justificatifs/' . $newFilename, $absenceId, $studentId]);
                            $success = 'Justificatif déposé avec succès ! L\'administration va le vérifier.';
                        } catch (PDOException $e) {
                            $error = 'Erreur SQL lors du dépôt : ' . $e->getMessage();
                        }
                    } else {
                        $error = 'Impossible de copier le fichier sur le serveur.';
                    }
                }
            }
        } else {
            $error = 'Paramètres invalides ou dossier étudiant introuvable.';
        }
    }
    
    elseif ($action === 'submit_reclamation') {
        $activeTab = 'reclamations';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        
        if ($studentId && $absenceId > 0 && !empty($message)) {
            if ($absenceManager->createReclamation($absenceId, $studentId, $message)) {
                $success = 'Votre réclamation a été soumise avec succès à l\'administration.';
            } else {
                $error = 'Impossible de soumettre cette réclamation. Une réclamation existe peut-être déjà pour cette absence.';
            }
        } else {
            $error = 'Paramètres invalides ou message vide.';
        }
    }
    
    elseif ($action === 'submit_permission') {
        $activeTab = 'permissions';
        $teacherId = (int)($_POST['enseignant_id'] ?? 0);
        $elementId = (int)($_POST['element_id'] ?? 0);
        $dateSeance = $_POST['date_seance'] ?? '';
        $message = trim($_POST['message'] ?? '');
        
        if ($studentId && $teacherId > 0 && !empty($dateSeance) && !empty($message)) {
            
            $elIdParam = $elementId > 0 ? $elementId : null;
            if ($absenceManager->createPermissionRequest($studentId, $teacherId, $elIdParam, $dateSeance, $message)) {
                $success = 'Votre demande de permission a été envoyée à l\'enseignant.';
            } else {
                $error = 'Erreur lors de l\'envoi de la demande de permission.';
            }
        } else {
            $error = 'Veuillez remplir tous les champs obligatoires.';
        }
    }
}

$absences = [];
if ($studentId) {
    $absences = $absenceManager->getAbsencesByStudent($studentId, $selectedYear);
}

$totalAbsences = 0;
$justifiedAbsences = 0;
$nonJustifiedAbsences = 0;
$absencesSummary = [];

foreach ($absences as $a) {
    if ($a['etat'] !== 'annulee') {
        $totalAbsences++;
        if ($a['etat'] === 'justifiee') {
            $justifiedAbsences++;
        } else {
            $nonJustifiedAbsences++;
        }
        
        $elId = $a['element_id'] ?: 0;
        if (!isset($absencesSummary[$elId])) {
            $absencesSummary[$elId] = [
                'id' => $elId,
                'titre' => $a['element_titre'] ?: 'Matière inconnue',
                'code' => $a['code_element'] ?: 'N/A',
                'total' => 0,
                'justifiees' => 0,
                'non_justifiees' => 0
            ];
        }
        $absencesSummary[$elId]['total']++;
        if ($a['etat'] === 'justifiee') {
            $absencesSummary[$elId]['justifiees']++;
        } else {
            $absencesSummary[$elId]['non_justifiees']++;
        }
    }
}

$warnings = [];
if ($studentId) {
    $warnings = $absenceManager->getWarnings($studentId, $selectedYear);
}

$reclamations = [];
if ($studentId) {
    $reclamations = $absenceManager->getReclamationsForStudent($studentId);
}

$permissions = [];
if ($studentId) {
    $permissions = $absenceManager->getPermissionsForStudent($studentId);
}

$classElements = [];
if ($studentId) {
    try {
        $stmt = $pdo->prepare('
            SELECT DISTINCT element_id as id, code_element, element_titre as titre, enseignant_id, enseignant_nom
            FROM vue_structure_pedagogique
            WHERE code_classe = ? AND element_id IS NOT NULL
        ');
        $stmt->execute([$studentClasse]);
        $classElements = $stmt->fetchAll();
    } catch (Exception $e) {}
}

$allTeachers = [];
try {
    $allTeachers = $pdo->query('SELECT id, nom, prenom FROM enseignants WHERE deleted_at IS NULL ORDER BY nom, prenom')->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Absences - Étudiant</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .nav-pills .nav-link.active {
            background: var(--etu-gradient) !important;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);
        }
        .nav-pills .nav-link {
            color: #4b5563;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .nav-pills .nav-link:hover:not(.active) {
            background-color: #f3f4f6;
            color: #1f2937;
        }
        .stat-card {
            border-radius: 16px;
            padding: 1.5rem;
            background: #fff;
            border: 1px solid #f3f4f6;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
        }
    </style>
</head>
<body class="role-etudiant">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-etu sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="home.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2 align-items-center">
                    <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-home"></i> Accueil</a></li>
                    <li class="nav-item"><a class="nav-link active" href="absences.php"><i class="fas fa-calendar-times"></i> Mes Absences</a></li>
                    
                    <?php include __DIR__ . '/../includes/notifications_widget.php'; ?>

                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle bg-white bg-opacity-10 rounded px-3" href="#" id="userMenu" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($currentUser['login']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                            <li><a class="dropdown-item" href="../account/profile.php"><i class="fas fa-user me-2"></i> Mon Profil</a></li>
                            <li><a class="dropdown-item" href="../account/settings.php"><i class="fas fa-cog me-2"></i> Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-5">
        <div class="mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="fw-800 text-primary mb-1">Mon Dossier d'Absences</h1>
                <p class="text-muted mb-0">Consultez vos absences, déposez vos justificatifs et formulez vos demandes.</p>
            </div>
            
            
            <div>
                <ul class="nav nav-pills gap-2 bg-light p-1 rounded-3 border">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'dossier' ? 'active' : ''; ?>" href="?tab=dossier&annee=<?php echo urlencode($selectedYear); ?>">
                            <i class="fas fa-folder me-1"></i> Dossier
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'justifs' ? 'active' : ''; ?>" href="?tab=justifs&annee=<?php echo urlencode($selectedYear); ?>">
                            <i class="fas fa-file-invoice me-1"></i> Justificatifs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'reclamations' ? 'active' : ''; ?>" href="?tab=reclamations&annee=<?php echo urlencode($selectedYear); ?>">
                            <i class="fas fa-exclamation-circle me-1"></i> Réclamations
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'permissions' ? 'active' : ''; ?>" href="?tab=permissions&annee=<?php echo urlencode($selectedYear); ?>">
                            <i class="fas fa-handshake me-1"></i> Permissions
                        </a>
                    </li>
                </ul>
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

        
        <?php if (!empty($warnings)): ?>
            <div class="alert alert-warning border-0 shadow-sm rounded-4 py-3 px-4 d-flex align-items-start gap-3 mb-4 animate-fade-in" style="background-color: #fffbeb; border-left: 5px solid #d97706 !important;">
                <i class="fas fa-skull-crossbones fs-3 text-warning mt-1"></i>
                <div>
                    <h6 class="fw-700 text-warning-dark mb-1">Avertissement : Seuil d'absences atteint !</h6>
                    <p class="mb-0 text-muted small">
                        Vous avez atteint ou dépassé le seuil d'avertissement de <strong><?php echo $absenceManager->getConfig('seuil_avertissement_absences', '3'); ?> absences</strong> dans les matières suivantes :
                        <ul class="mb-0 mt-1 small">
                            <?php foreach ($warnings as $w): ?>
                                <li><strong><?php echo htmlspecialchars($w['element_titre']); ?></strong> (<?php echo $w['total_absences']; ?> absences)</li>
                            <?php endforeach; ?>
                        </ul>
                    </p>
                </div>
            </div>
        <?php endif; ?>

       
        <div class="card-glass p-3 mb-4 d-flex justify-content-between align-items-center animate-fade-in-up">
            <span class="text-muted fw-600 small"><i class="fas fa-filter me-1"></i> Année Académique :</span>
            <form method="GET" action="absences.php" class="d-flex align-items-center gap-2">
                <input type="hidden" name="tab" value="<?php echo $activeTab; ?>">
                <select name="annee" class="form-select form-select-sm border-light-subtle rounded-3" style="width: 160px;" onchange="this.form.submit()">
                    <?php foreach ($academicYears as $y): ?>
                        <option value="<?php echo $y; ?>" <?php echo $selectedYear === $y ? 'selected' : ''; ?>><?php echo htmlspecialchars($y); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        
        <?php if ($activeTab === 'dossier'): ?>
            <div class="row g-4 animate-fade-in-up">
  
                <div class="col-md-3">
                    <div class="space-y-4">
                        <div class="stat-card text-center">
                            <div class="text-muted small fw-600 mb-2">Total Absences</div>
                            <h2 class="fw-800 text-dark mb-0"><?php echo $totalAbsences; ?></h2>
                        </div>
                        <div class="stat-card text-center border-success" style="border-left: 4px solid #10b981;">
                            <div class="text-muted small fw-600 mb-2">Justifiées</div>
                            <h2 class="fw-800 text-success mb-0"><?php echo $justifiedAbsences; ?></h2>
                        </div>
                        <div class="stat-card text-center border-danger" style="border-left: 4px solid #ef4444;">
                            <div class="text-muted small fw-600 mb-2">Non Justifiées</div>
                            <h2 class="fw-800 text-danger mb-0"><?php echo $nonJustifiedAbsences; ?></h2>
                        </div>
                    </div>
                </div>

               
                <div class="col-md-9">
                   
                    <div class="card-glass p-4 mb-4">
                        <h5 class="fw-700 text-dark mb-4">Résumé par matière</h5>
                        <div class="table-responsive">
                            <table class="table table-custom align-middle">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Matière / Élément</th>
                                        <th class="text-center">Absences</th>
                                        <th class="text-center text-success">Justifiées</th>
                                        <th class="text-center text-danger">Non Justifiées</th>
                                        <th class="text-end">Alerte</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($absencesSummary)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">Aucune absence enregistrée pour cette année.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $seuil = (int)$absenceManager->getConfig('seuil_avertissement_absences', '3');
                                        foreach ($absencesSummary as $sum): 
                                        ?>
                                            <tr>
                                                <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($sum['code']); ?></span></td>
                                                <td class="fw-600 text-dark"><?php echo htmlspecialchars($sum['titre']); ?></td>
                                                <td class="text-center fw-bold"><?php echo $sum['total']; ?></td>
                                                <td class="text-center text-success fw-bold"><?php echo $sum['justifiees']; ?></td>
                                                <td class="text-center text-danger fw-bold"><?php echo $sum['non_justifiees']; ?></td>
                                                <td class="text-end">
                                                    <?php if ($sum['total'] >= $seuil): ?>
                                                        <span class="badge bg-danger rounded-pill px-2.5 py-1 text-white" title="Seuil dépassé !"><i class="fas fa-exclamation-triangle"></i> Risque d'exclusion</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success-subtle text-success px-2.5 py-1" style="background-color:#ecfdf5;"><i class="fas fa-check-circle"></i> OK</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-glass p-4">
                        <h5 class="fw-700 text-dark mb-4">Toutes mes absences</h5>
                        <div class="table-responsive">
                            <table class="table table-custom table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Date & Heure</th>
                                        <th>Matière</th>
                                        <th>Type Séance</th>
                                        <th>Enseignant</th>
                                        <th>État</th>
                                        <th class="text-end">Réclamation</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($absences)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">Félicitations, aucune absence enregistrée !</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($absences as $abs): ?>
                                            <tr>
                                                <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($abs['date_heure'])); ?></td>
                                                <td>
                                                    <div class="fw-600 text-dark"><?php echo htmlspecialchars($abs['element_titre'] ?: 'Matière inconnue'); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($abs['code_element']); ?></div>
                                                </td>
                                                <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($abs['type_seance']); ?></span></td>
                                                <td>M. <?php echo htmlspecialchars($abs['enseignant_prenom'] . ' ' . $abs['enseignant_nom']); ?></td>
                                                <td>
                                                    <?php if ($abs['etat'] === 'justifiee'): ?>
                                                        <span class="badge-custom badge-custom-success"><i class="fas fa-check-circle"></i> Justifiée</span>
                                                    <?php elseif ($abs['etat'] === 'annulee'): ?>
                                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-1 rounded-pill" style="font-size:0.75rem;"><i class="fas fa-ban"></i> Annulée</span>
                                                    <?php else: ?>
                                                        <span class="badge-custom badge-custom-danger"><i class="fas fa-times-circle"></i> Non justifiée</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <?php if ($abs['etat'] === 'non_justifiee'): ?>
                                                        <button class="btn btn-sm btn-outline-warning rounded-3" onclick="openClaimModal(<?php echo $abs['id']; ?>, '<?php echo htmlspecialchars($abs['element_titre'], ENT_QUOTES); ?>', '<?php echo $abs['date_heure']; ?>')">
                                                            Réclamer
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

  
        <?php if ($activeTab === 'justifs'): ?>
            <div class="card-glass p-4 animate-fade-in-up">
                <h5 class="fw-700 text-dark mb-4">Dépôt de justificatifs</h5>
                <p class="text-muted small mb-4">Retrouvez ci-dessous la liste de vos absences non justifiées. Vous devez téléverser un justificatif officiel (certificat médical, etc.) sous 48 heures pour validation.</p>
                
                <div class="table-responsive">
                    <table class="table table-custom table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Date & Heure</th>
                                <th>Matière</th>
                                <th>Type Séance</th>
                                <th>Enseignant</th>
                                <th>Justificatif actuel</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $nonJust = array_filter($absences, function($a) { return $a['etat'] === 'non_justifiee'; });
                            if (empty($nonJust)): 
                            ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-check-double fs-2 mb-3 text-success d-block"></i>
                                        Aucune absence non justifiée en attente de justificatif.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($nonJust as $nj): ?>
                                    <tr>
                                        <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($nj['date_heure'])); ?></td>
                                        <td>
                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($nj['element_titre'] ?: 'Matière inconnue'); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($nj['code_element']); ?></div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($nj['type_seance']); ?></span></td>
                                        <td>M. <?php echo htmlspecialchars($nj['enseignant_prenom'] . ' ' . $nj['enseignant_nom']); ?></td>
                                        <td>
                                            <?php if ($nj['justificatif_path']): ?>
                                                <a href="../<?php echo htmlspecialchars($nj['justificatif_path']); ?>" target="_blank" class="btn btn-sm btn-light border text-success">
                                                    <i class="fas fa-file-pdf me-1"></i> Voir Fichier
                                                </a>
                                            <?php else: ?>
                                                <span class="text-danger small fw-600"><i class="fas fa-times me-1"></i> Non fourni</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-premium px-3 py-1.5 rounded-3" style="background: var(--etu-gradient);" onclick="openUploadModal(<?php echo $nj['id']; ?>)">
                                                <i class="fas fa-upload me-1"></i> Déposer Justif
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($activeTab === 'reclamations'): ?>
            <div class="card-glass p-4 animate-fade-in-up">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-700 text-dark mb-0">Mes Réclamations</h5>
                    <button class="btn btn-sm btn-premium px-3" style="background: var(--etu-gradient);" data-bs-toggle="collapse" data-bs-target="#newReclForm">
                        <i class="fas fa-plus me-1"></i> Nouvelle Réclamation
                    </button>
                </div>

     
                <div class="collapse mb-4" id="newReclForm">
                    <div class="card border-0 bg-light p-4 rounded-4 shadow-sm">
                        <h6 class="fw-700 text-dark mb-3">Soumettre une réclamation</h6>
                        <form method="POST" action="absences.php">
                            <input type="hidden" name="action" value="submit_reclamation">
                            <input type="hidden" name="tab" value="reclamations">
                            <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-600 text-dark">Sélectionner l'absence concernée <span class="text-danger">*</span></label>
                                    <select name="absence_id" class="form-select" required>
                                        <option value="">-- Choisir une absence --</option>
                                        <?php foreach ($absences as $abs): ?>
                                            <?php if ($abs['etat'] !== 'annulee'): ?>
                                                <option value="<?php echo $abs['id']; ?>">
                                                    <?php echo date('d/m H:i', strtotime($abs['date_heure'])) . ' — ' . htmlspecialchars($abs['element_titre']) . ' (M. ' . htmlspecialchars($abs['enseignant_nom']) . ')'; ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Votre message de réclamation <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="3" placeholder="Expliquez la raison (ex: J'étais présent mais marqué absent...)" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-premium px-4" style="background: var(--etu-gradient);">Envoyer la réclamation</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

             
                <div class="table-responsive">
                    <table class="table table-custom table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Date Réclamation</th>
                                <th>Absence concernée</th>
                                <th>Message</th>
                                <th>Statut</th>
                                <th>Réponse Admin</th>
                                <th>Date Traitement</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reclamations)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-info-circle fs-2 mb-3 text-secondary d-block"></i>
                                        Vous n'avez soumis aucune réclamation.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reclamations as $rec): ?>
                                    <tr>
                                        <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($rec['created_at'])); ?></td>
                                        <td>
                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($rec['element_titre']); ?></div>
                                            <div class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($rec['date_heure'])) . ' — ' . htmlspecialchars($rec['type_seance']); ?></div>
                                        </td>
                                        <td class="small text-muted" style="max-width: 250px;"><?php echo htmlspecialchars($rec['message']); ?></td>
                                        <td>
                                            <?php if ($rec['statut'] === 'traitee'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success px-3 py-1 rounded-pill">Traitée (Acceptée)</span>
                                            <?php elseif ($rec['statut'] === 'refusee'): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1 rounded-pill">Refusée</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-1 rounded-pill">En cours d'étude</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($rec['reponse_admin'] ?: '-'); ?></td>
                                        <td class="small text-muted fw-600"><?php echo $rec['updated_at'] && $rec['statut'] !== 'en_attente' ? date('d/m/Y H:i', strtotime($rec['updated_at'])) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

     
        <?php if ($activeTab === 'permissions'): ?>
            <div class="card-glass p-4 animate-fade-in-up">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-700 text-dark mb-0">Demandes de Permission d'Absence</h5>
                    <button class="btn btn-sm btn-premium px-3" style="background: var(--etu-gradient);" data-bs-toggle="collapse" data-bs-target="#newPermForm">
                        <i class="fas fa-plus me-1"></i> Demander une permission
                    </button>
                </div>

           
                <div class="collapse mb-4" id="newPermForm">
                    <div class="card border-0 bg-light p-4 rounded-4 shadow-sm">
                        <h6 class="fw-700 text-dark mb-3">Nouvelle demande de permission</h6>
                        <form method="POST" action="absences.php">
                            <input type="hidden" name="action" value="submit_permission">
                            <input type="hidden" name="tab" value="permissions">
                            <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                            
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Sélectionner l'Enseignant <span class="text-danger">*</span></label>
                                    <select name="enseignant_id" class="form-select" required>
                                        <option value="">-- Enseignant --</option>
                                        <?php foreach ($allTeachers as $t): ?>
                                            <option value="<?php echo $t['id']; ?>">
                                                M. <?php echo htmlspecialchars($t['nom'] . ' ' . $t['prenom']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Matière / Élément <span class="text-muted">(optionnel)</span></label>
                                    <select name="element_id" class="form-select">
                                        <option value="">-- Matière --</option>
                                        <?php foreach ($classElements as $ce): ?>
                                            <option value="<?php echo $ce['id']; ?>">
                                                <?php echo htmlspecialchars($ce['code_element'] . ' - ' . $ce['titre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-600 text-dark">Date de la séance <span class="text-danger">*</span></label>
                                    <input type="date" name="date_seance" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-600 text-dark">Raison / Message explicatif <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="3" placeholder="Raison de votre absence prévue..." required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-premium px-4" style="background: var(--etu-gradient);">Envoyer la demande</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

         
                <div class="table-responsive">
                    <table class="table table-custom table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Date Demande</th>
                                <th>Enseignant</th>
                                <th>Matière</th>
                                <th>Date Séance</th>
                                <th>Message</th>
                                <th>Statut</th>
                                <th>Réponse Enseignant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($permissions)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fas fa-handshake fs-2 mb-3 text-secondary d-block"></i>
                                        Aucune demande de permission d'absence formulée.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($permissions as $p): ?>
                                    <tr>
                                        <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($p['created_at'])); ?></td>
                                        <td>M. <?php echo htmlspecialchars($p['enseignant_prenom'] . ' ' . $p['enseignant_nom']); ?></td>
                                        <td>
                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($p['element_titre'] ?: 'Non spécifiée'); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($p['code_element'] ?? ''); ?></div>
                                        </td>
                                        <td class="fw-600"><?php echo date('d/m/Y', strtotime($p['date_seance'])); ?></td>
                                        <td class="small text-muted" style="max-width: 250px;"><?php echo htmlspecialchars($p['message']); ?></td>
                                        <td>
                                            <?php if ($p['statut'] === 'approuvee'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill"><i class="fas fa-check-circle me-1"></i> Autorisée</span>
                                            <?php elseif ($p['statut'] === 'refusee'): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill"><i class="fas fa-times-circle me-1"></i> Refusée</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-1.5 rounded-pill"><i class="fas fa-clock me-1"></i> En attente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($p['reponse'] ?: '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-file-upload text-primary"></i>
                        Déposer un Justificatif
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="absences.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_justificatif">
                    <input type="hidden" name="tab" value="justifs">
                    <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                    <input type="hidden" name="absence_id" id="modal_absence_id">
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">Téléversez un certificat médical ou autre pièce justificative. Formats acceptés : PDF, PNG, JPG (Max 5Mo).</p>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Sélectionner le fichier justificatif <span class="text-danger">*</span></label>
                            <input type="file" name="justificatif" class="form-control" required accept=".pdf,.png,.jpg,.jpeg">
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--etu-gradient);">Envoyer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="claimModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark">
                        <i class="fas fa-exclamation-circle text-warning me-2"></i>
                        Soumettre une Réclamation
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="absences.php">
                    <input type="hidden" name="action" value="submit_reclamation">
                    <input type="hidden" name="tab" value="reclamations">
                    <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                    <input type="hidden" name="absence_id" id="claim_absence_id">
                    <div class="modal-body p-4">
                        <div class="mb-3 p-3 bg-light rounded-3">
                            <div class="small text-muted">Matière concernée :</div>
                            <div class="fw-bold text-dark" id="claim_subject_title"></div>
                            <div class="small text-muted mt-2">Date & Heure :</div>
                            <div class="fw-bold text-dark" id="claim_absence_date"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Message / Motif de réclamation <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control" rows="4" placeholder="Expliquez pourquoi vous réclamez (ex: J'étais en cours...)" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--etu-gradient);">Envoyer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>
        function openUploadModal(absenceId) {
            document.getElementById('modal_absence_id').value = absenceId;
            const myModal = new bootstrap.Modal(document.getElementById('uploadModal'));
            myModal.show();
        }
        function openClaimModal(absenceId, subjectTitle, absenceDate) {
            document.getElementById('claim_absence_id').value = absenceId;
            document.getElementById('claim_subject_title').textContent = subjectTitle;
            document.getElementById('claim_absence_date').textContent = new Date(absenceDate).toLocaleString('fr-FR');
            const myModal = new bootstrap.Modal(document.getElementById('claimModal'));
            myModal.show();
        }
    </script>
</body>
</html>