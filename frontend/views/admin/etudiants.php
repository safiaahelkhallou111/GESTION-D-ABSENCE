<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/EtudiantManager.php';

requireRole('Administrateur');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';
$success = '';

$etudiantManager = new EtudiantManager($pdo, $_SESSION['user_id']);

if (isset($_GET['get_history']) && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $studentId = (int)$_GET['id'];
    $history = $etudiantManager->obtenirHistorique($studentId);
    echo json_encode($history);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $donnees = [
            'utilisateur_id' => !empty($_POST['utilisateur_id']) ? (int)$_POST['utilisateur_id'] : null,
            'nom_fr' => trim($_POST['nom_fr'] ?? ''),
            'prenom_fr' => trim($_POST['prenom_fr'] ?? ''),
            'nom_ar' => trim($_POST['nom_ar'] ?? '') ?: null,
            'prenom_ar' => trim($_POST['prenom_ar'] ?? '') ?: null,
            'massar_id' => trim($_POST['massar_id'] ?? ''),
            'cin' => trim($_POST['cin'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'date_naissance' => trim($_POST['date_naissance'] ?? ''),
            'niveau_actuel' => trim($_POST['niveau_actuel'] ?? ''),
            'filiere' => trim($_POST['filiere'] ?? '') ?: null,
            'classe' => trim($_POST['classe'] ?? '') ?: null,
            'adresse_contact' => trim($_POST['adresse_contact'] ?? '') ?: null,
        ];
        $raison = trim($_POST['raison'] ?? 'Création initiale par l\'admin');

        try {
            $etudiantManager->creer($donnees, $raison);
            $success = 'Étudiant créé avec succès !';
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    } elseif ($action === 'edit') {
        $etudiant_id = (int)($_POST['etudiant_id'] ?? 0);
        $donnees = [
            'nom_fr' => trim($_POST['nom_fr'] ?? ''),
            'prenom_fr' => trim($_POST['prenom_fr'] ?? ''),
            'nom_ar' => trim($_POST['nom_ar'] ?? '') ?: null,
            'prenom_ar' => trim($_POST['prenom_ar'] ?? '') ?: null,
            'massar_id' => trim($_POST['massar_id'] ?? ''),
            'cin' => trim($_POST['cin'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'date_naissance' => trim($_POST['date_naissance'] ?? ''),
            'niveau_actuel' => trim($_POST['niveau_actuel'] ?? ''),
            'filiere' => trim($_POST['filiere'] ?? '') ?: null,
            'classe' => trim($_POST['classe'] ?? '') ?: null,
            'adresse_contact' => trim($_POST['adresse_contact'] ?? '') ?: null,
        ];
        $raison = trim($_POST['raison'] ?? 'Mise à jour par l\'admin');

        try {
            $etudiantManager->modifier($etudiant_id, $donnees, $raison);
            $success = 'Fiche étudiant mise à jour !';
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $etudiant_id = (int)($_GET['id'] ?? 0);

    if ($etudiant_id > 0) {
        try {
            if ($action === 'delete') {
                $etudiantManager->supprimer($etudiant_id, 'Suppression par l\'administrateur');
                $success = 'Étudiant archivé (suppression logique) !';
            } elseif ($action === 'restore') {
                $etudiantManager->restaurer($etudiant_id, 'Restauration par l\'administrateur');
                $success = 'Étudiant restauré avec succès !';
            }
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->query('SELECT alias, intitule FROM filieres WHERE deleted_at IS NULL ORDER BY alias');
    $filieresList = $stmt->fetchAll();

    $stmt = $pdo->query('SELECT code_classe, libelle FROM classes WHERE deleted_at IS NULL ORDER BY code_classe');
    $classesList = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT u.id, u.login, u.nom_complet 
        FROM utilisateurs u 
        LEFT JOIN etudiants e ON e.utilisateur_id = u.id 
        WHERE u.role = 'Etudiant' AND e.id IS NULL
    ");
    $unlinkedUsers = $stmt->fetchAll();
} catch (Exception $e) {
    $filieresList = [];
    $classesList = [];
    $unlinkedUsers = [];
}

$filterFiliere = $_GET['filter_filiere'] ?? '';
$filterClasse = $_GET['filter_classe'] ?? '';
$filterNiveau = $_GET['filter_niveau'] ?? '';
$searchText = $_GET['search'] ?? '';
$searchMode = $_GET['search_mode'] ?? 'text'; 

$students = [];
try {
    if (!empty($searchText) && $searchMode === 'phonetic') {

        $students = $etudiantManager->recherchePhonetiqueParNom($searchText, true);
    } elseif (!empty($searchText) && $searchMode === 'identifier') {

        $students = $etudiantManager->rechercherParIdentifiant($searchText, true);
    } else {

        $sql = 'SELECT e.*, u.login as user_login FROM etudiants e LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id WHERE 1=1';
        $params = [];
        if (!empty($filterFiliere)) {
            $sql .= ' AND e.filiere = ?';
            $params[] = $filterFiliere;
        }
        if (!empty($filterClasse)) {
            $sql .= ' AND e.classe = ?';
            $params[] = $filterClasse;
        }
        if (!empty($filterNiveau)) {
            $sql .= ' AND e.niveau_actuel = ?';
            $params[] = $filterNiveau;
        }
        if (!empty($searchText)) {
            $search = '%' . $searchText . '%';
            $sql .= ' AND (e.nom_fr LIKE ? OR e.prenom_fr LIKE ? OR e.massar_id LIKE ? OR e.cin LIKE ? OR e.email LIKE ?)';
            $params = array_merge($params, [$search, $search, $search, $search, $search]);
        }
        $sql .= ' ORDER BY e.deleted_at ASC, e.nom_fr, e.prenom_fr';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $students = [];
    $error = 'Erreur de récupération des données.';
}

$statsGlobales = [];
$statsParClasse = [];
try {
    $statsGlobales = $etudiantManager->statistiquesGlobales();
    $statsParClasse = $etudiantManager->statistiquesParClasse();
} catch (Exception $e) {

}

$countActive = 0;
$countArchived = 0;
foreach ($students as $s) {
    if ($s['deleted_at']) $countArchived++;
    else $countActive++;
}

$csvParams = [];
if (!empty($filterFiliere)) $csvParams['filter_filiere'] = $filterFiliere;
if (!empty($filterClasse)) $csvParams['filter_classe'] = $filterClasse;
if (!empty($filterNiveau)) $csvParams['filter_niveau'] = $filterNiveau;
if (!empty($searchText) && $searchMode === 'text') $csvParams['search'] = $searchText;
$csvExportUrl = '../includes/export_etudiants.php' . (!empty($csvParams) ? '?' . http_build_query($csvParams) : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Étudiants - Admin</title>
    <meta name="description" content="Module de gestion des étudiants - Administration. Recherche, ajout, modification, suppression et statistiques.">
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="role-admin">
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-admin sticky-top no-print">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                    <li class="nav-item"><a class="nav-link active" href="etudiants.php"><i class="fas fa-user-graduate"></i> Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="structure/index.php"><i class="fas fa-book"></i> Structure Pédag.</a></li>
                    <li class="nav-item"><a class="nav-link" href="logs.php"><i class="fas fa-history"></i> Logs</a></li>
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
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 animate-fade-in-up">
            <div>
                <h1 class="fw-800 text-primary mb-1">Gestion des Dossiers Étudiants</h1>
                <p class="text-muted mb-0">Créez et éditez les dossiers des étudiants inscrits.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 no-print">
                <button class="btn btn-premium d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-user-plus"></i> Inscrire un Étudiant
                </button>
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
        <?php if (!empty($success)): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-check-circle fs-5"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        
        <?php if (!empty($statsGlobales)): ?>
        <div class="row g-3 mb-4 animate-fade-in-up no-print" id="statsSection">
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-user-graduate"></i></div>
                    <div class="stat-number text-primary"><?php echo $statsGlobales['total_actifs']; ?></div>
                    <div class="stat-label">Étudiants Actifs</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-archive"></i></div>
                    <div class="stat-number" style="color: var(--admin-secondary);"><?php echo $statsGlobales['total_archives']; ?></div>
                    <div class="stat-label">Archivés</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-chalkboard"></i></div>
                    <div class="stat-number text-info"><?php echo $statsGlobales['nb_classes']; ?></div>
                    <div class="stat-label">Classes</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass p-4 stat-card text-center">
                    <div class="stat-icon-wrapper mx-auto"><i class="fas fa-layer-group"></i></div>
                    <div class="stat-number" style="color: #f59e0b;"><?php echo count($statsGlobales['par_filiere']); ?></div>
                    <div class="stat-label">Filières</div>
                </div>
            </div>
        </div>

        
        <div class="mb-4 no-print">
            <button class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-600 mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#statsClasseCollapse" id="btnToggleStats">
                <i class="fas fa-chart-bar me-1"></i> Afficher les statistiques par classe
            </button>
            <div class="collapse" id="statsClasseCollapse">
                <div class="card-glass p-4">
                    <h5 class="fw-700 text-dark mb-3"><i class="fas fa-chart-pie text-primary me-2"></i>Répartition par Classe & Filière</h5>
                    <?php if (!empty($statsParClasse)): ?>
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle" id="statsTable">
                            <thead>
                                <tr>
                                    <th>Classe</th>
                                    <th>Filière</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">1ère Année</th>
                                    <th class="text-center">2ème Année</th>
                                    <th class="text-center">3ème Année</th>
                                    <th>Répartition</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($statsParClasse as $stat): ?>
                                <tr>
                                    <td class="fw-600"><?php echo htmlspecialchars($stat['classe']); ?></td>
                                    <td><span class="badge-custom badge-custom-info"><?php echo htmlspecialchars($stat['filiere']); ?></span></td>
                                    <td class="text-center fw-bold fs-5"><?php echo $stat['total_etudiants']; ?></td>
                                    <td class="text-center"><?php echo $stat['annee_1']; ?></td>
                                    <td class="text-center"><?php echo $stat['annee_2']; ?></td>
                                    <td class="text-center"><?php echo $stat['annee_3']; ?></td>
                                    <td>
                                        <?php 
                                        $total = max($stat['total_etudiants'], 1);
                                        $p1 = round(($stat['annee_1'] / $total) * 100);
                                        $p2 = round(($stat['annee_2'] / $total) * 100);
                                        $p3 = round(($stat['annee_3'] / $total) * 100);
                                        ?>
                                        <div class="progress" style="height: 8px; min-width: 120px;">
                                            <div class="progress-bar bg-primary" style="width: <?php echo $p1; ?>%;" title="1ère: <?php echo $p1; ?>%"></div>
                                            <div class="progress-bar bg-info" style="width: <?php echo $p2; ?>%;" title="2ème: <?php echo $p2; ?>%"></div>
                                            <div class="progress-bar bg-warning" style="width: <?php echo $p3; ?>%;" title="3ème: <?php echo $p3; ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">Aucune donnée statistique disponible.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        
        <div class="card-glass p-4 mb-4 animate-fade-in-up no-print" id="searchSection">
            <form method="GET" action="etudiants.php">
                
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
                        <label class="form-label text-muted small fw-600" id="searchLabel">
                            <?php 
                            if ($searchMode === 'phonetic') echo 'Nom à rechercher (phonétique)';
                            elseif ($searchMode === 'identifier') echo 'CNE / Code Massar / CIN';
                            else echo 'Recherche textuelle';
                            ?>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" 
                                   placeholder="<?php 
                                       if ($searchMode === 'phonetic') echo 'Ex: Youssefi, Mohamed...';
                                       elseif ($searchMode === 'identifier') echo 'Ex: K123456, 1234567890...';
                                       else echo 'Nom, MASSAR, CIN, email...';
                                   ?>" 
                                   value="<?php echo htmlspecialchars($searchText); ?>"
                                   id="searchInput">
                        </div>
                        <?php if ($searchMode === 'phonetic'): ?>
                            <div class="form-text text-info"><i class="fas fa-info-circle me-1"></i>La recherche phonétique trouve les noms similaires même avec des fautes d'orthographe.</div>
                        <?php endif; ?>
                    </div>
                    
                    
                    <div class="col-md-2 col-sm-6 filter-field" <?php echo $searchMode !== 'text' ? 'style="display:none;"' : ''; ?>>
                        <label class="form-label text-muted small fw-600">Filière</label>
                        <select name="filter_filiere" class="form-select">
                            <option value="">Toutes</option>
                            <?php foreach ($filieresList as $f): ?>
                                <option value="<?php echo $f['alias']; ?>" <?php echo $filterFiliere === $f['alias'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($f['alias'] . ' - ' . $f['intitule']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 filter-field" <?php echo $searchMode !== 'text' ? 'style="display:none;"' : ''; ?>>
                        <label class="form-label text-muted small fw-600">Classe</label>
                        <select name="filter_classe" class="form-select">
                            <option value="">Toutes</option>
                            <?php foreach ($classesList as $c): ?>
                                <option value="<?php echo $c['code_classe']; ?>" <?php echo $filterClasse === $c['code_classe'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['code_classe']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 filter-field" <?php echo $searchMode !== 'text' ? 'style="display:none;"' : ''; ?>>
                        <label class="form-label text-muted small fw-600">Niveau</label>
                        <select name="filter_niveau" class="form-select">
                            <option value="">Tous</option>
                            <option value="1ère année" <?php echo $filterNiveau === '1ère année' ? 'selected' : ''; ?>>1ère année</option>
                            <option value="2ème année" <?php echo $filterNiveau === '2ème année' ? 'selected' : ''; ?>>2ème année</option>
                            <option value="3ème année" <?php echo $filterNiveau === '3ème année' ? 'selected' : ''; ?>>3ème année</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-12 d-flex align-items-end">
                        <button type="submit" class="btn btn-premium w-100 py-3" style="background: var(--admin-gradient);">
                            <i class="fas fa-filter"></i> Filtrer
                        </button>
                    </div>
                </div>
            </form>
        </div>

        
        <div class="print-only-header" id="printHeader">
            <h2 style="margin: 0; font-weight: 800;">Liste des Étudiants</h2>
            <p style="margin: 4px 0 0; color: #666;">
                <?php 
                    $printInfo = [];
                    if (!empty($filterFiliere)) $printInfo[] = 'Filière: ' . $filterFiliere;
                    if (!empty($filterClasse)) $printInfo[] = 'Classe: ' . $filterClasse;
                    if (!empty($filterNiveau)) $printInfo[] = 'Niveau: ' . $filterNiveau;
                    if (!empty($searchText)) $printInfo[] = 'Recherche: ' . $searchText;
                    echo !empty($printInfo) ? implode(' | ', $printInfo) : 'Tous les étudiants';
                ?>
                — Imprimé le <?php echo date('d/m/Y à H:i'); ?>
            </p>
        </div>

        
        <div class="card-glass p-4 animate-fade-in-up" style="animation-delay: 0.1s;" id="studentListSection">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3 mb-3 no-print">
                <div>
                    <h5 class="fw-700 text-dark mb-0">
                        Liste des étudiants
                        <span class="badge-custom badge-custom-info ms-2"><?php echo $countActive; ?> actif(s)</span>
                        <?php if ($countArchived > 0): ?>
                            <span class="badge-custom badge-custom-danger ms-1"><?php echo $countArchived; ?> archivé(s)</span>
                        <?php endif; ?>
                        <?php if ($searchMode === 'phonetic' && !empty($searchText)): ?>
                            <span class="badge-custom badge-custom-warning ms-1"><i class="fas fa-volume-up me-1"></i>Recherche phonétique : "<?php echo htmlspecialchars($searchText); ?>"</span>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="input-group" style="max-width: 280px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" placeholder="Filtrer la liste..." data-table-search="studentsTable">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom table-striped align-middle" id="studentsTable">
                    <thead>
                        <tr>
                            <th>Nom complet</th>
                            <th>MASSAR / CIN</th>
                            <th>Filière & Classe</th>
                            <th>Niveau</th>
                            <th class="no-print">Compte lié</th>
                            <th>Statut</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Aucun étudiant inscrit ne correspond aux critères.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                                <tr class="<?php echo !empty($s['deleted_at']) ? 'opacity-50' : ''; ?>">
                                    <td>
                                        <div class="fw-600 text-dark"><?php echo htmlspecialchars($s['prenom_fr'] . ' ' . $s['nom_fr']); ?></div>
                                        <?php if (!empty($s['prenom_ar']) || !empty($s['nom_ar'])): ?>
                                            <div class="text-muted small" dir="rtl"><?php echo htmlspecialchars(($s['prenom_ar'] ?? '') . ' ' . ($s['nom_ar'] ?? '')); ?></div>
                                        <?php endif; ?>
                                        <div class="text-muted small"><?php echo htmlspecialchars($s['email']); ?></div>
                                        <?php if ($searchMode === 'phonetic' && isset($s['score_pertinence'])): ?>
                                            <span class="badge-custom badge-custom-warning" style="font-size: 0.65rem;">Score: <?php echo $s['score_pertinence']; ?>%</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><span class="text-muted small">Massar:</span> <span class="fw-600 text-secondary"><?php echo htmlspecialchars($s['massar_id']); ?></span></div>
                                        <div><span class="text-muted small">CIN:</span> <span class="fw-600 text-secondary"><?php echo htmlspecialchars($s['cin']); ?></span></div>
                                    </td>
                                    <td>
                                        <span class="badge-custom badge-custom-info"><?php echo htmlspecialchars($s['filiere'] ?: 'Non affecté'); ?></span>
                                        <span class="badge-custom badge-custom-warning"><?php echo htmlspecialchars($s['classe'] ?: 'Non affecté'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($s['niveau_actuel']); ?></td>
                                    <td class="no-print">
                                        <?php if (!empty($s['user_login'])): ?>
                                            <span class="badge-custom badge-custom-success"><i class="fas fa-user"></i> <?php echo htmlspecialchars($s['user_login']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted small">Aucun</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($s['deleted_at'])): ?>
                                            <span class="badge-custom badge-custom-danger"><i class="fas fa-archive"></i> Archivé</span>
                                        <?php else: ?>
                                            <span class="badge-custom badge-custom-success"><i class="fas fa-check"></i> Actif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="no-print">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                Gérer
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg">
                                                <li>
                                                    <button class="dropdown-item d-flex align-items-center gap-2" 
                                                            onclick="fillEditModal(<?php echo htmlspecialchars(json_encode($s)); ?>)">
                                                        <i class="fas fa-edit text-primary"></i> Modifier Fiche
                                                    </button>
                                                </li>
                                                <li>
                                                    <button class="dropdown-item d-flex align-items-center gap-2" 
                                                            onclick="showAuditHistory(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars($s['prenom_fr'] . ' ' . $s['nom_fr']); ?>')">
                                                        <i class="fas fa-history text-info"></i> Historique Actions
                                                    </button>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <?php if (!empty($s['deleted_at'])): ?>
                                                    <li>
                                                        <a class="dropdown-item d-flex align-items-center gap-2 text-success" href="etudiants.php?action=restore&id=<?php echo $s['id']; ?>">
                                                            <i class="fas fa-trash-restore"></i> Restaurer
                                                        </a>
                                                    </li>
                                                <?php else: ?>
                                                    <li>
                                                        <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="etudiants.php?action=delete&id=<?php echo $s['id']; ?>" onclick="return confirm('Voulez-vous vraiment archiver cet étudiant ?');">
                                                            <i class="fas fa-archive"></i> Archiver (Soft Delete)
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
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
    </div>

    
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-user-plus text-primary"></i>
                        Inscrire un Nouvel Étudiant
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="etudiants.php">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body p-4 row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Lier à un compte utilisateur</label>
                            <select class="form-select" name="utilisateur_id">
                                <option value="">-- Ne pas lier (Créer dossier orphelin) --</option>
                                <?php foreach ($unlinkedUsers as $u): ?>
                                    <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['login'] . ' (' . ($u['nom_complet'] ?: 'Sans Nom') . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Identifiant MASSAR <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="massar_id" required placeholder="Uniquement des chiffres" pattern="[0-9]+">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Nom (FR) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nom_fr" required placeholder="Ex: EL YOUSSEFI">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Prénom (FR) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="prenom_fr" required placeholder="Ex: Youssef">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Nom (AR)</label>
                            <input type="text" class="form-control" name="nom_ar" placeholder="Ex: اليوسفي">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Prénom (AR)</label>
                            <input type="text" class="form-control" name="prenom_ar" placeholder="Ex: يوسف">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">CIN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="cin" required placeholder="Ex: K123456">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Téléphone <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="telephone" required placeholder="Ex: +212600000000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Email Académique <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required placeholder="email@etu.uae.ac.ma">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Date de Naissance <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="date_naissance" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600 text-dark">Niveau d'étude <span class="text-danger">*</span></label>
                            <select class="form-select" name="niveau_actuel" required>
                                <option value="1ère année">1ère année</option>
                                <option value="2ème année">2ème année</option>
                                <option value="3ème année">3ème année</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600 text-dark">Filière</label>
                            <select class="form-select" name="filiere">
                                <option value="">-- Non affecté --</option>
                                <?php foreach ($filieresList as $f): ?>
                                    <option value="<?php echo $f['alias']; ?>"><?php echo htmlspecialchars($f['alias']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600 text-dark">Classe</label>
                            <select class="form-select" name="classe">
                                <option value="">-- Non affecté --</option>
                                <?php foreach ($classesList as $c): ?>
                                    <option value="<?php echo $c['code_classe']; ?>"><?php echo htmlspecialchars($c['code_classe']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600 text-dark">Adresse de Contact</label>
                            <textarea class="form-control" name="adresse_contact" rows="2" placeholder="Rue, Quartier, Ville..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600 text-dark">Raison de l'action</label>
                            <input type="text" class="form-control" name="raison" placeholder="Ex: Inscription officielle année universitaire 2026-2027">
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Valider l'Inscription</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-edit text-primary"></i>
                        Modifier la Fiche Étudiant
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="etudiants.php">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="etudiant_id" id="edit_id">
                    <div class="modal-body p-4 row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Identifiant MASSAR <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="massar_id" id="edit_massar" required pattern="[0-9]+">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Nom (FR) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nom_fr" id="edit_nom_fr" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Prénom (FR) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="prenom_fr" id="edit_prenom_fr" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Nom (AR)</label>
                            <input type="text" class="form-control" name="nom_ar" id="edit_nom_ar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Prénom (AR)</label>
                            <input type="text" class="form-control" name="prenom_ar" id="edit_prenom_ar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">CIN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="cin" id="edit_cin" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Téléphone <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="telephone" id="edit_telephone" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Email Académique <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600 text-dark">Date de Naissance <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="date_naissance" id="edit_date_naissance" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600 text-dark">Niveau d'étude <span class="text-danger">*</span></label>
                            <select class="form-select" name="niveau_actuel" id="edit_niveau" required>
                                <option value="1ère année">1ère UAE / 1ère année</option>
                                <option value="2ème année">2ème UAE / 2ème année</option>
                                <option value="3ème année">3ème UAE / 3ème année</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600 text-dark">Filière</label>
                            <select class="form-select" name="filiere" id="edit_filiere">
                                <option value="">-- Non affecté --</option>
                                <?php foreach ($filieresList as $f): ?>
                                    <option value="<?php echo $f['alias']; ?>"><?php echo htmlspecialchars($f['alias']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600 text-dark">Classe</label>
                            <select class="form-select" name="classe" id="edit_classe">
                                <option value="">-- Non affecté --</option>
                                <?php foreach ($classesList as $c): ?>
                                    <option value="<?php echo $c['code_classe']; ?>"><?php echo htmlspecialchars($c['code_classe']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600 text-dark">Adresse de Contact</label>
                            <textarea class="form-control" name="adresse_contact" id="edit_adresse" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600 text-dark">Raison de la modification</label>
                            <input type="text" class="form-control" name="raison" placeholder="Ex: Changement d'adresse, correction orthographique...">
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--admin-gradient);">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="auditHistoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-history text-primary"></i>
                        Historique d'Audit : <span id="auditStudentName" class="text-secondary"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle" id="auditHistoryTable">
                            <thead>
                                <tr>
                                    <th>Date Action</th>
                                    <th>Champ Modifié</th>
                                    <th>Ancienne Valeur</th>
                                    <th>Nouvelle Valeur</th>
                                    <th>Auteur</th>
                                    <th>Raison / IP</th>
                                </tr>
                            </thead>
                            <tbody id="auditHistoryBody">
                                
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>

        function toggleSearchMode(mode) {
            const filterFields = document.querySelectorAll('.filter-field');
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
                filterFields.forEach(f => f.style.display = '');
                searchInput.placeholder = 'Nom, MASSAR, CIN, email...';
                searchLabel.textContent = 'Recherche textuelle';
            } else if (mode === 'phonetic') {
                filterFields.forEach(f => f.style.display = 'none');
                searchInput.placeholder = 'Ex: Youssefi, Mohamed...';
                searchLabel.textContent = 'Nom à rechercher (phonétique)';
            } else if (mode === 'identifier') {
                filterFields.forEach(f => f.style.display = 'none');
                searchInput.placeholder = 'Ex: K123456, 1234567890...';
                searchLabel.textContent = 'CNE / Code Massar / CIN';
            }
            
            searchInput.focus();
        }

        function fillEditModal(student) {
            document.getElementById('edit_id').value = student.id;
            document.getElementById('edit_massar').value = student.massar_id;
            document.getElementById('edit_nom_fr').value = student.nom_fr;
            document.getElementById('edit_prenom_fr').value = student.prenom_fr;
            document.getElementById('edit_nom_ar').value = student.nom_ar || '';
            document.getElementById('edit_prenom_ar').value = student.prenom_ar || '';
            document.getElementById('edit_cin').value = student.cin;
            document.getElementById('edit_telephone').value = student.telephone;
            document.getElementById('edit_email').value = student.email;
            document.getElementById('edit_date_naissance').value = student.date_naissance;
            document.getElementById('edit_niveau').value = student.niveau_actuel;
            document.getElementById('edit_filiere').value = student.filiere || '';
            document.getElementById('edit_classe').value = student.classe || '';
            document.getElementById('edit_adresse').value = student.adresse_contact || '';

            const editModal = new bootstrap.Modal(document.getElementById('editStudentModal'));
            editModal.show();
        }

        function showAuditHistory(studentId, studentName) {
            document.getElementById('auditStudentName').innerText = studentName;
            const body = document.getElementById('auditHistoryBody');
            body.innerHTML = '<tr><td colspan="6" class="text-center py-4"><i class="fas fa-spinner fa-spin me-2"></i>Chargement...</td></tr>';
            
            const historyModal = new bootstrap.Modal(document.getElementById('auditHistoryModal'));
            historyModal.show();

            fetch(`etudiants.php?get_history=1&id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length === 0) {
                        body.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">Aucune modification enregistrée pour cet étudiant.</td></tr>';
                        return;
                    }
                    body.innerHTML = '';
                    data.forEach(item => {
                        body.innerHTML += `
                            <tr>
                                <td class="small">${item.date_action}</td>
                                <td class="fw-bold">${item.champ_modifie}</td>
                                <td class="small text-danger">${item.ancienne_valeur || 'NULL'}</td>
                                <td class="small text-success">${item.nouvelle_valeur || 'NULL'}</td>
                                <td>${item.admin_login}</td>
                                <td>
                                    <div class="small fw-600">${item.raison || 'Sans motif'}</div>
                                    <div class="small text-muted">${item.adresse_ip}</div>
                                </td>
                            </tr>
                        `;
                    });
                })
                .catch(err => {
                    body.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-3">Erreur lors de la récupération des données.</td></tr>';
                });
        }
    </script>
</body>
</html>