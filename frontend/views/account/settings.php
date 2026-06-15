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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $nom_complet = trim($_POST['nom_complet'] ?? '');
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    try {
        $stmt = $pdo->prepare('SELECT password FROM utilisateurs WHERE id = ?');
        $stmt->execute([$currentUser['id']]);
        $storedHash = $stmt->fetchColumn();

        if (!password_verify($oldPassword, $storedHash)) {
            $error = 'Le mot de passe actuel saisi est incorrect.';
        } else {

            $stmt = $pdo->prepare('UPDATE utilisateurs SET email = ?, nom_complet = ? WHERE id = ?');
            $stmt->execute([$email ?: null, $nom_complet ?: null, $currentUser['id']]);

            $_SESSION['user_email'] = $email;
            $_SESSION['user_nom_complet'] = $nom_complet;
            $currentUser = getCurrentUser();

            $success = 'Coordonnées mises à jour avec succès !';

            if (!empty($newPassword)) {
                if (strlen($newPassword) < 6) {
                    $error = 'Le nouveau mot de passe doit faire au moins 6 caractères.';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'La confirmation du nouveau mot de passe ne correspond pas.';
                } else {
                    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare('UPDATE utilisateurs SET password = ? WHERE id = ?');
                    $stmt->execute([$newHash, $currentUser['id']]);
                    $success = 'Coordonnées et mot de passe mis à jour avec succès !';
                }
            }
        }
    } catch (PDOException $e) {
        $error = 'Erreur lors de la mise à jour : ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres Compte - Gestion des Absences</title>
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
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i> Mon Profil</a></li>
                            <li><a class="dropdown-item active" href="settings.php"><i class="fas fa-cog me-2"></i> Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container px-4 py-5" style="max-width: 800px;">
        <div class="mb-4">
            <h1 class="fw-800 text-primary mb-1">Paramètres du Compte</h1>
            <p class="text-muted mb-0">Modifiez vos informations personnelles et mettez à jour votre mot de passe d'accès.</p>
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

        <div class="card-glass p-5 animate-fade-in-up">
            <form method="POST" action="settings.php">
                <h5 class="fw-700 text-dark mb-4 border-bottom border-light pb-2">Informations Générales</h5>
                <div class="row g-3 mb-5">
                    <div class="col-md-6">
                        <label class="form-label fw-600 text-dark">Nom Complet</label>
                        <input type="text" name="nom_complet" class="form-control" value="<?php echo htmlspecialchars($currentUser['nom_complet'] ?? ''); ?>" placeholder="Ex: Jean Dupont">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600 text-dark">Adresse Email de secours</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" placeholder="nom@exemple.com">
                    </div>
                </div>

                <h5 class="fw-700 text-dark mb-4 border-bottom border-light pb-2">Sécurité & Mot de Passe</h5>
                <div class="row g-3 mb-5">
                    <div class="col-12">
                        <label class="form-label fw-600 text-dark">Nouveau mot de passe <span class="text-muted small fw-normal">(laisser vide pour ne pas changer)</span></label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min 6 caractères">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600 text-dark">Confirmer le nouveau mot de passe</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Saisir à nouveau">
                    </div>
                </div>

                <h5 class="fw-700 text-dark mb-4 border-bottom border-light pb-2">Confirmation Requise</h5>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-600 text-dark">Saisir le mot de passe actuel <span class="text-danger">*</span></label>
                        <input type="password" name="old_password" class="form-control" required placeholder="Mot de passe actuel pour valider">
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-3 mt-5">
                    <a href="<?php echo $homeLink; ?>" class="btn btn-light rounded-3 px-4">Annuler</a>
                    <button type="submit" class="btn btn-premium px-4" style="background: <?php echo $gradientVar; ?>">Enregistrer Modifications</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
</body>
</html>