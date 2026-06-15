<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/EtudiantManager.php';
require_once __DIR__ . '/../includes/StructurePedagogique.php';
require_once __DIR__ . '/../includes/AbsenceManager.php';

requireRole('Enseignant');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';
$success = '';

$teacherId = null;
try {
    $stmt = $pdo->prepare('SELECT id FROM enseignants WHERE utilisateur_id = ?');
    $stmt->execute([$currentUser['id']]);
    $teacher = $stmt->fetch();
    if ($teacher) {
        $teacherId = $teacher['id'];
    }
} catch (Exception $e) {}

$structure = new StructurePedagogique($pdo);
$etudiantManager = new EtudiantManager($pdo, $currentUser['id']);
$absenceManager = new AbsenceManager($pdo);

$activeTab = $_GET['tab'] ?? ($_POST['tab'] ?? 'saisir');
if (!in_array($activeTab, ['saisir', 'historique', 'recherche'])) {
    $activeTab = 'saisir';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_absence') {
    $activeTab = 'historique';
    $absenceId = (int)($_POST['absence_id'] ?? 0);
    if ($absenceId > 0 && $teacherId) {
        if ($absenceManager->cancelAbsence($absenceId, $currentUser['id'], 'Enseignant')) {
            $success = "L'absence a été annulée avec succès.";
        } else {
            $error = "Impossible d'annuler cette absence. Le délai d'annulation est dépassé (seuil configuré: " . $absenceManager->getConfig('seuil_annulation_heures', '24') . "h), ou vous n'êtes pas l'auteur de cette absence.";
        }
    } else {
        $error = "Paramètres invalides.";
    }
}

try {
    $myElements = $structure->obtenirElementsEnseignant($teacherId);
    if (empty($myElements)) {
        $classesList = $structure->listerClasses();
        $modulesList = $structure->listerModules();
        $stmt = $pdo->query('SELECT id, code_element, titre, module_id FROM elements WHERE deleted_at IS NULL');
        $elementsList = $stmt->fetchAll();
    } else {
        $classesList = [];
        $modulesList = [];
        $elementsList = [];
        $addedClasses = [];
        $addedModules = [];
        
        foreach ($myElements as $me) {
            $moduleId = $me['module_id'] ?? null;
            $moduleKey = $moduleId ?? ($me['code_module'] ?? null);
            $elementCode = $me['element_code'] ?? $me['code_element'] ?? '';
            $elementId = $me['element_id'] ?? ($me['id'] ?? null);

            if (!empty($me['code_classe']) && !in_array($me['code_classe'], $addedClasses, true)) {
                $classesList[] = ['code_classe' => $me['code_classe'], 'libelle' => $me['code_classe']];
                $addedClasses[] = $me['code_classe'];
            }

            if ($moduleKey !== null && !in_array($moduleKey, $addedModules, true)) {
                $modulesList[] = ['id' => $moduleId, 'code_module' => $me['code_module'] ?? '', 'titre' => $me['module_titre'] ?? ''];
                $addedModules[] = $moduleKey;
            }

            $elementsList[] = [
                'id' => $elementId,
                'code_element' => $elementCode,
                'titre' => $me['element_titre'] ?? '',
                'module_id' => $moduleId,
                'classe' => $me['code_classe'] ?? ''
            ];
        }
    }
} catch (Exception $e) {
    $classesList = [];
    $modulesList = [];
    $elementsList = [];
}

$selectedClass = $_GET['classe'] ?? '';
$selectedElement = (int)($_GET['element'] ?? 0);

