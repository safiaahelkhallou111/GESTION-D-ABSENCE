<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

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

$statsByClass = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            e.classe, 
            COUNT(*) as total_absences,
            SUM(CASE WHEN a.etat = 'justifiee' THEN 1 ELSE 0 END) as justified_absences
        FROM absences a
        JOIN etudiants e ON a.etudiant_id = e.id
        WHERE a.enseignant_id = ? AND a.etat != 'annulee'
        GROUP BY e.classe
        ORDER BY total_absences DESC
    ");
    $stmt->execute([$teacherId]);
    $statsByClass = $stmt->fetchAll();
} catch (Exception $e) {
    $error = $e->getMessage();
}

$statsBySubject = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            el.code_element, 
            el.titre as element_titre, 
            COUNT(*) as total_absences
        FROM absences a
        JOIN elements el ON a.element_id = el.id
        WHERE a.enseignant_id = ? AND a.etat != 'annulee'
        GROUP BY el.id
        ORDER BY total_absences DESC
    ");
    $stmt->execute([$teacherId]);
    $statsBySubject = $stmt->fetchAll();
} catch (Exception $e) {}

$topAbsentStudents = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            e.id, 
            e.nom_fr, 
            e.prenom_fr, 
            e.classe, 
            COUNT(*) as total_absences,
            SUM(CASE WHEN a.etat = 'justifiee' THEN 1 ELSE 0 END) as justified_absences
        FROM absences a
        JOIN etudiants e ON a.etudiant_id = e.id
        WHERE a.enseignant_id = ? AND a.etat != 'annulee'
        GROUP BY e.id
        ORDER BY total_absences DESC
        LIMIT 10
    ");
    $stmt->execute([$teacherId]);
    $topAbsentStudents = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques Absences - Enseignant</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-chalkboard"></i> Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="absence.php"><i class="fas fa-calendar-times"></i> Saisir Absences</a></li>
                    <li class="nav-item"><a class="nav-link" href="list_students.php"><i class="fas fa-list"></i> Mes Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link active" href="statistics.php"><i class="fas fa-chart-bar"></i> Statistiques</a></li>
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
        <div class="mb-4">
            <h1 class="fw-800 text-primary mb-1">Statistiques & Bilans d'Absences</h1>
            <p class="text-muted mb-0">Analysez la répartition des absences enregistrées dans vos cours par classe et par étudiant.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-exclamation-circle fs-5"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <div class="row g-4 mb-5">
            
            <div class="col-lg-6 animate-fade-in-up">
                <div class="card-glass p-4 h-100">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-school text-primary"></i>
                        Répartition par Classe
                    </h5>
                    
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Classe</th>
                                    <th class="text-center">Total Absences</th>
                                    <th class="text-center">Justifiées</th>
                                    <th class="text-center">Taux Justification</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($statsByClass)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Aucune absence enregistrée.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($statsByClass as $row): ?>
                                        <tr>
                                            <td class="fw-600 text-dark"><?php echo htmlspecialchars($row['classe']); ?></td>
                                            <td class="text-center fw-bold text-danger"><?php echo $row['total_absences']; ?></td>
                                            <td class="text-center text-success"><?php echo $row['justified_absences'] ?? 0; ?></td>
                                            <td class="text-center">
                                                <?php 
                                                    $ratio = $row['total_absences'] > 0 ? (($row['justified_absences'] ?? 0) / $row['total_absences']) * 100 : 0;
                                                    $color = $ratio >= 50 ? 'bg-success' : 'bg-warning';
                                                ?>
                                                <div class="d-flex align-items-center justify-content-center gap-2">
                                                    <div class="progress" style="width: 60px; height: 6px;">
                                                        <div class="progress-bar <?php echo $color; ?>" role="progressbar" style="width: <?php echo $ratio; ?>%;"></div>
                                                    </div>
                                                    <span class="small fw-600"><?php echo round($ratio); ?>%</span>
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

            
            <div class="col-lg-6 animate-fade-in-up" style="animation-delay: 0.1s;">
                <div class="card-glass p-4 h-100">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-book-open text-info"></i>
                        Répartition par Matière / Élément
                    </h5>
                    
                    <div class="table-responsive">
                        <table class="table table-custom table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Code Matière</th>
                                    <th>Intitulé Matière</th>
                                    <th class="text-center">Total Absences</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($statsBySubject)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">Aucune absence enregistrée.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($statsBySubject as $row): ?>
                                        <tr>
                                            <td class="fw-600"><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['code_element']); ?></span></td>
                                            <td class="fw-600 text-dark"><?php echo htmlspecialchars($row['element_titre']); ?></td>
                                            <td class="text-center fw-bold text-danger"><?php echo $row['total_absences']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="card-glass p-4 animate-fade-in-up" style="animation-delay: 0.2s;">
            <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                <i class="fas fa-user-slash text-danger"></i>
                Étudiants les plus absents (Top 10)
            </h5>
            
            <div class="table-responsive">
                <table class="table table-custom table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Nom complet</th>
                            <th>Classe</th>
                            <th class="text-center">Total Absences</th>
                            <th class="text-center">Justifiées</th>
                            <th class="text-center">Non justifiées</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topAbsentStudents)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Aucun étudiant dans la liste.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topAbsentStudents as $student): ?>
                                <tr>
                                    <td>
                                        <div class="fw-600 text-dark"><?php echo htmlspecialchars($student['prenom_fr'] . ' ' . $student['nom_fr']); ?></div>
                                    </td>
                                    <td class="fw-600 text-secondary"><?php echo htmlspecialchars($student['classe']); ?></td>
                                    <td class="text-center fw-bold text-danger"><?php echo $student['total_absences']; ?></td>
                                    <td class="text-center text-success fw-bold"><?php echo $student['justified_absences'] ?? 0; ?></td>
                                    <td class="text-center text-dark fw-bold"><?php echo $student['total_absences'] - ($student['justified_absences'] ?? 0); ?></td>
                                    <td>
                                        <a href="list_students.php?filter_classe=<?php echo urlencode($student['classe']); ?>&search=<?php echo urlencode($student['nom_fr']); ?>" class="btn btn-sm btn-light border">
                                            <i class="fas fa-eye me-1 text-primary"></i> Voir Fiche
                                        </a>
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
</body>
</html>