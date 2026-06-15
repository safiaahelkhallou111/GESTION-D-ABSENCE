<?php

session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

requireRole('Administrateur');

isSessionExpired();

$currentUser = getCurrentUser();

try {

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM utilisateurs');
    $countUsers = $stmt->fetch()['total'];

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM etudiants WHERE deleted_at IS NULL');
    $countStudents = $stmt->fetch()['total'];

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM absences WHERE etat != "annulee"');
    $countAbsences = $stmt->fetch()['total'];

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM absences WHERE etat = "justifiee"');
    $countJustified = $stmt->fetch()['total'];
} catch (Exception $e) {

    $countUsers = 0;
    $countStudents = 0;
    $countAbsences = 0;
    $countJustified = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Admin - Gestion des Absences</title>
    
    
    <link href="https:
    
    
    <link rel="stylesheet" href="https:
    
    
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="role-admin">
    
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top bg-admin">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2 align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-chart-line"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="absences.php">
                            <i class="fas fa-calendar-times"></i> Absences
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i> Utilisateurs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="etudiants.php">
                            <i class="fas fa-user-graduate"></i> Étudiants
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="structure/index.php">
                            <i class="fas fa-book"></i> Structure Pédag.
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logs.php">
                            <i class="fas fa-history"></i> Logs
                        </a>
                    </li>
                    
                    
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
        
        
        <div class="welcome-banner animate-fade-in-up">
            <h1 class="fw-800 text-primary mb-2">
                <i class="fas fa-chart-line me-2"></i>
                Bienvenue, <?php echo htmlspecialchars($currentUser['login']); ?>
            </h1>
            <p class="text-muted mb-0">Vous êtes connecté en tant qu'Administrateur. Gérez le système et visualisez l'assiduité globale.</p>
        </div>
        
        
        <div class="row g-4 mb-5 animate-fade-in-up" style="animation-delay: 0.1s;">
            <div class="col-xl-3 col-sm-6">
                <div class="card-glass stat-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-number"><?php echo $countUsers; ?></div>
                            <div class="stat-label">Comptes Utilisateurs</div>
                        </div>
                        <div class="stat-icon-wrapper">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-sm-6">
                <div class="card-glass stat-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-number"><?php echo $countStudents; ?></div>
                            <div class="stat-label">Étudiants Actifs</div>
                        </div>
                        <div class="stat-icon-wrapper">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-sm-6">
                <div class="card-glass stat-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-number"><?php echo $countAbsences; ?></div>
                            <div class="stat-label">Absences Enregistrées</div>
                        </div>
                        <div class="stat-icon-wrapper">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-sm-6">
                <div class="card-glass stat-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-number"><?php echo $countJustified; ?></div>
                            <div class="stat-label">Absences Justifiées</div>
                        </div>
                        <div class="stat-icon-wrapper">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        
        <div class="row g-4 animate-fade-in-up" style="animation-delay: 0.2s;">
            
            <div class="col-lg-6">
                <div class="card-glass h-100 p-4">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-bolt text-warning"></i>
                        Actions Rapides
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <a href="users.php?action=add" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-user-plus text-primary fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Créer Utilisateur</span>
                            </a>
                        </div>
                        <div class="col-sm-4">
                            <a href="etudiants.php?action=add" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-user-graduate text-success fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Ajouter Étudiant</span>
                            </a>
                        </div>
                        <div class="col-sm-4">
                            <a href="absences.php" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-calendar-times text-warning fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Gérer Absences</span>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="structure/index.php" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-cubes text-info fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Structure Pédag.</span>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="logs.php" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-shield-alt text-danger fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Logs de Sécurité</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            
            <div class="col-lg-6">
                <div class="card-glass h-100 p-4">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-info-circle text-primary"></i>
                        Informations Système
                    </h5>
                    
                    <div class="table-responsive bg-white rounded-4 border-0">
                        <table class="table table-borderless align-middle mb-0" style="font-size: 0.95rem;">
                            <tbody>
                                <tr class="border-bottom border-light">
                                    <td class="text-muted py-3 ps-3">Utilisateur Actuel</td>
                                    <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($currentUser['login']); ?></td>
                                </tr>
                                <tr class="border-bottom border-light">
                                    <td class="text-muted py-3 ps-3">Rôle Assigné</td>
                                    <td class="py-3 pe-3 text-end">
                                        <span class="badge-custom badge-custom-success">
                                            <i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($currentUser['role']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr class="border-bottom border-light">
                                    <td class="text-muted py-3 ps-3">Système d'Exploitation</td>
                                    <td class="fw-600 py-3 pe-3 text-end"><?php echo php_uname('s'); ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-3 ps-3">Version de PHP</td>
                                    <td class="fw-600 py-3 pe-3 text-end">
                                        <span class="badge-custom badge-custom-info">
                                            PHP <?php echo phpversion(); ?>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    
    
    <script src="https:
    <script src="../assets/js/main.js"></script>
</body>
</html>