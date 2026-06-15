<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

isLoggedIn();
isSessionExpired();

$currentUser = getCurrentUser();

$role = $currentUser['role'];
$roleClass = 'role-admin';
$navbarBg = 'bg-admin';
$homeLink = '../admin/dashboard.php';

if ($role === 'Enseignant') {
    $roleClass = 'role-enseignant';
    $navbarBg = 'bg-prof';
    $homeLink = '../enseignant/home.php';
    $gradientVar = 'var(--prof-gradient)';
} elseif ($role === 'Etudiant') {
    $roleClass = 'role-etudiant';
    $navbarBg = 'bg-etu';
    $homeLink = '../etudiant/home.php';
    $gradientVar = 'var(--etu-gradient)';
} else {
    $gradientVar = 'var(--admin-gradient)';
}

$profileDetails = [];
$linkedInfoFound = false;

try {
    if ($role === 'Enseignant') {
        $stmt = $pdo->prepare('SELECT * FROM enseignants WHERE utilisateur_id = ?');
        $stmt->execute([$currentUser['id']]);
        $profileDetails = $stmt->fetch();
        if ($profileDetails) {
            $linkedInfoFound = true;
        }
    } elseif ($role === 'Etudiant') {
        $stmt = $pdo->prepare('SELECT * FROM etudiants WHERE utilisateur_id = ? AND deleted_at IS NULL');
        $stmt->execute([$currentUser['id']]);
        $profileDetails = $stmt->fetch();
        if ($profileDetails) {
            $linkedInfoFound = true;
        }
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Gestion des Absences</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="<?php echo $roleClass; ?>">
    
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top <?php echo $navbarBg; ?>">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="<?php echo $homeLink; ?>">
                <i class="fas fa-graduation-cap"></i> Gestion Absences
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $homeLink; ?>">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                    </li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle bg-white bg-opacity-10 rounded px-3" href="#" id="userMenu" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($currentUser['login']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user me-2"></i> Mon Profil</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i> Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container px-4 py-5" style="max-width: 900px;">
        <div class="mb-4">
            <h1 class="fw-800 text-primary mb-1">Mon Profil Personnel</h1>
            <p class="text-muted mb-0">Consultez les informations de votre compte d'accès et vos coordonnées.</p>
        </div>

        <div class="row g-4 animate-fade-in-up">
            
            <div class="col-md-5">
                <div class="card-glass p-4 text-center h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="avatar-circle bg-light border text-muted d-flex align-items-center justify-content-center fw-bold mx-auto mb-3" style="width: 80px; height: 80px; border-radius: 50%; font-size: 2rem;">
                            <?php echo strtoupper(substr($currentUser['login'], 0, 1)); ?>
                        </div>
                        <h4 class="fw-700 text-dark mb-1"><?php echo htmlspecialchars($currentUser['nom_complet'] ?: $currentUser['login']); ?></h4>
                        <span class="badge-custom badge-custom-success mb-3"><?php echo htmlspecialchars($currentUser['role']); ?></span>
                        
                        <div class="text-start mt-4">
                            <div class="mb-3">
                                <label class="text-muted small fw-600 d-block">Identifiant de connexion</label>
                                <span class="fw-600 text-dark"><?php echo htmlspecialchars($currentUser['login']); ?></span>
                            </div>
                            <div class="mb-3">
                                <label class="text-muted small fw-600 d-block">Adresse Email de secours</label>
                                <span class="fw-600 text-dark"><?php echo htmlspecialchars($currentUser['email'] ?: 'Non spécifiée'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <a href="settings.php" class="btn btn-premium w-100 py-3 mt-4" style="background: <?php echo $gradientVar; ?>">
                        <i class="fas fa-user-cog me-2"></i> Paramètres Compte
                    </a>
                </div>
            </div>

            
            <div class="col-md-7">
                <div class="card-glass p-4 h-100">
                    <h5 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2">
                        <i class="fas fa-file-invoice text-primary"></i>
                        Dossier Académique & Inscription
                    </h5>

                    <?php if (!$linkedInfoFound): ?>
                        <div class="alert alert-info border-0 rounded-4 p-4 text-center">
                            <i class="fas fa-info-circle fs-3 text-primary mb-3"></i>
                            <h6 class="fw-700 text-dark">Pas de dossier académique lié</h6>
                            <p class="small text-muted mb-0">Votre compte d'accès ne requiert pas de dossier d'inscription additionnel, ou le lien n'a pas encore été configuré par l'administration.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive bg-white rounded-4 border-0">
                            <table class="table table-borderless align-middle mb-0" style="font-size: 0.95rem;">
                                <tbody>
                                    <?php if ($role === 'Etudiant'): ?>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Prénom & Nom (FR)</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['prenom_fr'] . ' ' . $profileDetails['nom_fr']); ?></td>
                                        </tr>
                                        <?php if ($profileDetails['nom_ar']): ?>
                                            <tr class="border-bottom border-light">
                                                <td class="text-muted py-3 ps-3">Nom complet (AR)</td>
                                                <td class="fw-600 py-3 pe-3 text-end text-end-ar"><?php echo htmlspecialchars($profileDetails['prenom_ar'] . ' ' . $profileDetails['nom_ar']); ?></td>
                                            </tr>
                                        <?php endif; ?>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Code National MASSAR</td>
                                            <td class="fw-600 py-3 pe-3 text-end text-secondary"><?php echo htmlspecialchars($profileDetails['massar_id']); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">CIN</td>
                                            <td class="fw-600 py-3 pe-3 text-end text-secondary"><?php echo htmlspecialchars($profileDetails['cin']); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Filière d'affectation</td>
                                            <td class="fw-600 py-3 pe-3 text-end text-primary"><?php echo htmlspecialchars($profileDetails['filiere'] ?: 'Non affecté'); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Classe d'études</td>
                                            <td class="fw-600 py-3 pe-3 text-end text-primary"><?php echo htmlspecialchars($profileDetails['classe'] ?: 'Non affecté'); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Email Académique</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['email']); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Téléphone Contact</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['telephone']); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted py-3 ps-3">Adresse de contact</td>
                                            <td class="fw-600 py-3 pe-3 text-end small"><?php echo htmlspecialchars($profileDetails['adresse_contact'] ?: 'Non spécifiée'); ?></td>
                                        </tr>
                                    <?php elseif ($role === 'Enseignant'): ?>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Nom de l'enseignant</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['prenom'] . ' ' . $profileDetails['nom']); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Spécialité / Discipline</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['specialite'] ?: 'Non spécifiée'); ?></td>
                                        </tr>
                                        <tr class="border-bottom border-light">
                                            <td class="text-muted py-3 ps-3">Téléphone portable</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['telephone'] ?: 'Non renseigné'); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted py-3 ps-3">Bureau / Localisation</td>
                                            <td class="fw-600 py-3 pe-3 text-end"><?php echo htmlspecialchars($profileDetails['bureau'] ?: 'Non renseigné'); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
</body>
</html>