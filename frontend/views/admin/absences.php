<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/AbsenceManager.php';

requireRole('Administrateur');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';
$success = '';

$absenceManager = new AbsenceManager($pdo);

$activeTab = $_GET['tab'] ?? ($_POST['tab'] ?? 'batch');
if (!in_array($activeTab, ['batch', 'fiches', 'justifs', 'reclamations'])) {
    $activeTab = 'batch';
}

$academicYears = $absenceManager->getAcademicYears();
$selectedYear = $_GET['annee'] ?? ($_POST['annee'] ?? (date('Y') . '-' . (date('Y') + 1)));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'preview_batch') {
        $activeTab = 'batch';
        $cneInput = trim($_POST['cnes'] ?? '');
        $dateSeance = $_POST['date_seance'] ?? date('Y-m-d');
        $heureSeance = $_POST['heure_seance'] ?? date('H:i');
        $typeSeance = $_POST['type_seance'] ?? 'Cours';
        $elementId = (int)($_POST['element_id'] ?? 0);
        $teacherId = (int)($_POST['enseignant_id'] ?? 0);
        $remarque = trim($_POST['remarque'] ?? '');

        if (empty($cneInput) || empty($elementId)) {
            $error = "Veuillez insérer des CNE/Massar et sélectionner une matière.";
        } else {

            $cnes = array_filter(array_map('trim', preg_split('/[\n,\r]+/', $cneInput)));
            $previewList = [];
            $unresolvedCnes = [];
            
            foreach ($cnes as $cne) {
                $stmt = $pdo->prepare('SELECT id, nom_fr, prenom_fr, massar_id, classe FROM etudiants WHERE massar_id = ? AND deleted_at IS NULL');
                $stmt->execute([$cne]);
                $student = $stmt->fetch();
                
                if ($student) {
                    $previewList[] = $student;
                } else {
                    $unresolvedCnes[] = $cne;
                }
            }
            
            $previewMode = true; 
        }
    }

    elseif ($action === 'confirm_batch') {
        $activeTab = 'batch';
        $studentIds = $_POST['student_ids'] ?? [];
        $dateSeance = $_POST['date_seance'] ?? '';
        $heureSeance = $_POST['heure_seance'] ?? '';
        $typeSeance = $_POST['type_seance'] ?? 'Cours';
        $elementId = (int)($_POST['element_id'] ?? 0);
        $teacherId = (int)($_POST['enseignant_id'] ?? 0);
        $remarque = trim($_POST['remarque'] ?? '');
        $dateHeure = $dateSeance . ' ' . $heureSeance . ':00';

        if (empty($studentIds) || empty($elementId) || empty($dateSeance) || empty($heureSeance)) {
            $error = "Champs obligatoires manquants.";
        } else {
            $pdo->beginTransaction();
            try {
                $count = 0;
                $seuil = (int)$absenceManager->getConfig('seuil_avertissement_absences', '3');

                $stmtEl = $pdo->prepare('SELECT titre FROM elements WHERE id = ?');
                $stmtEl->execute([$elementId]);
                $elementTitre = $stmtEl->fetchColumn();

                foreach ($studentIds as $sId) {
                    $stmt = $pdo->prepare('
                        INSERT INTO absences (etudiant_id, enseignant_id, element_id, date_heure, type_seance, etat, annee_academique, remarque)
                        VALUES (?, ?, ?, ?, ?, "non_justifiee", ?, ?)
                    ');
                    $stmt->execute([
                        (int)$sId,
                        $teacherId ?: null,
                        $elementId,
                        $dateHeure,
                        $typeSeance,
                        $selectedYear,
                        $remarque ?: null
                    ]);
                    $count++;

                    $stmtCount = $pdo->prepare('
                        SELECT COUNT(*) FROM absences 
                        WHERE etudiant_id = ? AND element_id = ? AND annee_academique = ? AND etat != "annulee"
                    ');
                    $stmtCount->execute([$sId, $elementId, $selectedYear]);
                    $currentAbsCount = (int)$stmtCount->fetchColumn();

                    if ($currentAbsCount >= $seuil) {

                        $stmtStud = $pdo->prepare('SELECT utilisateur_id FROM etudiants WHERE id = ?');
                        $stmtStud->execute([$sId]);
                        $sUserId = $stmtStud->fetchColumn();
                        
                        if ($sUserId) {
                            $absenceManager->sendNotification(
                                $sUserId,
                                'avertissement',
                                'Seuil d\'absences dépassé !',
                                "Attention, vous avez atteint {$currentAbsCount} absences non annulées dans la matière '{$elementTitre}'.",
                                'absences.php'
                            );
                        }
                    }
                }
                $pdo->commit();
                $success = "Succès ! $count absence(s) créée(s) pour l'année académique $selectedYear.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Erreur lors de la création en lot : " . $e->getMessage();
            }
        }
    }

    elseif ($action === 'update_absence') {
        $activeTab = 'fiches';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        $dateSeance = $_POST['date_seance'] ?? '';
        $heureSeance = $_POST['heure_seance'] ?? '';
        $typeSeance = $_POST['type_seance'] ?? 'Cours';
        $etat = $_POST['etat'] ?? 'non_justifiee';
        $remarque = trim($_POST['remarque'] ?? '');

        if ($absenceId > 0 && !empty($dateSeance) && !empty($heureSeance)) {
            try {
                $dateHeure = $dateSeance . ' ' . $heureSeance . ':00';
                $stmt = $pdo->prepare('
                    UPDATE absences 
                    SET date_heure = ?, type_seance = ?, etat = ?, remarque = ?
                    WHERE id = ?
                ');
                $stmt->execute([$dateHeure, $typeSeance, $etat, $remarque ?: null, $absenceId]);
                $success = "L'absence a été mise à jour avec succès.";
            } catch (Exception $e) {
                $error = "Erreur de mise à jour : " . $e->getMessage();
            }
        } else {
            $error = "Paramètres requis manquants.";
        }
    }

    elseif ($action === 'cancel_absence') {
        $activeTab = 'fiches';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        if ($absenceId > 0) {
            if ($absenceManager->cancelAbsence($absenceId, $currentUser['id'], 'Administrateur')) {
                $success = "L'absence a été annulée.";
            } else {
                $error = "Erreur d'annulation.";
            }
        }
    }

    elseif ($action === 'justify_absence') {
        $activeTab = 'fiches';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        if ($absenceId > 0) {
            try {
                $stmt = $pdo->prepare('UPDATE absences SET etat = "justifiee" WHERE id = ?');
                $stmt->execute([$absenceId]);
                $success = "L'absence a été marquée comme justifiée.";
            } catch (Exception $e) {
                $error = "Erreur SQL.";
            }
        }
    }

    elseif ($action === 'upload_justificatif_admin') {
        $activeTab = 'fiches';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        if ($absenceId > 0 && isset($_FILES['justificatif'])) {
            $file = $_FILES['justificatif'];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $newFilename = 'justif_adm_' . $absenceId . '_' . uniqid() . '.' . $fileExtension;
                $targetDir = __DIR__ . '/../uploads/justificatifs/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                if (move_uploaded_file($file['tmp_name'], $targetDir . $newFilename)) {
                    try {
                        $stmt = $pdo->prepare('
                            UPDATE absences 
                            SET justificatif_path = ?, etat = "justifiee", remarque = CONCAT(IFNULL(remarque, ""), " [Justificatif ajouté par l\'admin]")
                            WHERE id = ?
                        ');
                        $stmt->execute(['uploads/justificatifs/' . $newFilename, $absenceId]);
                        $success = "Justificatif téléversé et absence marquée comme justifiée.";
                    } catch (Exception $e) {
                        $error = "Erreur de base de données : " . $e->getMessage();
                    }
                } else {
                    $error = "Échec du transfert.";
                }
            } else {
                $error = "Erreur transfert fichier.";
            }
        }
    }

    elseif ($action === 'validate_justificatif') {
        $activeTab = 'justifs';
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';

        if ($absenceId > 0) {
            try {
                if ($decision === 'approuver') {
                    $stmt = $pdo->prepare('
                        UPDATE absences 
                        SET etat = "justifiee", remarque = CONCAT(IFNULL(remarque, ""), " [Justificatif validé par l\'admin]")
                        WHERE id = ?
                    ');
                    $stmt->execute([$absenceId]);

                    $stmtS = $pdo->prepare('SELECT et.utilisateur_id FROM absences a JOIN etudiants et ON a.etudiant_id = et.id WHERE a.id = ?');
                    $stmtS->execute([$absenceId]);
                    $sUserId = $stmtS->fetchColumn();
                    if ($sUserId) {
                        $absenceManager->sendNotification($sUserId, 'info', 'Justificatif validé', 'Votre justificatif a été validé par l\'administration.', 'absences.php');
                    }
                    $success = "Le justificatif a été validé.";
                } else {

                    $stmt = $pdo->prepare('
                        UPDATE absences 
                        SET remarque = CONCAT(IFNULL(remarque, ""), " [Justificatif REJETÉ par l\'admin]")
                        WHERE id = ?
                    ');
                    $stmt->execute([$absenceId]);

                    $stmtS = $pdo->prepare('SELECT et.utilisateur_id FROM absences a JOIN etudiants et ON a.etudiant_id = et.id WHERE a.id = ?');
                    $stmtS->execute([$absenceId]);
                    $sUserId = $stmtS->fetchColumn();
                    if ($sUserId) {
                        $absenceManager->sendNotification($sUserId, 'info', 'Justificatif rejeté', 'Votre justificatif a été rejeté par l\'administration.', 'absences.php');
                    }
                    $success = "Le justificatif a été rejeté.";
                }
            } catch (Exception $e) {
                $error = "Erreur de validation : " . $e->getMessage();
            }
        }
    }

    elseif ($action === 'respond_reclamation') {
        $activeTab = 'reclamations';
        $reclamationId = (int)($_POST['reclamation_id'] ?? 0);
        $status = $_POST['statut'] ?? '';
        $reply = trim($_POST['reponse'] ?? '');
        $justifyAbsence = isset($_POST['justify_absence']) ? true : false;

        if ($reclamationId > 0 && in_array($status, ['traitee', 'refusee'])) {
            $pdo->beginTransaction();
            try {
                if ($absenceManager->respondToReclamation($reclamationId, $status, $reply, $currentUser['id'])) {

                    if ($status === 'traitee' && $justifyAbsence) {
                        $stmtGetAbs = $pdo->prepare('SELECT absence_id FROM reclamations WHERE id = ?');
                        $stmtGetAbs->execute([$reclamationId]);
                        $absId = $stmtGetAbs->fetchColumn();
                        if ($absId) {
                            $stmtUpd = $pdo->prepare('UPDATE absences SET etat = "justifiee", remarque = CONCAT(IFNULL(remarque, ""), " [Absence justifiée suite à réclamation]") WHERE id = ?');
                            $stmtUpd->execute([$absId]);
                        }
                    }
                    $pdo->commit();
                    $success = "Réponse à la réclamation enregistrée.";
                } else {
                    $pdo->rollBack();
                    $error = "Échec lors de l'enregistrement de la réponse.";
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Erreur SQL : " . $e->getMessage();
            }
        }
    }
}

$allElements = [];
try {
    $allElements = $pdo->query('SELECT id, code_element, titre FROM elements WHERE deleted_at IS NULL ORDER BY code_element')->fetchAll();
} catch (Exception $e) {}

$allTeachers = [];
try {
    $allTeachers = $pdo->query('SELECT id, nom, prenom FROM enseignants WHERE deleted_at IS NULL ORDER BY nom')->fetchAll();
} catch (Exception $e) {}

$searchQuery = trim($_GET['search'] ?? '');
$ficheStudent = null;
$ficheAbsences = [];
if (!empty($searchQuery)) {
    $activeTab = 'fiches';
    try {
        $stmt = $pdo->prepare('
            SELECT id, nom_fr, prenom_fr, massar_id, cin, email, telephone, classe, filiere 
            FROM etudiants 
            WHERE deleted_at IS NULL AND (massar_id = ? OR cin = ? OR CONCAT(prenom_fr, " ", nom_fr) LIKE ? OR CONCAT(nom_fr, " ", prenom_fr) LIKE ?)
            LIMIT 1
        ');
        $likeQuery = '%' . $searchQuery . '%';
        $stmt->execute([$searchQuery, $searchQuery, $likeQuery, $likeQuery]);
        $ficheStudent = $stmt->fetch();
        
        if ($ficheStudent) {
            $ficheAbsences = $absenceManager->getAbsencesByStudent($ficheStudent['id'], $selectedYear);
        }
    } catch (Exception $e) {
        $error = 'Erreur recherche : ' . $e->getMessage();
    }
}

$justificatifsQueue = [];
try {
    $stmt = $pdo->query('
        SELECT a.id, a.date_heure, a.type_seance, a.justificatif_path, a.remarque,
               el.titre as element_titre, el.code_element,
               et.nom_fr as etudiant_nom, et.prenom_fr as etudiant_prenom, et.massar_id, et.classe
        FROM absences a
        JOIN etudiants et ON a.etudiant_id = et.id
        LEFT JOIN elements el ON a.element_id = el.id
        WHERE a.justificatif_path IS NOT NULL AND a.etat = "non_justifiee"
        ORDER BY a.updated_at DESC
    ');
    $justificatifsQueue = $stmt->fetchAll();
} catch (Exception $e) {}

$reclamationsList = $absenceManager->getAllReclamations();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Absences - Admin</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .nav-pills .nav-link.active {
            background: var(--admin-gradient) !important;
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.2);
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
    </style>
</head>
<body class="role-admin">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-admin sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2 align-items-center">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="absences.php"><i class="fas fa-calendar-times"></i> Absences</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                    <li class="nav-item"><a class="nav-link" href="etudiants.php"><i class="fas fa-user-graduate"></i> Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="structure/index.php"><i class="fas fa-book"></i> Structure Pédag.</a></li>
                    <li class="nav-item"><a class="nav-link" href="logs.php"><i class="fas fa-history"></i> Logs</a></li>
                    
                    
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
                <h1 class="fw-800 text-primary mb-1">Module Absences</h1>
                <p class="text-muted mb-0">Saisie en lot par CNE, consultation des dossiers individuels et gestion des justificatifs et des réclamations.</p>
            </div>
            
            
            <div>
                <ul class="nav nav-pills gap-2 bg-light p-1 rounded-3 border">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'batch' ? 'active' : ''; ?>" href="?tab=batch">
                            <i class="fas fa-cubes me-1"></i> Saisie en Lot
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'fiches' ? 'active' : ''; ?>" href="?tab=fiches">
                            <i class="fas fa-id-card me-1"></i> Consulter Fiches
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'justifs' ? 'active' : ''; ?>" href="?tab=justifs">
                            <i class="fas fa-file-invoice me-1"></i> Justificatifs
                            <?php if (count($justificatifsQueue) > 0): ?>
                                <span class="badge bg-danger rounded-pill ms-1" style="font-size:0.7rem;"><?php echo count($justificatifsQueue); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'reclamations' ? 'active' : ''; ?>" href="?tab=reclamations">
                            <i class="fas fa-exclamation-circle me-1"></i> Réclamations
                            <?php 
                            $pendingClaims = count(array_filter($reclamationsList, function($r) { return $r['statut'] === 'en_attente'; }));
                            if ($pendingClaims > 0): 
                            ?>
                                <span class="badge bg-warning text-dark rounded-pill ms-1" style="font-size:0.7rem;"><?php echo $pendingClaims; ?></span>
                            <?php endif; ?>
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

        
        <?php if ($activeTab === 'batch'): ?>
            <div class="tab-pane fade show active">
                
                
                <?php if (isset($previewMode) && $previewMode): ?>
                    <div class="card-glass p-4 animate-fade-in-up">
                        <h5 class="fw-700 text-dark mb-4">Aperçu de la Saisie en Lot</h5>
                        
                        <?php if (!empty($unresolvedCnes)): ?>
                            <div class="alert alert-danger border-0 rounded-4 p-3 mb-4">
                                <h6 class="fw-700"><i class="fas fa-exclamation-triangle"></i> CNE / Massar introuvables (<?php echo count($unresolvedCnes); ?>)</h6>
                                <p class="small mb-0">Les identifiants suivants n'existent pas et seront ignorés :</p>
                                <div class="font-monospace small mt-2 bg-white bg-opacity-50 p-2 rounded">
                                    <?php echo implode(', ', array_map('htmlspecialchars', $unresolvedCnes)); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="absences.php">
                            <input type="hidden" name="action" value="confirm_batch">
                            <input type="hidden" name="tab" value="batch">
                            <input type="hidden" name="date_seance" value="<?php echo htmlspecialchars($dateSeance); ?>">
                            <input type="hidden" name="heure_seance" value="<?php echo htmlspecialchars($heureSeance); ?>">
                            <input type="hidden" name="type_seance" value="<?php echo htmlspecialchars($typeSeance); ?>">
                            <input type="hidden" name="element_id" value="<?php echo $elementId; ?>">
                            <input type="hidden" name="enseignant_id" value="<?php echo $teacherId; ?>">
                            <input type="hidden" name="remarque" value="<?php echo htmlspecialchars($remarque); ?>">

                            <div class="table-responsive mb-4">
                                <table class="table table-custom align-middle">
                                    <thead>
                                        <tr>
                                            <th>Étudiant à marquer absent</th>
                                            <th>CNE / Massar</th>
                                            <th>Classe</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($previewList)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-danger py-4">Aucun étudiant valide n'a été résolu.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($previewList as $student): ?>
                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="student_ids[]" value="<?php echo $student['id']; ?>">
                                                        <strong><?php echo htmlspecialchars($student['prenom_fr'] . ' ' . $student['nom_fr']); ?></strong>
                                                    </td>
                                                    <td class="font-monospace"><?php echo htmlspecialchars($student['massar_id']); ?></td>
                                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($student['classe']); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="absences.php?tab=batch" class="btn btn-light rounded-3 px-4">Annuler / Retour</a>
                                <?php if (!empty($previewList)): ?>
                                    <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">
                                        <i class="fas fa-check-circle me-1"></i> Confirmer la Saisie
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                
                <?php else: ?>
                    <div class="card-glass p-4 animate-fade-in-up">
                        <h5 class="fw-700 text-dark mb-4">Saisie rapide d'absence en lot</h5>
                        <form method="POST" action="absences.php">
                            <input type="hidden" name="action" value="preview_batch">
                            <input type="hidden" name="tab" value="batch">

                            <div class="row g-4">
                                
                                <div class="col-lg-6">
                                    <label class="form-label fw-600 text-dark">Liste des CNE / Massar <span class="text-danger">*</span></label>
                                    <textarea name="cnes" class="form-control font-monospace" rows="10" placeholder="Entrez un identifiant CNE par ligne, ou séparés par des virgules (ex: MASSAR0001, MASSAR0002...)" required></textarea>
                                    <span class="small text-muted mt-1 d-block"><i class="fas fa-info-circle me-1"></i> Vous pouvez copier-coller une liste depuis Excel ou un fichier texte.</span>
                                </div>

                                
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label fw-600 text-dark">Matière / Élément <span class="text-danger">*</span></label>
                                        <select name="element_id" class="form-select" required>
                                            <option value="">-- Choisir la matière --</option>
                                            <?php foreach ($allElements as $el): ?>
                                                <option value="<?php echo $el['id']; ?>"><?php echo htmlspecialchars($el['code_element'] . ' - ' . $el['titre']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <label class="form-label fw-600 text-dark">Date séance <span class="text-danger">*</span></label>
                                            <input type="date" name="date_seance" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-600 text-dark">Heure séance <span class="text-danger">*</span></label>
                                            <input type="time" name="heure_seance" class="form-control" required value="<?php echo date('H:i'); ?>">
                                        </div>
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <label class="form-label fw-600 text-dark">Type de séance <span class="text-danger">*</span></label>
                                            <select name="type_seance" class="form-select" required>
                                                <option value="Cours">Cours</option>
                                                <option value="TD">TD</option>
                                                <option value="TP">TP</option>
                                                <option value="Visite">Visite</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-600 text-dark">Enseignant responsable <span class="text-muted">(optionnel)</span></label>
                                            <select name="enseignant_id" class="form-select">
                                                <option value="">-- Non spécifié --</option>
                                                <?php foreach ($allTeachers as $t): ?>
                                                    <option value="<?php echo $t['id']; ?>">M. <?php echo htmlspecialchars($t['nom'] . ' ' . $t['prenom']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-600 text-dark">Remarques / Notes</label>
                                        <textarea name="remarque" class="form-control" rows="2" placeholder="Ex: Saisie admin batch..."></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-premium w-100 py-3 mt-4" style="background: var(--admin-gradient);">
                                        <i class="fas fa-eye me-1"></i> Prévisualiser la Saisie
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        
        <?php if ($activeTab === 'fiches'): ?>
            <div class="tab-pane fade show active">
                
                <div class="card-glass p-4 mb-4 animate-fade-in-up">
                    <form method="GET" action="absences.php" class="row g-3 align-items-end">
                        <input type="hidden" name="tab" value="fiches">
                        <div class="col-md-5">
                            <label class="form-label text-muted small fw-600">Rechercher Étudiant (CNE, CIN, Nom Complet)</label>
                            <input type="text" name="search" class="form-control" placeholder="Ex: MASSAR0001, CIN0001, Sara..." value="<?php echo htmlspecialchars($searchQuery); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-600">Année Académique</label>
                            <select name="annee" class="form-select">
                                <?php foreach ($academicYears as $y): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $selectedYear === $y ? 'selected' : ''; ?>><?php echo htmlspecialchars($y); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-premium w-100 py-2.5" style="background: var(--admin-gradient);">
                                Rechercher Fiche
                            </button>
                        </div>
                    </form>
                </div>

                
                <?php if (!empty($searchQuery)): ?>
                    <div class="animate-fade-in-up">
                        <?php if (!$ficheStudent): ?>
                            <div class="card-glass p-5 text-center text-muted">
                                <i class="fas fa-user-slash fs-2 mb-3 text-secondary"></i>
                                Aucun étudiant trouvé pour "<?php echo htmlspecialchars($searchQuery); ?>".
                            </div>
                        <?php else: ?>
                            
                            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4 bg-white">
                                <div class="row g-4 align-items-center">
                                    <div class="col-md-2 text-center border-end border-light">
                                        <div class="avatar-circle bg-light border text-muted d-flex align-items-center justify-content-center fw-bold mx-auto mb-2" style="width: 75px; height: 75px; border-radius: 50%; font-size: 1.8rem;">
                                            <?php echo strtoupper(substr($ficheStudent['prenom_fr'], 0, 1) . substr($ficheStudent['nom_fr'], 0, 1)); ?>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary"><?php echo htmlspecialchars($ficheStudent['classe']); ?></span>
                                    </div>
                                    <div class="col-md-5 border-end border-light">
                                        <h4 class="fw-800 text-dark mb-2"><?php echo htmlspecialchars($ficheStudent['prenom_fr'] . ' ' . $ficheStudent['nom_fr']); ?></h4>
                                        <div class="small text-muted space-y-1">
                                            <div><strong>CNE / Massar:</strong> <?php echo htmlspecialchars($ficheStudent['massar_id']); ?></div>
                                            <div><strong>CIN:</strong> <?php echo htmlspecialchars($ficheStudent['cin']); ?></div>
                                            <div><strong>Filière:</strong> <?php echo htmlspecialchars($ficheStudent['filiere']); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="small text-muted space-y-1">
                                            <div><strong>Email:</strong> <?php echo htmlspecialchars($ficheStudent['email']); ?></div>
                                            <div><strong>Téléphone:</strong> <?php echo htmlspecialchars($ficheStudent['telephone']); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-glass p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h5 class="fw-700 text-dark mb-0">Fiche d'Absences — Année <?php echo htmlspecialchars($selectedYear); ?></h5>
                                    <span class="badge bg-dark rounded-pill px-3 py-1.5"><?php echo count($ficheAbsences); ?> Absence(s)</span>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-custom table-striped align-middle">
                                        <thead>
                                            <tr>
                                                <th>Date & Heure</th>
                                                <th>Matière</th>
                                                <th>Type</th>
                                                <th>Signalé par</th>
                                                <th>État</th>
                                                <th>Justificatif</th>
                                                <th>Remarque</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($ficheAbsences)): ?>
                                                <tr>
                                                    <td colspan="8" class="text-center py-5 text-muted">Aucune absence enregistrée pour cet étudiant cette année.</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($ficheAbsences as $fa): ?>
                                                    <tr>
                                                        <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($fa['date_heure'])); ?></td>
                                                        <td>
                                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($fa['element_titre']); ?></div>
                                                            <div class="text-muted small"><?php echo htmlspecialchars($fa['code_element']); ?></div>
                                                        </td>
                                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($fa['type_seance']); ?></span></td>
                                                        <td>M. <?php echo htmlspecialchars($fa['enseignant_prenom'] . ' ' . $fa['enseignant_nom']); ?></td>
                                                        <td>
                                                            <?php if ($fa['etat'] === 'justifiee'): ?>
                                                                <span class="badge-custom badge-custom-success"><i class="fas fa-check-circle"></i> Justifiée</span>
                                                            <?php elseif ($fa['etat'] === 'annulee'): ?>
                                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2.5 py-1 rounded-pill" style="font-size:0.75rem;"><i class="fas fa-ban"></i> Annulée</span>
                                                            <?php else: ?>
                                                                <span class="badge-custom badge-custom-danger"><i class="fas fa-times-circle"></i> Non justifiée</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($fa['justificatif_path']): ?>
                                                                <a href="../<?php echo htmlspecialchars($fa['justificatif_path']); ?>" target="_blank" class="btn btn-sm btn-light border text-success">
                                                                    <i class="fas fa-file-pdf me-1"></i> Voir Fichier
                                                                </a>
                                                            <?php else: ?>
                                                                <span class="text-muted small">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="small text-muted" style="max-width: 150px;"><?php echo htmlspecialchars($fa['remarque'] ?: '-'); ?></td>
                                                        <td class="text-end">
                                                            <div class="dropdown d-inline-block">
                                                                <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                                    Actions
                                                                </button>
                                                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                                                                    <li><button class="dropdown-item" onclick="openEditModal(<?php echo $fa['id']; ?>, '<?php echo date('Y-m-d', strtotime($fa['date_heure'])); ?>', '<?php echo date('H:i', strtotime($fa['date_heure'])); ?>', '<?php echo $fa['type_seance']; ?>', '<?php echo $fa['etat']; ?>', '<?php echo htmlspecialchars($fa['remarque'] ?? '', ENT_QUOTES); ?>')"><i class="fas fa-edit me-2"></i> Modifier</button></li>
                                                                    
                                                                    <?php if ($fa['etat'] !== 'justifiee'): ?>
                                                                        <li>
                                                                            <form method="POST" action="absences.php">
                                                                                <input type="hidden" name="action" value="justify_absence">
                                                                                <input type="hidden" name="absence_id" value="<?php echo $fa['id']; ?>">
                                                                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
                                                                                <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                                                                                <button type="submit" class="dropdown-item text-success"><i class="fas fa-check me-2"></i> Justifier</button>
                                                                            </form>
                                                                        </li>
                                                                    <?php endif; ?>

                                                                    <?php if ($fa['etat'] !== 'annulee'): ?>
                                                                        <li>
                                                                            <form method="POST" action="absences.php" onsubmit="return confirm('Annuler cette absence ?');">
                                                                                <input type="hidden" name="action" value="cancel_absence">
                                                                                <input type="hidden" name="absence_id" value="<?php echo $fa['id']; ?>">
                                                                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
                                                                                <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                                                                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-ban me-2"></i> Annuler</button>
                                                                            </form>
                                                                        </li>
                                                                    <?php endif; ?>
                                                                    
                                                                    <li><button class="dropdown-item" onclick="openAttachModal(<?php echo $fa['id']; ?>)"><i class="fas fa-upload me-2"></i> Joindre justificatif</button></li>
                                                                </ul>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        
        <?php if ($activeTab === 'justifs'): ?>
            <div class="card-glass p-4 animate-fade-in-up">
                <h5 class="fw-700 text-dark mb-4">Justificatifs en attente de vérification</h5>
                <div class="table-responsive">
                    <table class="table table-custom table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Étudiant</th>
                                <th>Classe</th>
                                <th>Matière</th>
                                <th>Date & Heure Absence</th>
                                <th>Fichier justificatif</th>
                                <th>Note existante</th>
                                <th class="text-end">Validation</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($justificatifsQueue)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fas fa-clipboard-check fs-2 mb-3 text-success d-block"></i>
                                        Aucun justificatif en attente de validation.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($justificatifsQueue as $jq): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($jq['etudiant_prenom'] . ' ' . $jq['etudiant_nom']); ?></div>
                                            <div class="text-muted small">CNE: <?php echo htmlspecialchars($jq['massar_id']); ?></div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($jq['classe']); ?></span></td>
                                        <td>
                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($jq['element_titre']); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($jq['code_element']); ?></div>
                                        </td>
                                        <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($jq['date_heure'])); ?></td>
                                        <td>
                                            <a href="../<?php echo htmlspecialchars($jq['justificatif_path']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-file-pdf me-1"></i> Ouvrir Justif
                                            </a>
                                        </td>
                                        <td class="small text-muted" style="max-width: 150px;"><?php echo htmlspecialchars($jq['remarque'] ?: '-'); ?></td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-2">
                                                <form method="POST" action="absences.php">
                                                    <input type="hidden" name="action" value="validate_justificatif">
                                                    <input type="hidden" name="absence_id" value="<?php echo $jq['id']; ?>">
                                                    <input type="hidden" name="decision" value="approuver">
                                                    <button type="submit" class="btn btn-sm btn-success px-3 rounded-3"><i class="fas fa-check me-1"></i> Accepter</button>
                                                </form>
                                                <form method="POST" action="absences.php">
                                                    <input type="hidden" name="action" value="validate_justificatif">
                                                    <input type="hidden" name="absence_id" value="<?php echo $jq['id']; ?>">
                                                    <input type="hidden" name="decision" value="rejeter">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger px-3 rounded-3"><i class="fas fa-times me-1"></i> Rejeter</button>
                                                </form>
                                            </div>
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
                <h5 class="fw-700 text-dark mb-4">Réclamations d'absences des étudiants</h5>
                <div class="table-responsive">
                    <table class="table table-custom table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Date Récl.</th>
                                <th>Étudiant</th>
                                <th>Absence concernée</th>
                                <th>État Actuel</th>
                                <th>Message Étudiant</th>
                                <th>Statut Récl.</th>
                                <th>Réponse Admin / Note</th>
                                <th class="text-end">Traitement</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reclamationsList)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">Aucune réclamation enregistrée.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reclamationsList as $rec): ?>
                                    <tr>
                                        <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($rec['created_at'])); ?></td>
                                        <td>
                                            <div class="fw-600 text-dark"><?php echo htmlspecialchars($rec['etudiant_prenom'] . ' ' . $rec['etudiant_nom']); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($rec['classe']) . ' — CNE: ' . htmlspecialchars($rec['massar_id']); ?></div>
                                        </td>
                                        <td>
                                            <div class="small"><strong>Matière:</strong> <?php echo htmlspecialchars($rec['element_titre']); ?></div>
                                            <div class="small text-muted">Le: <?php echo date('d/m/Y H:i', strtotime($rec['date_heure'])); ?></div>
                                        </td>
                                        <td>
                                            <?php if ($rec['absence_etat'] === 'justifiee'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success px-2 py-0.5 rounded" style="font-size:0.75rem;">Justifiée</span>
                                            <?php elseif ($rec['absence_etat'] === 'annulee'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2 py-0.5 rounded" style="font-size:0.75rem;">Annulée</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-0.5 rounded" style="font-size:0.75rem;">Non justifiée</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted" style="max-width: 200px;"><?php echo htmlspecialchars($rec['message']); ?></td>
                                        <td>
                                            <?php if ($rec['statut'] === 'traitee'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success px-2.5 py-1 rounded-pill" style="font-size:0.75rem;"><i class="fas fa-check me-1"></i> Acceptée</span>
                                            <?php elseif ($rec['statut'] === 'refusee'): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger px-2.5 py-1 rounded-pill" style="font-size:0.75rem;"><i class="fas fa-times me-1"></i> Refusée</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning px-2.5 py-1 rounded-pill" style="font-size:0.75rem;"><i class="fas fa-clock me-1"></i> En attente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?php echo htmlspecialchars($rec['reponse_admin'] ?: '-'); ?></td>
                                        <td class="text-end">
                                            <?php if ($rec['statut'] === 'en_attente'): ?>
                                                <button class="btn btn-sm btn-premium px-3 py-1.5 rounded-3" 
                                                        style="background: var(--admin-gradient);" 
                                                        onclick="openReclamationModal(<?php echo $rec['id']; ?>, '<?php echo htmlspecialchars($rec['etudiant_prenom'] . ' ' . $rec['etudiant_nom'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($rec['element_titre'], ENT_QUOTES); ?>', '<?php echo $rec['date_heure']; ?>', '<?php echo htmlspecialchars($rec['message'], ENT_QUOTES); ?>')">
                                                    <i class="fas fa-reply me-1"></i> Traiter
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small">Traitée</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark"><i class="fas fa-edit text-primary me-2"></i> Modifier Absence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="absences.php">
                    <input type="hidden" name="action" value="update_absence">
                    <input type="hidden" name="absence_id" id="edit_absence_id">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                    
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-600 text-dark">Date <span class="text-danger">*</span></label>
                                <input type="date" name="date_seance" id="edit_date" class="form-control" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-600 text-dark">Heure <span class="text-danger">*</span></label>
                                <input type="time" name="heure_seance" id="edit_heure" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Type de séance <span class="text-danger">*</span></label>
                            <select name="type_seance" id="edit_type" class="form-select" required>
                                <option value="Cours">Cours</option>
                                <option value="TD">TD</option>
                                <option value="TP">TP</option>
                                <option value="Visite">Visite</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">État <span class="text-danger">*</span></label>
                            <select name="etat" id="edit_etat" class="form-select" required>
                                <option value="non_justifiee">Non justifiée</option>
                                <option value="justifiee">Justifiée</option>
                                <option value="annulee">Annulée</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Remarque</label>
                            <textarea name="remarque" id="edit_remarque" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="attachModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark"><i class="fas fa-file-upload text-primary me-2"></i> Joindre un Justificatif</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="absences.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_justificatif_admin">
                    <input type="hidden" name="absence_id" id="attach_absence_id">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <input type="hidden" name="annee" value="<?php echo htmlspecialchars($selectedYear); ?>">
                    
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Sélectionner le fichier justificatif (PDF/Image) <span class="text-danger">*</span></label>
                            <input type="file" name="justificatif" class="form-control" required accept=".pdf,.png,.jpg,.jpeg">
                        </div>
                        <span class="small text-muted"><i class="fas fa-info-circle me-1"></i> Cette action va automatiquement changer l'état de l'absence à <strong>Justifiée</strong>.</span>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Téléverser</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="reclamationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark"><i class="fas fa-reply text-primary me-2"></i> Traiter la Réclamation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="absences.php">
                    <input type="hidden" name="action" value="respond_reclamation">
                    <input type="hidden" name="reclamation_id" id="rec_id">
                    
                    <div class="modal-body p-4">
                        <div class="mb-3 p-3 bg-light rounded-3 small">
                            <div><strong>Étudiant:</strong> <span id="rec_student"></span></div>
                            <div><strong>Matière:</strong> <span id="rec_subject"></span></div>
                            <div><strong>Séance du:</strong> <span id="rec_date"></span></div>
                            <div class="mt-2 border-top pt-2"><strong>Message:</strong> <p class="mb-0 text-muted" id="rec_msg"></p></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Décision <span class="text-danger">*</span></label>
                            <select name="statut" class="form-select" id="rec_status_select" required onchange="toggleReclamationJustify()">
                                <option value="traitee">Accepter la réclamation (Traitée)</option>
                                <option value="refusee">Refuser la réclamation (Refusée)</option>
                            </select>
                        </div>

                        <div class="mb-3 form-check form-switch" id="justify_switch_wrapper">
                            <input class="form-check-input" type="checkbox" name="justify_absence" id="rec_justify_absence" checked>
                            <label class="form-check-label fw-600 text-dark" for="rec_justify_absence">Marquer aussi l'absence comme <strong>Justifiée</strong></label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Réponse de l'administration</label>
                            <textarea name="reponse" class="form-control" rows="3" placeholder="Message à destination de l'étudiant..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>
        function openEditModal(id, date, heure, type, etat, remarque) {
            document.getElementById('edit_absence_id').value = id;
            document.getElementById('edit_date').value = date;
            document.getElementById('edit_heure').value = heure;
            document.getElementById('edit_type').value = type;
            document.getElementById('edit_etat').value = etat;
            document.getElementById('edit_remarque').value = remarque;
            
            const myModal = new bootstrap.Modal(document.getElementById('editModal'));
            myModal.show();
        }

        function openAttachModal(id) {
            document.getElementById('attach_absence_id').value = id;
            const myModal = new bootstrap.Modal(document.getElementById('attachModal'));
            myModal.show();
        }

        function openReclamationModal(id, student, subject, date, msg) {
            document.getElementById('rec_id').value = id;
            document.getElementById('rec_student').textContent = student;
            document.getElementById('rec_subject').textContent = subject;
            document.getElementById('rec_date').textContent = new Date(date).toLocaleString('fr-FR');
            document.getElementById('rec_msg').textContent = msg;
            
            toggleReclamationJustify();
            const myModal = new bootstrap.Modal(document.getElementById('reclamationModal'));
            myModal.show();
        }

        function toggleReclamationJustify() {
            const select = document.getElementById('rec_status_select');
            const wrapper = document.getElementById('justify_switch_wrapper');
            if (select.value === 'traitee') {
                wrapper.style.display = 'block';
            } else {
                wrapper.style.display = 'none';
            }
        }
    </script>
</body>
</html>