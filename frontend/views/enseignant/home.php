<?php
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

requireRole('Enseignant');
isSessionExpired();

$currentUser = getCurrentUser();

$teacherId = null;
$teacherName = $currentUser['login'];
$countAbsences = 0;

try {
    $stmt = $pdo->prepare('SELECT id, nom, prenom FROM enseignants WHERE utilisateur_id = ?');
    $stmt->execute([$currentUser['id']]);
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        $teacherId = $teacher['id'];
        $teacherName = $teacher['prenom'] . ' ' . $teacher['nom'];

        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM absences WHERE enseignant_id = ?');
        $stmt->execute([$teacherId]);
        $countAbsences = $stmt->fetch()['total'];
    }
} catch (Exception $e) {

}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Enseignant - Gestion des Absences</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="role-enseignant">
    
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top bg-prof">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="home.php">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item">
                        <a class="nav-link active" href="home.php">
                            <i class="fas fa-chalkboard"></i> Accueil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="absence.php">
                            <i class="fas fa-calendar-times"></i> Saisir Absences
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="list_students.php">
                            <i class="fas fa-list"></i> Mes Étudiants
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="statistics.php">
                            <i class="fas fa-chart-bar"></i> Statistiques
                        </a>
                    </li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle bg-white bg-opacity-10 rounded px-3" href="#" id="userMenu" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($teacherName); ?>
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
                <i class="fas fa-chalkboard-teacher me-2"></i> Bonjour, M. <?php echo htmlspecialchars($teacherName); ?>
            </h1>
            <p class="text-muted mb-0">Espace Enseignant. Saisissez les feuilles de présence et consultez les statistiques d'assiduité de vos classes.</p>
        </div>
        
        
        <div class="row g-4 mb-5 animate-fade-in-up" style="animation-delay: 0.1s;">
            <div class="col-md-4">
                <div class="card-glass stat-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-number"><?php echo $countAbsences; ?></div>
                            <div class="stat-label">Absences Enregistrées par Vous</div>
                        </div>
                        <div class="stat-icon-wrapper">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card-glass h-100 p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-700 text-dark mb-1">Rappel d'Assiduité</h5>
                        <p class="text-muted small mb-0">Remplir les feuilles d'absence à chaque séance garantit la bonne transmission des rapports pédagogiques aux parents et à l'administration.</p>
                    </div>
                    <a href="absence.php" class="btn btn-premium px-4 text-nowrap" style="background: var(--prof-gradient);">
                        <i class="fas fa-plus me-2"></i> Faire l'Appel
                    </a>
                </div>
            </div>
        </div>
        
        
        <div class="row g-4 animate-fade-in-up" style="animation-delay: 0.2s;">
            <div class="col-lg-6">
                <div class="card-glass p-4 h-100">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-bolt text-warning"></i> Actions Académiques
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <a href="absence.php" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-calendar-plus text-info fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Saisir absences</span>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="list_students.php" class="d-flex flex-column align-items-center justify-content-center p-4 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow text-center h-100 transition">
                                <i class="fas fa-users text-primary fs-3 mb-2"></i>
                                <span class="fw-600 text-dark small">Mes Étudiants</span>
                            </a>
                        </div>
                        <div class="col-12">
                            <a href="statistics.php" class="d-flex align-items-center justify-content-between p-3 border border-light rounded-4 text-decoration-none bg-white bg-opacity-50 hover-shadow transition">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="fas fa-chart-line text-success fs-4"></i>
                                    <div class="text-start">
                                        <div class="fw-600 text-dark small">Taux d'assiduité et rapports</div>
                                        <div class="text-muted small" style="font-size: 0.75rem;">Consulter l'historique global des absences.</div>
                                    </div>
                                </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card-glass p-4 h-100">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-info-circle text-primary"></i> Guide d'Utilisation
                    </h5>
                    <p class="small text-muted">Afin de saisir des absences :</p>
                    <ol class="small text-muted ps-3">
                        <li class="mb-2">Sélectionnez la classe, puis le module et l'élément concerné.</li>
                        <li class="mb-2">Indiquez la date, l'heure et le type de séance (Cours, TD, TP).</li>
                        <li class="mb-2">Cochez les étudiants absents et validez.</li>
                    </ol>
                    <div class="alert alert-info border-0 rounded-4 mt-3 small mb-0">
                        <i class="fas fa-bell me-2"></i> Les modifications d'absences saisies par erreur doivent être signalées à la scolarité / administration.
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    
    <script src="https:
    <script src="../assets/js/main.js"></script>
</body>
</html>