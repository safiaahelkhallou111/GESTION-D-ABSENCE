<?php
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/AbsenceManager.php';

requireRole('Etudiant');
isSessionExpired();

$currentUser = getCurrentUser();
$absenceManager = new AbsenceManager($pdo);

$studentId = null;
$studentName = $currentUser['login'];
$studentClass = 'Non affecté';
$studentFiliere = 'Non affecté';
$countAbsences = 0;
$countJustified = 0;
$warnings = [];

try {
    $stmt = $pdo->prepare('SELECT id, nom_fr, prenom_fr, classe, filiere FROM etudiants WHERE utilisateur_id = ? AND deleted_at IS NULL');
    $stmt->execute([$currentUser['id']]);
    $student = $stmt->fetch();
    
    if ($student) {
        $studentId = $student['id'];
        $studentName = $student['prenom_fr'] . ' ' . $student['nom_fr'];
        $studentClass = $student['classe'] ?: 'Non affecté';
        $studentFiliere = $student['filiere'] ?: 'Non affecté';

        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM absences WHERE etudiant_id = ? AND etat != "annulee"');
        $stmt->execute([$studentId]);
        $countAbsences = $stmt->fetch()['total'];

        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM absences WHERE etudiant_id = ? AND etat = "justifiee"');
        $stmt->execute([$studentId]);
        $countJustified = $stmt->fetch()['total'];

        $warnings = $absenceManager->getWarnings($studentId);
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace - Gestion des Absences</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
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
    
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top bg-etu">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="home.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2 align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="home.php">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="absences.php">
                            <i class="fas fa-calendar-times"></i> Mes Absences
                        </a>
                    </li>
                    
                    
                    <?php include __DIR__ . '/../includes/notifications_widget.php'; ?>

                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle bg-white bg-opacity-10 rounded px-3" href="#" id="userMenu" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($studentName); ?>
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
        
        
        <div class="welcome-banner animate-fade-in-up">
            <h1 class="fw-800 text-primary mb-2">
                <i class="fas fa-user-graduate me-2"></i> Espace Étudiant : <?php echo htmlspecialchars($studentName); ?>
            </h1>
            <p class="text-muted mb-0">Consultez vos relevés d'absences, justifiez vos retards auprès de l'administration et suivez votre assiduité globale.</p>
        </div>
        
        <?php if (!$studentId): ?>
            <div class="alert alert-warning border-0 rounded-4 shadow-sm p-4 animate-fade-in-up">
                <h5 class="fw-700 text-dark"><i class="fas fa-exclamation-triangle me-2 text-warning"></i> Dossier académique manquant</h5>
                <p class="mb-0">Votre compte d'utilisateur n'est pas encore relié à un dossier d'inscription étudiant en base de données. Veuillez contacter l'administration de l'établissement pour faire le lien.</p>
            </div>
        <?php else: ?>

            
            <?php if (!empty($warnings)): ?>
                <div class="alert alert-warning border-0 shadow-sm rounded-4 py-3 px-4 d-flex align-items-start gap-3 mb-4 animate-fade-in-up" style="background-color: #fffbeb; border-left: 5px solid #d97706 !important;">
                    <i class="fas fa-exclamation-triangle fs-3 text-warning mt-1"></i>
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

            
            <div class="row g-4 mb-5 animate-fade-in-up" style="animation-delay: 0.1s;">
                <div class="col-xl-3 col-sm-6">
                    <div class="card-glass stat-card p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-number text-danger"><?php echo $countAbsences; ?></div>
                                <div class="stat-label">Absences Signalées</div>
                            </div>
                            <div class="stat-icon-wrapper text-danger">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-sm-6">
                    <div class="card-glass stat-card p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-number text-success"><?php echo $countJustified; ?></div>
                                <div class="stat-label">Absences Justifiées</div>
                            </div>
                            <div class="stat-icon-wrapper text-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-sm-6">
                    <div class="card-glass stat-card p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-number text-warning"><?php echo $countAbsences - $countJustified; ?></div>
                                <div class="stat-label">Non Justifiées</div>
                            </div>
                            <div class="stat-icon-wrapper text-warning">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-sm-6">
                    <div class="card-glass stat-card p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <?php 
                                $totalEstimated = 20; 
                                $unjustified = $countAbsences - $countJustified;
                                $assiduite = 100 - (($totalEstimated > 0 && $unjustified > 0) ? (($unjustified / $totalEstimated) * 100) : 0);
                                $assiduite = max(0, min(100, $assiduite));
                            ?>
                            <div>
                                <div class="stat-number text-info"><?php echo round($assiduite); ?>%</div>
                                <div class="stat-label">Taux de Présence Est.</div>
                            </div>
                            <div class="stat-icon-wrapper text-info">
                                <i class="fas fa-chart-line"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            
            <div class="row g-4 animate-fade-in-up" style="animation-delay: 0.2s;">
                
                <div class="col-lg-6">
                    <div class="card-glass p-4 h-100">
                        <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                            <i class="fas fa-id-card text-primary"></i> Votre Profil Inscription
                        </h5>
                        <div class="table-responsive bg-white rounded-4 border-0">
                            <table class="table table-borderless align-middle mb-0" style="font-size: 0.95rem;">
                                <tbody>
                                    <tr class="border-bottom border-light">
                                        <td class="text-muted py-3 ps-3">Filière d'études</td>
                                        <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($studentFiliere); ?></td>
                                    </tr>
                                    <tr class="border-bottom border-light">
                                        <td class="text-muted py-3 ps-3">Classe Actuelle</td>
                                        <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($studentClass); ?></td>
                                    </tr>
                                    <tr class="border-bottom border-light">
                                        <td class="text-muted py-3 ps-3">Statut Dossier</td>
                                        <td class="py-3 pe-3 text-end">
                                            <span class="badge-custom badge-custom-success">
                                                <i class="fas fa-check"></i> Actif
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                
                <div class="col-lg-6">
                    <div class="card-glass p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="fw-700 text-dark mb-3 d-flex align-items-center gap-2">
                                <i class="fas fa-bell text-warning"></i> Rappel de Justification
                            </h5>
                            <p class="small text-muted mb-3">En cas d'absence injustifiée, vous disposez d'un délai de <strong>48 heures</strong> pour déposer un justificatif médical ou administratif auprès du coordinateur ou de l'administration.</p>
                            <div class="alert alert-info border-0 rounded-4 small mb-0">
                                <i class="fas fa-info-circle me-2"></i> L'administration étudie les pièces justificatives avant de valider l'effacement ou le changement d'état.
                            </div>
                        </div>
                        <a href="absences.php" class="btn btn-premium w-100 py-3 mt-4" style="background: var(--etu-gradient);">
                            <i class="fas fa-eye me-2"></i> Consulter l'historique complet
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
    
    <script src="https:
    <script src="../assets/js/main.js"></script>
</body>
</html>