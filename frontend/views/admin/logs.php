<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

requireRole('Administrateur');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';

$filterAction = $_GET['filter_action'] ?? '';
$filterStatus = $_GET['filter_status'] ?? '';
$searchText = $_GET['search'] ?? '';

try {
    $sql = 'SELECT l.*, l.date_heure as date_connexion, u.nom_complet FROM logs_connexions l LEFT JOIN utilisateurs u ON l.utilisateur_id = u.id WHERE 1=1';
    $params = [];
    
    if (!empty($filterAction)) {
        $sql .= ' AND l.type_action = ?';
        $params[] = $filterAction;
    }
    
    if (!empty($filterStatus)) {
        $sql .= ' AND l.statut = ?';
        $params[] = $filterStatus;
    }
    
    if (!empty($searchText)) {
        $search = '%' . $searchText . '%';
        $sql .= ' AND (l.login LIKE ? OR l.adresse_ip LIKE ? OR l.message_erreur LIKE ?)';
        $params = array_merge($params, [$search, $search, $search]);
    }
    
    $sql .= ' ORDER BY l.date_heure DESC LIMIT 250';
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    $logs = [];
    $error = 'Erreur lors du chargement des logs: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs de Connexions - Admin</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                    <li class="nav-item"><a class="nav-link" href="etudiants.php"><i class="fas fa-user-graduate"></i> Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="structure/index.php"><i class="fas fa-book"></i> Structure Pédag.</a></li>
                    <li class="nav-item"><a class="nav-link active" href="logs.php"><i class="fas fa-history"></i> Logs</a></li>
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
            <h1 class="fw-800 text-primary mb-1">Logs de Connexions & Activités</h1>
            <p class="text-muted mb-0">Tracez l'historique complet des tentatives de connexion et d'actions de sécurité.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-exclamation-circle fs-5"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        
        <div class="card-glass p-4 mb-4 animate-fade-in-up">
            <form method="GET" action="logs.php" class="row g-3">
                <div class="col-md-4 col-sm-6">
                    <label class="form-label text-muted small fw-600">Recherche textuelle</label>
                    <input type="text" name="search" class="form-control" placeholder="Rechercher par login, IP, erreur..." value="<?php echo htmlspecialchars($searchText); ?>">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label text-muted small fw-600">Filtrer par Action</label>
                    <select name="filter_action" class="form-select">
                        <option value="">Toutes les actions</option>
                        <option value="login" <?php echo $filterAction === 'login' ? 'selected' : ''; ?>>Connexion (Login)</option>
                        <option value="logout" <?php echo $filterAction === 'logout' ? 'selected' : ''; ?>>Déconnexion</option>
                        <option value="failed_login" <?php echo $filterAction === 'failed_login' ? 'selected' : ''; ?>>Échec de connexion</option>
                        <option value="locked" <?php echo $filterAction === 'locked' ? 'selected' : ''; ?>>Compte verrouillé</option>
                        <option value="disabled" <?php echo $filterAction === 'disabled' ? 'selected' : ''; ?>>Compte désactivé</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label text-muted small fw-600">Statut du Log</label>
                    <select name="filter_status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="success" <?php echo $filterStatus === 'success' ? 'selected' : ''; ?>>Succès</option>
                        <option value="failed" <?php echo $filterStatus === 'failed' ? 'selected' : ''; ?>>Échec</option>
                        <option value="locked" <?php echo $filterStatus === 'locked' ? 'selected' : ''; ?>>Verrouillé</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-premium w-100 py-3" style="background: var(--admin-gradient);">
                        <i class="fas fa-filter"></i> Filtrer
                    </button>
                </div>
            </form>
        </div>

        
        <div class="card-glass p-4 animate-fade-in-up">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3 mb-4">
                <h5 class="fw-700 text-dark mb-0">Trace Auditive (Limite: 250)</h5>
                <div class="input-group" style="max-width: 320px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" placeholder="Filtrer en direct..." data-table-search="logsTable">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom table-striped align-middle" id="logsTable">
                    <thead>
                        <tr>
                            <th>Horodatage</th>
                            <th>Identifiant saisi</th>
                            <th>Rôle choisi</th>
                            <th>Adresse IP</th>
                            <th>Type Action</th>
                            <th>Statut</th>
                            <th>Détails Erreur</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Aucun log enregistré ne correspond.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $l): ?>
                                <tr>
                                    <td class="small text-muted"><?php echo htmlspecialchars($l['date_connexion']); ?></td>
                                    <td>
                                        <div class="fw-600 text-dark"><?php echo htmlspecialchars($l['login']); ?></div>
                                        <?php if ($l['nom_complet']): ?>
                                            <div class="text-muted small"><?php echo htmlspecialchars($l['nom_complet']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-600 text-secondary"><?php echo htmlspecialchars($l['role'] ?: 'Non spécifié'); ?></td>
                                    <td class="small fw-600"><?php echo htmlspecialchars($l['adresse_ip']); ?></td>
                                    <td>
                                        <?php 
                                            $actionBadge = 'badge-custom-info';
                                            if ($l['type_action'] === 'failed_login') $actionBadge = 'badge-custom-danger';
                                            if ($l['type_action'] === 'locked' || $l['type_action'] === 'disabled') $actionBadge = 'badge-custom-warning';
                                            if ($l['type_action'] === 'logout') $actionBadge = 'badge-custom-info';
                                        ?>
                                        <span class="badge-custom <?php echo $actionBadge; ?>">
                                            <?php echo htmlspecialchars($l['type_action']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($l['statut'] === 'success'): ?>
                                            <span class="badge-custom badge-custom-success"><i class="fas fa-check-circle"></i> Succès</span>
                                        <?php elseif ($l['statut'] === 'locked'): ?>
                                            <span class="badge-custom badge-custom-danger"><i class="fas fa-lock"></i> Verrouillé</span>
                                        <?php else: ?>
                                            <span class="badge-custom badge-custom-danger"><i class="fas fa-times-circle"></i> Échec</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($l['message_erreur'] ?: '-'); ?></td>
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