$students = [];
if (!empty($selectedClass)) {
    try {
        $students = $etudiantManager->lister(['classe' => $selectedClass]);
    } catch (Exception $e) {
        $error = 'Erreur lors de la récupération des étudiants : ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_absences') {
    $activeTab = 'saisir';
    $classeCode = $_POST['classe_code'] ?? '';
    $elementId = (int)($_POST['element_id'] ?? 0);
    $dateSeance = $_POST['date_seance'] ?? date('Y-m-d');
    $heureSeance = $_POST['heure_seance'] ?? date('H:i');
    $typeSeance = $_POST['type_seance'] ?? 'Cours';
    $remarque = $_POST['remarque'] ?? '';
    $absentIds = $_POST['absents'] ?? []; 

    if (empty($classeCode) || empty($elementId)) {
        $error = 'Veuillez sélectionner la classe et la matière.';
    } else {
        $dateHeure = $dateSeance . ' ' . $heureSeance . ':00';
        $anneeAcademique = date('Y') . '-' . (date('Y') + 1);

        $pdo->beginTransaction();
        try {
            $registeredCount = 0;
            foreach ($absentIds as $etudiantId) {
                
                $stmt = $pdo->prepare('
                    INSERT INTO absences (
                        etudiant_id, enseignant_id, element_id, date_heure, type_seance, etat, annee_academique, remarque
                    ) VALUES (?, ?, ?, ?, ?, "non_justifiee", ?, ?)
                ');
                $stmt->execute([
                    (int)$etudiantId,
                    $teacherId ?: null,
                    $elementId,
                    $dateHeure,
                    $typeSeance,
                    $anneeAcademique,
                    $remarque ?: null
                ]);
                $registeredCount++;

                
                $seuil = (int)$absenceManager->getConfig('seuil_avertissement_absences', '3');
                
                $stmtCount = $pdo->prepare('
                    SELECT COUNT(*) FROM absences 
                    WHERE etudiant_id = ? AND element_id = ? AND annee_academique = ? AND etat != "annulee"
                ');
                $stmtCount->execute([$etudiantId, $elementId, $anneeAcademique]);
                $currentAbsCount = (int)$stmtCount->fetchColumn();

                if ($currentAbsCount >= $seuil) {
                    
                    $stmtStud = $pdo->prepare('SELECT utilisateur_id, nom_fr, prenom_fr FROM etudiants WHERE id = ?');
                    $stmtStud->execute([$etudiantId]);
                    $studData = $stmtStud->fetch();
                    if ($studData && $studData['utilisateur_id']) {
                        
                        $stmtEl = $pdo->prepare('SELECT titre FROM elements WHERE id = ?');
                        $stmtEl->execute([$elementId]);
                        $elementTitre = $stmtEl->fetchColumn();
                        
                        $absenceManager->sendNotification(
                            $studData['utilisateur_id'],
                            'avertissement',
                            'Seuil d\'absences dépassé !',
                            "Attention, vous avez atteint {$currentAbsCount} absences non annulées dans la matière '{$elementTitre}'.",
                            'absences.php'
                        );
                    }
                }
            }
            $pdo->commit();
            $success = "Feuille d'appel enregistrée ! $registeredCount absence(s) créée(s).";
            

            $selectedClass = '';
            $selectedElement = 0;
            $students = [];
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Erreur d\'enregistrement : ' . $e->getMessage();
        }
    }
}

$myAbsences = [];
if ($teacherId) {
    try {
        $stmt = $pdo->prepare('
            SELECT a.id, a.date_heure, a.type_seance, a.etat, a.remarque,
                   el.titre as element_titre, el.code_element,
                   et.nom_fr as etudiant_nom, et.prenom_fr as etudiant_prenom, et.classe
            FROM absences a
            JOIN elements el ON a.element_id = el.id
            JOIN etudiants et ON a.etudiant_id = et.id
            WHERE a.enseignant_id = ?
            ORDER BY a.date_heure DESC
            LIMIT 150
        ');
        $stmt->execute([$teacherId]);
        $myAbsences = $stmt->fetchAll();
    } catch (Exception $e) {
        $error = 'Erreur historique : ' . $e->getMessage();
    }
}

$searchQuery = trim($_GET['search'] ?? '');
$searchResults = [];
if (!empty($searchQuery)) {
    $activeTab = 'recherche';
    try {
        $stmt = $pdo->prepare('
            SELECT et.*
            FROM etudiants et
            WHERE et.deleted_at IS NULL AND (
                et.massar_id LIKE ? 
                OR et.cin LIKE ? 
                OR CONCAT(et.prenom_fr, " ", et.nom_fr) LIKE ?
                OR CONCAT(et.nom_fr, " ", et.prenom_fr) LIKE ?
            )
            LIMIT 10
        ');
        $likeQuery = '%' . $searchQuery . '%';
        $stmt->execute([$likeQuery, $likeQuery, $likeQuery, $likeQuery]);
        $searchResults = $stmt->fetchAll();
        
        
        if ($teacherId && !empty($searchResults)) {
            foreach ($searchResults as &$studentObj) {
            
                $stmtAbsCount = $pdo->prepare('
                    SELECT COUNT(*) FROM absences a
                    JOIN elements el ON a.element_id = el.id
                    WHERE a.etudiant_id = ? AND a.enseignant_id = ? AND a.etat != "annulee"
                ');
                $stmtAbsCount->execute([$studentObj['id'], $teacherId]);
                $studentObj['total_teacher_absences'] = $stmtAbsCount->fetchColumn();

                $stmtAbs = $pdo->prepare('
                    SELECT a.date_heure, a.type_seance, a.etat, a.remarque, el.titre as element_titre, el.code_element
                    FROM absences a
                    JOIN elements el ON a.element_id = el.id
                    WHERE a.etudiant_id = ? AND a.enseignant_id = ?
                    ORDER BY a.date_heure DESC
                ');
                $stmtAbs->execute([$studentObj['id'], $teacherId]);
                $studentObj['absences'] = $stmtAbs->fetchAll();
            }
        }
    } catch (Exception $e) {
        $error = 'Erreur recherche : ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les Absences - Enseignant</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .student-row-absent {
            background-color: rgba(239, 68, 68, 0.05) !important;
        }
        .absent-toggle {
            width: 50px;
            height: 25px;
            cursor: pointer;
        }
        .nav-pills .nav-link.active {
            background: var(--prof-gradient) !important;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.2);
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
<body class="role-enseignant">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-prof sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="home.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2 align-items-center">
                    <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-chalkboard"></i> Accueil</a></li>
                    <li class="nav-item"><a class="nav-link active" href="absence.php"><i class="fas fa-calendar-times"></i> Saisir Absences</a></li>
                    <li class="nav-item"><a class="nav-link" href="demandes.php"><i class="fas fa-handshake"></i> Demandes</a></li>
                    <li class="nav-item"><a class="nav-link" href="list_students.php"><i class="fas fa-list"></i> Mes Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="statistics.php"><i class="fas fa-chart-bar"></i> Statistiques</a></li>
                    
                    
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
                <h1 class="fw-800 text-primary mb-1">Gestion des Absences</h1>
                <p class="text-muted mb-0">Faites l'appel, consultez l'historique et recherchez des étudiants.</p>
            </div>
            
            
            <div>
                <ul class="nav nav-pills gap-2 bg-light p-1 rounded-3 border">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'saisir' ? 'active' : ''; ?>" href="?tab=saisir">
                            <i class="fas fa-edit me-1"></i> Faire l'appel
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'historique' ? 'active' : ''; ?>" href="?tab=historique">
                            <i class="fas fa-history me-1"></i> Historique & Annulations
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $activeTab === 'recherche' ? 'active' : ''; ?>" href="?tab=recherche">
                            <i class="fas fa-search me-1"></i> Rechercher Étudiant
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

        
        <?php if ($activeTab === 'saisir'): ?>
            <div class="tab-pane fade show active">
                
                <div class="card-glass p-4 mb-4 animate-fade-in-up">
                    <form method="GET" action="absence.php" id="loadClassForm" class="row g-3 align-items-end">
                        <input type="hidden" name="tab" value="saisir">
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label text-muted small fw-600">Sélectionner la Classe</label>
                            <select name="classe" id="select_classe" class="form-select" required onchange="filterElementsOptions()">
                                <option value="">-- Choisir la classe --</option>
                                <?php foreach ($classesList as $c): ?>
                                    <option value="<?php echo $c['code_classe']; ?>" <?php echo $selectedClass === $c['code_classe'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['libelle'] ?? $c['code_classe']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5 col-sm-6">
                            <label class="form-label text-muted small fw-600">Sélectionner l'Élément (Matière)</label>
                            <select name="element" id="select_element" class="form-select" required>
                                <option value="">-- Choisir la matière --</option>
                                <?php foreach ($elementsList as $e): ?>
                                    <option value="<?php echo $e['id']; ?>" 
                                            data-module="<?php echo $e['module_id']; ?>" 
                                            data-classe="<?php echo $e['classe'] ?? ''; ?>"
                                            <?php echo $selectedElement === (int)$e['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($e['code_element'] . ' - ' . $e['titre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-12">
                            <button type="submit" class="btn btn-premium w-100 py-3" style="background: var(--prof-gradient);">
                                <i class="fas fa-users-viewfinder me-2"></i> Charger la Classe
                            </button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($selectedClass) && !empty($selectedElement)): ?>
                    <form method="POST" action="absence.php">
                        <input type="hidden" name="action" value="save_absences">
                        <input type="hidden" name="tab" value="saisir">
                        <input type="hidden" name="classe_code" value="<?php echo htmlspecialchars($selectedClass); ?>">
                        <input type="hidden" name="element_id" value="<?php echo $selectedElement; ?>">

                        <div class="row g-4 animate-fade-in-up">
                           
                            <div class="col-lg-8">
                                <div class="card-glass p-4 h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h5 class="fw-700 text-dark mb-0">
                                            Feuille d'appel : <span class="text-primary"><?php echo htmlspecialchars($selectedClass); ?></span>
                                        </h5>
                                        <div class="text-muted small fw-600">
                                            <span class="badge bg-secondary rounded-pill me-1"><?php echo count($students); ?></span> Étudiants inscrits
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-custom align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Étudiant</th>
                                                    <th>Identifiant MASSAR / CIN</th>
                                                    <th class="text-center" style="width: 100px;">Marquer Absent</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($students)): ?>
                                                    <tr>
                                                        <td colspan="3" class="text-center py-4 text-muted">Aucun étudiant trouvé dans cette classe.</td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($students as $s): ?>
                                                        <tr id="row_student_<?php echo $s['id']; ?>">
                                                            <td>
                                                                <div class="d-flex align-items-center gap-3">
                                                                    <div class="avatar-circle bg-light border text-muted d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; border-radius: 50%;">
                                                                        <?php echo strtoupper(substr($s['prenom_fr'], 0, 1) . substr($s['nom_fr'], 0, 1)); ?>
                                                                    </div>
                                                                    <div>
                                                                        <div class="fw-600 text-dark"><?php echo htmlspecialchars($s['prenom_fr'] . ' ' . $s['nom_fr']); ?></div>
                                                                        <div class="text-muted small"><?php echo htmlspecialchars($s['email']); ?></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="small"><span class="text-muted">MASSAR:</span> <strong><?php echo htmlspecialchars($s['massar_id']); ?></strong></div>
                                                                <div class="small"><span class="text-muted">CIN:</span> <strong><?php echo htmlspecialchars($s['cin']); ?></strong></div>
                                                            </td>
                                                            <td class="text-center">
                                                                <div class="form-check form-switch d-inline-block">
                                                                    <input class="form-check-input absent-toggle" type="checkbox" name="absents[]" value="<?php echo $s['id']; ?>" id="chk_<?php echo $s['id']; ?>" onchange="toggleRowHighlight(<?php echo $s['id']; ?>)">
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="col-lg-4">
                                <div class="card-glass p-4 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h5 class="fw-700 text-dark mb-4">Détails de la Séance</h5>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-600 text-dark">Date de la séance <span class="text-danger">*</span></label>
                                            <input type="date" name="date_seance" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-600 text-dark">Heure de la séance <span class="text-danger">*</span></label>
                                            <input type="time" name="heure_seance" class="form-control" required value="<?php echo date('H:i'); ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-600 text-dark">Type de Séance <span class="text-danger">*</span></label>
                                            <select name="type_seance" class="form-select" required>
                                                <option value="Cours">Cours Magistral (Amphi)</option>
                                                <option value="TD">Travaux Dirigés (TD)</option>
                                                <option value="TP">Travaux Pratiques (TP)</option>
                                                <option value="Visite">Visite de terrain / Autre</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-600 text-dark">Remarques / Notes (optionnel)</label>
                                            <textarea name="remarque" class="form-control" rows="3" placeholder="Ex: Retard, séance ratée..."></textarea>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-premium w-100 py-3 mt-4" style="background: var(--prof-gradient);">
                                        <i class="fas fa-save me-2"></i> Enregistrer l'Appel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        
        <?php if ($activeTab === 'historique'): ?>
            <div class="tab-pane fade show active">
                <div class="card-glass p-4 animate-fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-700 text-dark mb-0">Historique des Absences Enregistrées</h5>
                        <span class="text-muted small">Affiche les 150 dernières absences</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Date & Heure</th>
                                    <th>Classe</th>
                                    <th>Étudiant</th>
                                    <th>Matière / Élément</th>
                                    <th>Type</th>
                                    <th>État</th>
                                    <th>Remarque</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($myAbsences)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="fas fa-calendar-check fs-2 mb-3 text-secondary d-block"></i>
                                            Aucune absence enregistrée dans l'historique.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($myAbsences as $ma): ?>
                                        <tr>
                                            <td class="small text-muted fw-600"><?php echo htmlspecialchars($ma['date_heure']); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($ma['classe']); ?></span></td>
                                            <td>
                                                <div class="fw-600 text-dark"><?php echo htmlspecialchars($ma['etudiant_prenom'] . ' ' . $ma['etudiant_nom']); ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-600 text-dark"><?php echo htmlspecialchars($ma['element_titre']); ?></div>
                                                <div class="text-muted small"><?php echo htmlspecialchars($ma['code_element']); ?></div>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($ma['type_seance']); ?></span></td>
                                            <td>
                                                <?php if ($ma['etat'] === 'justifiee'): ?>
                                                    <span class="badge-custom badge-custom-success"><i class="fas fa-check-circle"></i> Justifiée</span>
                                                <?php elseif ($ma['etat'] === 'annulee'): ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary"><i class="fas fa-ban"></i> Annulée</span>
                                                <?php else: ?>
                                                    <span class="badge-custom badge-custom-danger"><i class="fas fa-times-circle"></i> Non justifiée</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-muted"><?php echo htmlspecialchars($ma['remarque'] ?: '-'); ?></td>
                                            <td class="text-end">
                                                <?php if ($ma['etat'] !== 'annulee'): ?>
                                                    <?php if ($absenceManager->canCancelAbsence($ma['id'], $teacherId)): ?>
                                                        <form method="POST" action="absence.php" onsubmit="return confirm('Voulez-vous vraiment annuler cette absence ?');" style="display:inline-block;">
                                                            <input type="hidden" name="action" value="cancel_absence">
                                                            <input type="hidden" name="absence_id" value="<?php echo $ma['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">
                                                                <i class="fas fa-times me-1"></i> Annuler
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-muted small d-inline-block p-1 border rounded bg-light" title="Le délai d'annulation est dépassé.">Délai dépassé</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted small">Annulée</span>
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
        <?php endif; ?>

        
        <?php if ($activeTab === 'recherche'): ?>
            <div class="tab-pane fade show active">
               
                <div class="card-glass p-4 mb-4 animate-fade-in-up">
                    <form method="GET" action="absence.php" class="row g-3 align-items-end">
                        <input type="hidden" name="tab" value="recherche">
                        <div class="col-md-9">
                            <label class="form-label text-muted small fw-600">Rechercher par MASSAR, CIN ou Nom Complet</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="Ex: MASSAR0001, CIN0001, Sara Ou..." value="<?php echo htmlspecialchars($searchQuery); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-premium w-100 py-3" style="background: var(--prof-gradient);">
                                Rechercher
                            </button>
                        </div>
                    </form>
                </div>

              
                <?php if (!empty($searchQuery)): ?>
                    <div class="animate-fade-in-up">
                        <h5 class="fw-700 text-dark mb-3">Résultats pour "<?php echo htmlspecialchars($searchQuery); ?>"</h5>
                        
                        <?php if (empty($searchResults)): ?>
                            <div class="card-glass p-5 text-center text-muted">
                                <i class="fas fa-user-slash fs-2 mb-3 text-secondary"></i>
                                Aucun étudiant ne correspond à cette recherche.
                            </div>
                        <?php else: ?>
                            <?php foreach ($searchResults as $studentObj): ?>
                                <div class="card border-0 rounded-4 shadow-sm p-4 mb-4 bg-white">
                                    <div class="row g-4 align-items-center">
                              
                                        <div class="col-md-4 border-end border-light">
                                            <div class="d-flex align-items-center gap-3 mb-3">
                                                <div class="avatar-circle bg-light border text-muted d-flex align-items-center justify-content-center fw-bold" style="width: 55px; height: 55px; border-radius: 50%; font-size: 1.3rem;">
                                                    <?php echo strtoupper(substr($studentObj['prenom_fr'], 0, 1) . substr($studentObj['nom_fr'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <h5 class="fw-700 text-dark mb-0"><?php echo htmlspecialchars($studentObj['prenom_fr'] . ' ' . $studentObj['nom_fr']); ?></h5>
                                                    <span class="badge bg-primary-subtle text-primary mt-1"><?php echo htmlspecialchars($studentObj['classe']); ?></span>
                                                </div>
                                            </div>
                                            
                                            <div class="small text-muted space-y-1">
                                                <div><i class="fas fa-fingerprint me-2"></i><strong>MASSAR:</strong> <?php echo htmlspecialchars($studentObj['massar_id']); ?></div>
                                                <div><i class="fas fa-id-card me-2"></i><strong>CIN:</strong> <?php echo htmlspecialchars($studentObj['cin']); ?></div>
                                                <div><i class="fas fa-envelope me-2"></i><strong>Email:</strong> <?php echo htmlspecialchars($studentObj['email']); ?></div>
                                                <div><i class="fas fa-phone me-2"></i><strong>Téléphone:</strong> <?php echo htmlspecialchars($studentObj['telephone']); ?></div>
                                                <div><i class="fas fa-graduation-cap me-2"></i><strong>Filière:</strong> <?php echo htmlspecialchars($studentObj['filiere']); ?></div>
                                                <div class="mt-2 text-primary fw-bold fs-6">
                                                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $studentObj['total_teacher_absences']; ?> absence(s) active(s) avec vous
                                                </div>
                                            </div>
                                        </div>

                                 
                                        <div class="col-md-8">
                                            <h6 class="fw-700 text-dark mb-3"><i class="fas fa-history me-2"></i>Détail de ses absences dans vos matières</h6>
                                            <?php if (empty($studentObj['absences'])): ?>
                                                <div class="text-muted small py-3">Aucune absence enregistrée avec vous.</div>
                                            <?php else: ?>
                                                <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                                    <table class="table table-sm table-custom align-middle">
                                                        <thead>
                                                            <tr>
                                                                <th>Date & Heure</th>
                                                                <th>Matière</th>
                                                                <th>Type</th>
                                                                <th>État</th>
                                                                <th>Remarque</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($studentObj['absences'] as $sa): ?>
                                                                <tr>
                                                                    <td class="small text-muted fw-600"><?php echo htmlspecialchars($sa['date_heure']); ?></td>
                                                                    <td class="small fw-600"><?php echo htmlspecialchars($sa['element_titre']); ?></td>
                                                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($sa['type_seance']); ?></span></td>
                                                                    <td>
                                                                        <?php if ($sa['etat'] === 'justifiee'): ?>
                                                                            <span class="badge bg-success-subtle text-success border border-success px-2 py-0.5 rounded" style="font-size:0.75rem;">Justifiée</span>
                                                                        <?php elseif ($sa['etat'] === 'annulee'): ?>
                                                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary px-2 py-0.5 rounded" style="font-size:0.75rem;">Annulée</span>
                                                                        <?php else: ?>
                                                                            <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-0.5 rounded" style="font-size:0.75rem;">Non justifiée</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="small text-muted text-truncate" style="max-width: 150px; font-size:0.75rem;"><?php echo htmlspecialchars($sa['remarque'] ?: '-'); ?></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>
        function toggleRowHighlight(studentId) {
            const row = document.getElementById(`row_student_${studentId}`);
            const checkbox = document.getElementById(`chk_${studentId}`);
            if (checkbox.checked) {
                row.classList.add('student-row-absent');
            } else {
                row.classList.remove('student-row-absent');
            }
        }

        function filterElementsOptions() {
            const selectedClasse = document.getElementById('select_classe').value;
            const elementSelect = document.getElementById('select_element');
            if (!elementSelect) return;
            const options = elementSelect.querySelectorAll('option');

            let visibleCount = 0;
            options.forEach(option => {
                const optClasse = option.getAttribute('data-classe');
                
                if (option.value === "") {
                    option.style.display = "";
                } else if (optClasse === "" || !selectedClasse || optClasse === selectedClasse) {
                    option.style.display = "";
                    visibleCount++;
                } else {
                    option.style.display = "none";
                }
            });
            
            if (elementSelect.selectedIndex !== -1) {
                const selectedOpt = options[elementSelect.selectedIndex];
                if (selectedOpt.style.display === "none") {
                    elementSelect.value = "";
                }
            }
        }

        window.addEventListener('DOMContentLoaded', filterElementsOptions);
    </script>
</body>
</html>