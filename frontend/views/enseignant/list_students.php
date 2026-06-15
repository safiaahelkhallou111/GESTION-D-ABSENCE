<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/EtudiantManager.php';

requireRole('Enseignant');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';

$teacherId = null;
try {
    $stmt = $pdo->prepare('SELECT id FROM enseignants WHERE utilisateur_id = ?');
    $stmt->execute([$currentUser['id']]);
    $teacher = $stmt->fetch();
    if ($teacher) {
        $teacherId = $teacher['id'];
    }
} catch (Exception $e) {}

$etudiantManager = new EtudiantManager($pdo, $_SESSION['user_id']);

try {
    $stmt = $pdo->prepare('
        SELECT DISTINCT code_classe 
        FROM vue_elements_par_enseignant 
        WHERE enseignant_id = ?
    ');
    $stmt->execute([$teacherId]);
    $classesList = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($classesList)) {

        $stmt = $pdo->query('SELECT DISTINCT code_classe FROM classes WHERE deleted_at IS NULL ORDER BY code_classe');
        $classesList = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Exception $e) {
    $classesList = [];
}

$filterClass = $_GET['filter_classe'] ?? ($classesList[0] ?? '');
$searchText = $_GET['search'] ?? '';
$searchMode = $_GET['search_mode'] ?? 'text'; 

$students = [];
try {
    if (!empty($searchText) && $searchMode === 'phonetic') {

        $results = $etudiantManager->recherchePhonetiqueParNom($searchText);

        if (!empty($filterClass)) {
            $students = array_filter($results, function($s) use ($filterClass) {
                return $s['classe'] === $filterClass;
            });
            $students = array_values($students);
        } else {
            $students = $results;
        }

        foreach ($students as &$s) {
            $stmtAbs = $pdo->prepare('SELECT COUNT(*) as c FROM absences WHERE etudiant_id = ? AND enseignant_id = ? AND etat != "annulee"');
            $stmtAbs->execute([$s['id'], $teacherId]);
            $s['count_absences'] = $stmtAbs->fetch()['c'];
            
            $stmtJust = $pdo->prepare('SELECT COUNT(*) as c FROM absences WHERE etudiant_id = ? AND enseignant_id = ? AND etat = "justifiee"');
            $stmtJust->execute([$s['id'], $teacherId]);
            $s['count_justified'] = $stmtJust->fetch()['c'];
        }
        unset($s);
    } elseif (!empty($searchText) && $searchMode === 'identifier') {

        $results = $etudiantManager->rechercherParIdentifiant($searchText);
        if (!empty($filterClass)) {
            $students = array_filter($results, function($s) use ($filterClass) {
                return $s['classe'] === $filterClass;
            });
            $students = array_values($students);
        } else {
            $students = $results;
        }

        foreach ($students as &$s) {
            $stmtAbs = $pdo->prepare('SELECT COUNT(*) as c FROM absences WHERE etudiant_id = ? AND enseignant_id = ? AND etat != "annulee"');
            $stmtAbs->execute([$s['id'], $teacherId]);
            $s['count_absences'] = $stmtAbs->fetch()['c'];
            
            $stmtJust = $pdo->prepare('SELECT COUNT(*) as c FROM absences WHERE etudiant_id = ? AND enseignant_id = ? AND etat = "justifiee"');
            $stmtJust->execute([$s['id'], $teacherId]);
            $s['count_justified'] = $stmtJust->fetch()['c'];
        }
        unset($s);
    } else {

        if (!empty($filterClass)) {
            $sql = '
                SELECT 
                    e.*,
                    (SELECT COUNT(*) FROM absences WHERE etudiant_id = e.id AND enseignant_id = ? AND etat != "annulee") as count_absences,
                    (SELECT COUNT(*) FROM absences WHERE etudiant_id = e.id AND enseignant_id = ? AND etat = "justifiee") as count_justified
                FROM etudiants e 
                WHERE e.classe = ? AND e.deleted_at IS NULL
            ';
            $params = [$teacherId, $teacherId, $filterClass];
            
            if (!empty($searchText)) {
                $search = '%' . $searchText . '%';
                $sql .= ' AND (e.nom_fr LIKE ? OR e.prenom_fr LIKE ? OR e.massar_id LIKE ? OR e.cin LIKE ?)';
                $params = array_merge($params, [$search, $search, $search, $search]);
            }
            
            $sql .= ' ORDER BY e.nom_fr, e.prenom_fr';
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $students = $stmt->fetchAll();
        }
    }
} catch (Exception $e) {
    $error = 'Erreur : ' . $e->getMessage();
}

$csvParams = [];
if (!empty($filterClass)) $csvParams['filter_classe'] = $filterClass;
if (!empty($searchText) && $searchMode === 'text') $csvParams['search'] = $searchText;
$csvExportUrl = '../includes/export_etudiants.php' . (!empty($csvParams) ? '?' . http_build_query($csvParams) : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Étudiants - Enseignant</title>
    <meta name="description" content="Liste des étudiants par classe - Vue Enseignant. Recherche, impression et export CSV.">
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="role-enseignant">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-prof sticky-top no-print">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="home.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-chalkboard"></i> Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="absence.php"><i class="fas fa-calendar-times"></i> Saisir Absences</a></li>
                    <li class="nav-item"><a class="nav-link active" href="list_students.php"><i class="fas fa-list"></i> Mes Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="statistics.php"><i class="fas fa-chart-bar"></i> Statistiques</a></li>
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
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="fw-800 text-primary mb-1">Mes Étudiants</h1>
                <p class="text-muted mb-0">Consultez la liste des étudiants par classe et suivez leur taux d'absences dans vos cours.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 no-print">
                <a href="<?php echo htmlspecialchars($csvExportUrl); ?>" class="btn btn-outline-success d-flex align-items-center gap-2 rounded-3 px-3 fw-600" id="btnExportCSV">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
                <button onclick="window.print()" class="btn btn-outline-secondary d-flex align-items-center gap-2 rounded-3 px-3 fw-600" id="btnPrint">
                    <i class="fas fa-print"></i> Imprimer
                </button>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-exclamation-circle fs-5"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        
        <div class="card-glass p-4 mb-4 animate-fade-in-up no-print">
            <form method="GET" action="list_students.php">
                
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <label class="search-mode-pill <?php echo $searchMode === 'text' ? 'active' : ''; ?>">
                        <input type="radio" name="search_mode" value="text" <?php echo $searchMode === 'text' ? 'checked' : ''; ?> class="d-none" onchange="toggleSearchMode(this.value)">
                        <i class="fas fa-search me-1"></i> Recherche textuelle
                    </label>
                    <label class="search-mode-pill <?php echo $searchMode === 'phonetic' ? 'active' : ''; ?>">
                        <input type="radio" name="search_mode" value="phonetic" <?php echo $searchMode === 'phonetic' ? 'checked' : ''; ?> class="d-none" onchange="toggleSearchMode(this.value)">
                        <i class="fas fa-volume-up me-1"></i> Recherche phonétique
                    </label>
                    <label class="search-mode-pill <?php echo $searchMode === 'identifier' ? 'active' : ''; ?>">
                        <input type="radio" name="search_mode" value="identifier" <?php echo $searchMode === 'identifier' ? 'checked' : ''; ?> class="d-none" onchange="toggleSearchMode(this.value)">
                        <i class="fas fa-id-card me-1"></i> CNE / Massar / CIN
                    </label>
                </div>

                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label text-muted small fw-600">Sélectionner la Classe</label>
                        <select name="filter_classe" class="form-select">
                            <option value="">-- Toutes les classes --</option>
                            <?php foreach ($classesList as $c): ?>
                                <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $filterClass === $c ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5 col-sm-6">
                        <label class="form-label text-muted small fw-600" id="searchLabel">
                            <?php 
                            if ($searchMode === 'phonetic') echo 'Nom à rechercher (phonétique)';
                            elseif ($searchMode === 'identifier') echo 'CNE / Code Massar / CIN';
                            else echo 'Rechercher par nom ou MASSAR';
                            ?>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" 
                                   placeholder="<?php 
                                       if ($searchMode === 'phonetic') echo 'Ex: Youssefi, Mohamed...';
                                       elseif ($searchMode === 'identifier') echo 'Ex: K123456, 1234567890...';
                                       else echo 'Entrez un nom ou identifiant...';
                                   ?>" 
                                   value="<?php echo htmlspecialchars($searchText); ?>"
                                   id="searchInput">
                        </div>
                        <?php if ($searchMode === 'phonetic'): ?>
                            <div class="form-text text-info"><i class="fas fa-info-circle me-1"></i>Trouve les noms similaires même avec des fautes d'orthographe.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3 col-sm-12 d-flex align-items-end">
                        <button type="submit" class="btn btn-premium w-100 py-3" style="background: var(--prof-gradient);">
                            <i class="fas fa-search"></i> Rechercher
                        </button>
                    </div>
                </div>
            </form>
        </div>

        
        <div class="print-only-header" id="printHeader">
            <h2 style="margin: 0; font-weight: 800;">Liste des Étudiants — Classe <?php echo htmlspecialchars($filterClass ?: 'Toutes'); ?></h2>
            <p style="margin: 4px 0 0; color: #666;">
                <?php if (!empty($searchText)): ?>Recherche: <?php echo htmlspecialchars($searchText); ?> — <?php endif; ?>
                Imprimé le <?php echo date('d/m/Y à H:i'); ?>
            </p>
        </div>

        
        <div class="card-glass p-4 animate-fade-in-up" style="animation-delay: 0.1s;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3 mb-4 no-print">
                <h5 class="fw-700 text-dark mb-0">
                    Membres du groupe : <span class="text-primary"><?php echo htmlspecialchars($filterClass ?: 'Aucun'); ?></span>
                    <span class="badge-custom badge-custom-info ms-2"><?php echo count($students); ?> étudiant(s)</span>
                    <?php if ($searchMode === 'phonetic' && !empty($searchText)): ?>
                        <span class="badge-custom badge-custom-warning ms-1"><i class="fas fa-volume-up me-1"></i>Phonétique : "<?php echo htmlspecialchars($searchText); ?>"</span>
                    <?php endif; ?>
                </h5>
                <div class="input-group" style="max-width: 320px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" placeholder="Filtrer la liste..." data-table-search="studentsTable">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom table-striped align-middle" id="studentsTable">
                    <thead>
                        <tr>
                            <th>Nom complet</th>
                            <th>Identifiant MASSAR / CIN</th>
                            <th>Contact</th>
                            <th class="text-center">Absences (Dans vos cours)</th>
                            <th class="text-center">Taux d'assiduité (Est.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Aucun étudiant trouvé. Veuillez choisir une autre classe ou modifier vos critères de recherche.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-circle bg-light border text-muted d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0;">
                                                <?php echo strtoupper(substr($s['prenom_fr'], 0, 1) . substr($s['nom_fr'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-600 text-dark"><?php echo htmlspecialchars($s['prenom_fr'] . ' ' . $s['nom_fr']); ?></div>
                                                <?php if (!empty($s['prenom_ar']) || !empty($s['nom_ar'])): ?>
                                                    <div class="text-muted small" dir="rtl"><?php echo htmlspecialchars(($s['prenom_ar'] ?? '') . ' ' . ($s['nom_ar'] ?? '')); ?></div>
                                                <?php endif; ?>
                                                <div class="text-muted small"><?php echo htmlspecialchars($s['niveau_actuel'] . ' | ' . ($s['filiere'] ?: 'Sans filière')); ?></div>
                                                <?php if ($searchMode === 'phonetic' && isset($s['score_pertinence'])): ?>
                                                    <span class="badge-custom badge-custom-warning" style="font-size: 0.65rem;">Score: <?php echo $s['score_pertinence']; ?>%</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div><span class="text-muted small">Massar:</span> <span class="fw-600 text-secondary"><?php echo htmlspecialchars($s['massar_id']); ?></span></div>
                                        <div><span class="text-muted small">CIN:</span> <span class="fw-600 text-secondary"><?php echo htmlspecialchars($s['cin']); ?></span></div>
                                    </td>
                                    <td>
                                        <div class="small"><i class="fas fa-envelope me-1 text-muted"></i> <?php echo htmlspecialchars($s['email']); ?></div>
                                        <div class="small"><i class="fas fa-phone me-1 text-muted"></i> <?php echo htmlspecialchars($s['telephone']); ?></div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-2">
                                            <span class="badge-custom <?php echo ($s['count_absences'] ?? 0) > 0 ? 'badge-custom-danger' : 'badge-custom-success'; ?> fs-6 py-2 px-3 fw-bold">
                                                <?php echo $s['count_absences'] ?? 0; ?> absence(s)
                                            </span>
                                            <?php if (($s['count_justified'] ?? 0) > 0): ?>
                                                <span class="badge-custom badge-custom-success small" style="font-size: 0.7rem;">
                                                    <i class="fas fa-check"></i> <?php echo $s['count_justified']; ?> justifiée(s)
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php 
                                            $totalEstimated = 20;
                                            $unjustified = ($s['count_absences'] ?? 0) - ($s['count_justified'] ?? 0);
                                            $assiduite = 100 - (($unjustified / $totalEstimated) * 100);
                                            $assiduite = max(0, min(100, $assiduite));
                                            
                                            $progressColor = 'bg-success';
                                            if ($assiduite < 85) $progressColor = 'bg-warning';
                                            if ($assiduite < 75) $progressColor = 'bg-danger';
                                        ?>
                                        <div class="d-flex align-items-center justify-content-center gap-2" style="max-width: 150px; margin: 0 auto;">
                                            <div class="progress w-100" style="height: 8px;">
                                                <div class="progress-bar <?php echo $progressColor; ?>" role="progressbar" style="width: <?php echo $assiduite; ?>%;"></div>
                                            </div>
                                            <span class="small fw-bold"><?php echo round($assiduite); ?>%</span>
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

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>
        function toggleSearchMode(mode) {
            const searchInput = document.getElementById('searchInput');
            const searchLabel = document.getElementById('searchLabel');
            
            document.querySelectorAll('.search-mode-pill').forEach(pill => {
                const radio = pill.querySelector('input[type="radio"]');
                if (radio.value === mode) {
                    pill.classList.add('active');
                } else {
                    pill.classList.remove('active');
                }
            });
            
            if (mode === 'text') {
                searchInput.placeholder = 'Entrez un nom ou identifiant...';
                searchLabel.textContent = 'Rechercher par nom ou MASSAR';
            } else if (mode === 'phonetic') {
                searchInput.placeholder = 'Ex: Youssefi, Mohamed...';
                searchLabel.textContent = 'Nom à rechercher (phonétique)';
            } else if (mode === 'identifier') {
                searchInput.placeholder = 'Ex: K123456, 1234567890...';
                searchLabel.textContent = 'CNE / Code Massar / CIN';
            }
            
            searchInput.focus();
        }
    </script>
</body>
</html>