<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

requireRole('Administrateur');
isSessionExpired();

$currentUser = getCurrentUser();
$error   = '';
$success = '';
$generatedPassword = null; 

function generateUniqueLogin(PDO $pdo, string $prenom, string $nom): string {

    $base = strtolower(
        preg_replace('/[^a-zA-Z0-9]/', '',
            iconv('UTF-8', 'ASCII
        )
    );
    $login = $base;
    $suffix = 1;
    while (true) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = ?');
        $stmt->execute([$login]);
        if ((int)$stmt->fetchColumn() === 0) break;
        $login = $base . $suffix++;
    }
    return $login;
}

function generatePassword(int $length = 12): string {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%&*';
    $password = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_from_person') {
        $personType = $_POST['person_type'] ?? ''; 
        $personId   = (int)($_POST['person_id'] ?? 0);

        if (!in_array($personType, ['etudiant', 'enseignant']) || $personId <= 0) {
            $error = 'Sélection invalide.';
        } else {
            try {

                if ($personType === 'etudiant') {
                    $stmt = $pdo->prepare('SELECT id, utilisateur_id, prenom_fr AS prenom, nom_fr AS nom, email FROM etudiants WHERE id = ? AND deleted_at IS NULL');
                    $role = 'Etudiant';
                } else {
                    $stmt = $pdo->prepare('SELECT id, utilisateur_id, prenom, nom, email FROM enseignants WHERE id = ? AND deleted_at IS NULL');
                    $role = 'Enseignant';
                }
                $stmt->execute([$personId]);
                $person = $stmt->fetch();

                if (!$person) {
                    $error = 'Personne introuvable ou supprimée.';
                } elseif (!empty($person['utilisateur_id'])) {
                    $error = 'Cette personne possède déjà un compte.';
                } else {

                    $login    = generateUniqueLogin($pdo, $person['prenom'], $person['nom']);
                    $plainPwd = generatePassword();
                    $hashedPwd= password_hash($plainPwd, PASSWORD_BCRYPT);

                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare(
                        'INSERT INTO utilisateurs (login, password, role, email, nom_complet, enabled)
                         VALUES (?, ?, ?, ?, ?, 1)'
                    );
                    $stmt->execute([
                        $login,
                        $hashedPwd,
                        $role,
                        $person['email'],
                        ($person['prenom'] . ' ' . $person['nom'])
                    ]);
                    $newUserId = (int)$pdo->lastInsertId();

                    $linkTable = ($personType === 'etudiant') ? 'etudiants' : 'enseignants';
                    $pdo->prepare("UPDATE $linkTable SET utilisateur_id = ? WHERE id = ?")->execute([$newUserId, $personId]);

                    $pdo->commit();

                    $generatedPassword = $plainPwd;
                    $success = "Compte <strong>$login</strong> créé avec succès pour " . htmlspecialchars($person['prenom'] . ' ' . $person['nom']) . '.';
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Erreur lors de la création du compte : ' . $e->getMessage();
            }
        }
    }

    elseif ($action === 'reset_password') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0 && $userId !== (int)$currentUser['id']) {
            $plainPwd  = generatePassword();
            $hashedPwd = password_hash($plainPwd, PASSWORD_BCRYPT);
            try {
                $pdo->prepare('UPDATE utilisateurs SET password = ?, remember_token = NULL WHERE id = ?')
                    ->execute([$hashedPwd, $userId]);
                $generatedPassword = $plainPwd;

                $stmt = $pdo->prepare('SELECT login FROM utilisateurs WHERE id = ?');
                $stmt->execute([$userId]);
                $uLogin = $stmt->fetchColumn();
                $success = "Mot de passe réinitialisé pour le compte <strong>$uLogin</strong>.";
            } catch (PDOException $e) {
                $error = 'Erreur lors de la réinitialisation.';
            }
        } else {
            $error = 'Action non autorisée.';
        }
    }

    elseif ($action === 'change_role') {
        $userId  = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? '';
        if ($userId > 0 && $userId !== (int)$currentUser['id'] && in_array($newRole, ['Administrateur', 'Enseignant', 'Etudiant'])) {
            try {
                $pdo->prepare('UPDATE utilisateurs SET role = ? WHERE id = ?')->execute([$newRole, $userId]);
                $success = "Rôle mis à jour avec succès.";
            } catch (PDOException $e) {
                $error = 'Erreur lors du changement de rôle.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $userId = (int)($_GET['id'] ?? 0);

    if ($userId > 0 && $userId !== (int)$currentUser['id']) {
        try {
            if ($action === 'toggle_enabled') {
                $pdo->prepare('UPDATE utilisateurs SET enabled = NOT enabled WHERE id = ?')->execute([$userId]);
                $success = 'Statut d\'activation modifié.';
            } elseif ($action === 'toggle_locked') {
                $pdo->prepare('UPDATE utilisateurs SET locked = NOT locked, tentatives_connexion = 0 WHERE id = ?')->execute([$userId]);
                $success = 'Statut de verrouillage modifié.';
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$userId]);
                $success = 'Compte supprimé.';
            }
        } catch (PDOException $e) {
            $error = 'Impossible de modifier ou supprimer (enregistrements liés).';
        }
    }
}

try {
    $stmt = $pdo->query(
        'SELECT u.id, u.login, u.role, u.enabled, u.locked, u.email, u.nom_complet,
                u.tentatives_connexion, u.derniere_connexion, u.created_at
         FROM utilisateurs u
         ORDER BY u.id DESC'
    );
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    $error = 'Erreur lors de la récupération des utilisateurs.';
}

try {
    $stmtE = $pdo->query(
        'SELECT id, CONCAT(prenom_fr, " ", nom_fr) AS nom_complet, email, niveau_actuel
         FROM etudiants
         WHERE utilisateur_id IS NULL AND deleted_at IS NULL
         ORDER BY nom_fr, prenom_fr'
    );
    $etudiantsSansCompte = $stmtE->fetchAll();
} catch (PDOException $e) {
    $etudiantsSansCompte = [];
}

try {
    $stmtP = $pdo->query(
        'SELECT id, CONCAT(prenom, " ", nom) AS nom_complet, email, specialite
         FROM enseignants
         WHERE utilisateur_id IS NULL AND deleted_at IS NULL
         ORDER BY nom, prenom'
    );
    $enseignantsSansCompte = $stmtP->fetchAll();
} catch (PDOException $e) {
    $enseignantsSansCompte = [];
}

$historyUser = null;
$historyLogs = [];
if (isset($_GET['history']) && (int)$_GET['history'] > 0) {
    $histId = (int)$_GET['history'];
    try {
        $stmt = $pdo->prepare('SELECT id, login, nom_complet, role FROM utilisateurs WHERE id = ?');
        $stmt->execute([$histId]);
        $historyUser = $stmt->fetch();

        $stmt2 = $pdo->prepare(
            'SELECT date_heure, type_action, adresse_ip, statut, message_erreur, pages_visitees, user_agent
             FROM logs_connexions
             WHERE utilisateur_id = ?
             ORDER BY date_heure DESC
             LIMIT 50'
        );
        $stmt2->execute([$histId]);
        $historyLogs = $stmt2->fetchAll();
    } catch (PDOException $e) {}
}

$totalUsers  = count($users);
$activeUsers = count(array_filter($users, fn($u) => $u['enabled']));
$lockedUsers = count(array_filter($users, fn($u) => $u['locked']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Comptes — Administration</title>
    <link href="https:
    <link rel="stylesheet" href="https:
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .pwd-reveal-box {
            background: linear-gradient(135deg, #1e3a5f 0%, #0d6efd 100%);
            border-radius: 14px;
            padding: 18px 22px;
            color: #fff;
        }
        .pwd-reveal-code {
            font-family: 'Courier New', monospace;
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: 3px;
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
            padding: 8px 16px;
            display: inline-block;
            margin-top: 6px;
            user-select: all;
        }
        .stat-badge {
            border-radius: 12px;
            padding: 18px 24px;
            text-align: center;
        }
        .stat-badge .stat-number { font-size: 2rem; font-weight: 800; }
        .stat-badge .stat-label  { font-size: 0.78rem; opacity: 0.85; }
        .person-search-row { cursor: pointer; transition: background 0.2s; }
        .person-search-row:hover { background: #f0f4ff; }
        .person-search-row.selected { background: #dbeafe; }
        .log-action-badge { font-size: 0.75rem; padding: 3px 10px; border-radius: 20px; }
        .no-account-badge { background: #fef3c7; color: #92400e; font-size: 0.72rem; padding: 2px 8px; border-radius: 10px; }
    </style>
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
                    <li class="nav-item"><a class="nav-link active" href="users.php"><i class="fas fa-users"></i> Comptes</a></li>
                    <li class="nav-item"><a class="nav-link" href="etudiants.php"><i class="fas fa-user-graduate"></i> Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="structure/index.php"><i class="fas fa-book"></i> Structure Pédag.</a></li>
                    <li class="nav-item"><a class="nav-link" href="logs.php"><i class="fas fa-history"></i> Logs</a></li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle bg-white bg-opacity-10 rounded px-3" href="#" id="userMenu" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($currentUser['login']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                            <li><a class="dropdown-item" href="../account/profile.php"><i class="fas fa-user me-2"></i> Mon Profil</a></li>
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
                <h1 class="fw-800 text-primary mb-1"><i class="fas fa-user-shield me-2"></i>Gestion des Comptes</h1>
                <p class="text-muted mb-0">Créez, modifiez, activez ou verrouillez les accès au portail académique.</p>
            </div>
            <button class="btn btn-premium d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createAccountModal">
                <i class="fas fa-user-plus"></i> Créer un Compte
            </button>
        </div>

        
        <?php if ($generatedPassword): ?>
        <div class="pwd-reveal-box mb-4 animate-fade-in d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div>
                <div class="fw-600 mb-1 opacity-90"><i class="fas fa-key me-2"></i>Mot de passe généré — notez-le maintenant, il ne sera plus affiché</div>
                <div class="pwd-reveal-code" id="generatedPwd"><?php echo htmlspecialchars($generatedPassword); ?></div>
            </div>
            <button class="btn btn-light btn-sm rounded-pill px-4" onclick="copyPassword()">
                <i class="fas fa-copy me-1"></i> Copier
            </button>
        </div>
        <?php endif; ?>

        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-exclamation-circle fs-5"></i>
                <div><?php echo $error; ?></div>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in">
                <i class="fas fa-check-circle fs-5"></i>
                <div><?php echo $success; ?></div>
            </div>
        <?php endif; ?>

        
        <div class="row g-4 mb-5 animate-fade-in-up">
            <div class="col-6 col-md-3">
                <div class="card-glass stat-badge">
                    <div class="stat-number text-primary"><?php echo $totalUsers; ?></div>
                    <div class="stat-label text-muted">Comptes totaux</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass stat-badge">
                    <div class="stat-number text-success"><?php echo $activeUsers; ?></div>
                    <div class="stat-label text-muted">Comptes actifs</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass stat-badge">
                    <div class="stat-number text-danger"><?php echo $lockedUsers; ?></div>
                    <div class="stat-label text-muted">Comptes verrouillés</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-glass stat-badge">
                    <div class="stat-number text-warning"><?php echo count($etudiantsSansCompte) + count($enseignantsSansCompte); ?></div>
                    <div class="stat-label text-muted">Personnes sans compte</div>
                </div>
            </div>
        </div>

        
        <?php if ($historyUser): ?>
        <div class="card-glass p-4 mb-4 animate-fade-in-up">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-700 mb-0">
                    <i class="fas fa-history text-primary me-2"></i>
                    Historique de connexion — <?php echo htmlspecialchars($historyUser['login']); ?>
                    <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($historyUser['role']); ?></span>
                </h5>
                <a href="users.php" class="btn btn-sm btn-light rounded-pill"><i class="fas fa-times me-1"></i>Fermer</a>
            </div>
            <?php if (empty($historyLogs)): ?>
                <p class="text-muted">Aucun historique de connexion.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Date / Heure</th>
                            <th>Action</th>
                            <th>Statut</th>
                            <th>IP</th>
                            <th>Pages visitées</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historyLogs as $log): ?>
                        <tr>
                            <td class="text-muted small"><?php echo htmlspecialchars($log['date_heure']); ?></td>
                            <td>
                                <?php
                                $actionLabels = [
                                    'login'        => ['Connexion',        'bg-success'],
                                    'logout'       => ['Déconnexion',      'bg-secondary'],
                                    'failed_login' => ['Échec connexion',  'bg-danger'],
                                    'locked'       => ['Compte verrouillé','bg-danger'],
                                    'disabled'     => ['Compte désactivé', 'bg-warning text-dark'],
                                    'page_visit'   => ['Visite page',      'bg-info'],
                                ];
                                $lbl = $actionLabels[$log['type_action']] ?? [$log['type_action'], 'bg-secondary'];
                                ?>
                                <span class="badge log-action-badge <?php echo $lbl[1]; ?>"><?php echo $lbl[0]; ?></span>
                            </td>
                            <td>
                                <?php if ($log['statut'] === 'success'): ?>
                                    <span class="text-success small"><i class="fas fa-check"></i></span>
                                <?php else: ?>
                                    <span class="text-danger small"><i class="fas fa-times"></i></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?php echo htmlspecialchars($log['adresse_ip']); ?></td>
                            <td class="small">
                                <?php
                                $pages = json_decode($log['pages_visitees'] ?? '', true);
                                if (!empty($pages) && is_array($pages)):
                                    echo '<details><summary>' . count($pages) . ' page(s)</summary><ul class="mb-0 ps-3">';
                                    foreach (array_slice($pages, 0, 10) as $p) {
                                        echo '<li>' . htmlspecialchars($p['page'] ?? '') . '</li>';
                                    }
                                    echo '</ul></details>';
                                else:
                                    echo '<span class="text-muted">—</span>';
                                endif;
                                ?>
                            </td>
                            <td class="text-muted small"><?php echo htmlspecialchars($log['message_erreur'] ?? '—'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        
        <div class="card-glass p-4 animate-fade-in-up">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3 mb-4">
                <h5 class="fw-700 text-dark mb-0">Liste des Comptes</h5>
                <div class="d-flex gap-2 flex-wrap">
                    
                    <select class="form-select form-select-sm" id="roleFilter" style="max-width: 160px;">
                        <option value="">Tous les rôles</option>
                        <option value="Administrateur">Administrateur</option>
                        <option value="Enseignant">Enseignant</option>
                        <option value="Etudiant">Étudiant</option>
                    </select>
                    
                    <div class="input-group" style="max-width: 260px;">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" id="tableSearch" placeholder="Rechercher…">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom table-striped align-middle" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom / Email</th>
                            <th>Login</th>
                            <th>Rôle</th>
                            <th>Tentatives</th>
                            <th>Activation</th>
                            <th>Verrouillage</th>
                            <th>Dernière connexion</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (empty($users)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Aucun utilisateur trouvé.</td></tr>
                        <?php else: ?>
                        <?php foreach ($users as $u): ?>
                        <tr data-role="<?php echo htmlspecialchars($u['role']); ?>"
                            data-search="<?php echo strtolower(htmlspecialchars($u['nom_complet'] . ' ' . $u['login'] . ' ' . $u['email'])); ?>">
                            <td class="fw-bold"><?php echo $u['id']; ?></td>
                            <td>
                                <div class="fw-600 text-dark"><?php echo htmlspecialchars($u['nom_complet'] ?: 'Non renseigné'); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($u['email'] ?: '—'); ?></div>
                            </td>
                            <td class="fw-600 text-secondary"><?php echo htmlspecialchars($u['login']); ?></td>
                            <td>
                                <?php
                                $roleColors = [
                                    'Administrateur' => 'badge-custom-success',
                                    'Enseignant'     => 'badge-custom-warning',
                                    'Etudiant'       => 'badge-custom-info',
                                ];
                                $rc = $roleColors[$u['role']] ?? 'badge-custom-info';
                                ?>
                                <span class="badge-custom <?php echo $rc; ?>"><?php echo htmlspecialchars($u['role']); ?></span>
                            </td>
                            <td>
                                <?php
                                $att = (int)($u['tentatives_connexion'] ?? 0);
                                $attColor = $att >= 4 ? 'text-danger fw-700' : ($att >= 2 ? 'text-warning fw-600' : 'text-muted');
                                ?>
                                <span class="<?php echo $attColor; ?> small"><?php echo $att; ?>/5</span>
                            </td>
                            <td>
                                <?php if ($u['enabled']): ?>
                                    <span class="badge-custom badge-custom-success"><i class="fas fa-check"></i> Actif</span>
                                <?php else: ?>
                                    <span class="badge-custom badge-custom-danger"><i class="fas fa-times"></i> Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['locked']): ?>
                                    <span class="badge-custom badge-custom-danger"><i class="fas fa-lock"></i> Verrouillé</span>
                                <?php else: ?>
                                    <span class="badge-custom badge-custom-success"><i class="fas fa-lock-open"></i> Libre</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small">
                                <?php echo $u['derniere_connexion'] ? htmlspecialchars($u['derniere_connexion']) : '—'; ?>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        Options
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg" style="min-width: 220px;">
                                        
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2"
                                               href="users.php?action=toggle_enabled&id=<?php echo $u['id']; ?>">
                                                <i class="fas <?php echo $u['enabled'] ? 'fa-toggle-off text-warning' : 'fa-toggle-on text-success'; ?>"></i>
                                                <?php echo $u['enabled'] ? 'Désactiver le compte' : 'Activer le compte'; ?>
                                            </a>
                                        </li>
                                        
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2"
                                               href="users.php?action=toggle_locked&id=<?php echo $u['id']; ?>">
                                                <i class="fas <?php echo $u['locked'] ? 'fa-unlock text-success' : 'fa-lock text-warning'; ?>"></i>
                                                <?php echo $u['locked'] ? 'Déverrouiller' : 'Verrouiller'; ?>
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2 text-primary"
                                               href="#" onclick="resetPassword(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['login']); ?>')">
                                                <i class="fas fa-key"></i> Réinitialiser le mot de passe
                                            </a>
                                        </li>
                                        
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2 text-info"
                                               href="#" onclick="changeRole(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['login']); ?>', '<?php echo $u['role']; ?>')">
                                                <i class="fas fa-exchange-alt"></i> Changer le rôle
                                            </a>
                                        </li>
                                        
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2 text-secondary"
                                               href="users.php?history=<?php echo $u['id']; ?>">
                                                <i class="fas fa-history"></i> Historique de connexion
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center gap-2 text-danger"
                                               href="users.php?action=delete&id=<?php echo $u['id']; ?>"
                                               onclick="return confirm('Supprimer le compte « <?php echo htmlspecialchars($u['login']); ?> » ? Cette action est irréversible.')">
                                                <i class="fas fa-trash-alt"></i> Supprimer le compte
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <?php else: ?>
                                    <span class="text-muted small">Session active</span>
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

    
    <div class="modal fade" id="createAccountModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-user-plus text-primary"></i>
                        Créer un compte utilisateur
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    
                    <ul class="nav nav-pills mb-4" id="createTabs">
                        <li class="nav-item">
                            <button class="nav-link active" id="tab-etudiant" data-bs-toggle="pill" data-bs-target="#pane-etudiant">
                                <i class="fas fa-user-graduate me-1"></i> Étudiant
                                <?php if (!empty($etudiantsSansCompte)): ?>
                                    <span class="badge bg-danger ms-1"><?php echo count($etudiantsSansCompte); ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item ms-2">
                            <button class="nav-link" id="tab-enseignant" data-bs-toggle="pill" data-bs-target="#pane-enseignant">
                                <i class="fas fa-chalkboard-teacher me-1"></i> Enseignant
                                <?php if (!empty($enseignantsSansCompte)): ?>
                                    <span class="badge bg-danger ms-1"><?php echo count($enseignantsSansCompte); ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        
                        <div class="tab-pane fade show active" id="pane-etudiant">
                            <p class="text-muted small mb-3">
                                Sélectionnez un étudiant sans compte. Le login sera auto-généré (prénom.nom) et le mot de passe sera affiché une seule fois.
                            </p>
                            
                            <div class="input-group mb-3">
                                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" class="form-control" id="searchEtudiant" placeholder="Rechercher par nom, email…">
                            </div>
                            <div style="max-height: 260px; overflow-y: auto; border-radius: 10px; border: 1px solid #e2e8f0;">
                                <table class="table table-sm mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr><th>Nom complet</th><th>Email</th><th>Niveau</th><th></th></tr>
                                    </thead>
                                    <tbody id="etudiantsList">
                                    <?php if (empty($etudiantsSansCompte)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-3">Tous les étudiants ont un compte.</td></tr>
                                    <?php else: ?>
                                    <?php foreach ($etudiantsSansCompte as $et): ?>
                                        <tr class="person-search-row" data-id="<?php echo $et['id']; ?>" data-type="etudiant"
                                            data-search="<?php echo strtolower(htmlspecialchars($et['nom_complet'] . ' ' . $et['email'])); ?>"
                                            onclick="selectPerson(this, 'etudiant')">
                                            <td class="fw-600"><?php echo htmlspecialchars($et['nom_complet']); ?></td>
                                            <td class="text-muted small"><?php echo htmlspecialchars($et['email']); ?></td>
                                            <td class="text-muted small"><?php echo htmlspecialchars($et['niveau_actuel'] ?? '—'); ?></td>
                                            <td><i class="fas fa-circle-check text-primary" style="display:none;" class="check-icon"></i></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <form method="POST" action="users.php" id="formEtudiant" class="mt-3">
                                <input type="hidden" name="action" value="create_from_person">
                                <input type="hidden" name="person_type" value="etudiant">
                                <input type="hidden" name="person_id" id="selectedEtudiantId" value="">
                                <button type="submit" class="btn btn-premium w-100 py-2" id="btnCreateEtudiant" disabled>
                                    <i class="fas fa-user-plus me-2"></i>Créer le compte étudiant
                                </button>
                            </form>
                        </div>

                        
                        <div class="tab-pane fade" id="pane-enseignant">
                            <p class="text-muted small mb-3">
                                Sélectionnez un enseignant sans compte. Le login et le mot de passe seront générés automatiquement.
                            </p>
                            <div class="input-group mb-3">
                                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" class="form-control" id="searchEnseignant" placeholder="Rechercher par nom, email…">
                            </div>
                            <div style="max-height: 260px; overflow-y: auto; border-radius: 10px; border: 1px solid #e2e8f0;">
                                <table class="table table-sm mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr><th>Nom complet</th><th>Email</th><th>Spécialité</th><th></th></tr>
                                    </thead>
                                    <tbody id="enseignantsList">
                                    <?php if (empty($enseignantsSansCompte)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-3">Tous les enseignants ont un compte.</td></tr>
                                    <?php else: ?>
                                    <?php foreach ($enseignantsSansCompte as $en): ?>
                                        <tr class="person-search-row" data-id="<?php echo $en['id']; ?>" data-type="enseignant"
                                            data-search="<?php echo strtolower(htmlspecialchars($en['nom_complet'] . ' ' . $en['email'])); ?>"
                                            onclick="selectPerson(this, 'enseignant')">
                                            <td class="fw-600"><?php echo htmlspecialchars($en['nom_complet']); ?></td>
                                            <td class="text-muted small"><?php echo htmlspecialchars($en['email']); ?></td>
                                            <td class="text-muted small"><?php echo htmlspecialchars($en['specialite'] ?? '—'); ?></td>
                                            <td><i class="fas fa-circle-check text-primary" style="display:none;"></i></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <form method="POST" action="users.php" id="formEnseignant" class="mt-3">
                                <input type="hidden" name="action" value="create_from_person">
                                <input type="hidden" name="person_type" value="enseignant">
                                <input type="hidden" name="person_id" id="selectedEnseignantId" value="">
                                <button type="submit" class="btn btn-premium w-100 py-2" id="btnCreateEnseignant" disabled>
                                    <i class="fas fa-chalkboard-teacher me-2"></i>Créer le compte enseignant
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <form method="POST" action="users.php" id="formResetPwd">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="user_id" id="resetPwdUserId">
    </form>

    
    <div class="modal fade" id="changeRoleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom p-4">
                    <h5 class="modal-title fw-700"><i class="fas fa-exchange-alt text-info me-2"></i>Changer le rôle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <input type="hidden" name="action" value="change_role">
                    <input type="hidden" name="user_id" id="changeRoleUserId">
                    <div class="modal-body p-4">
                        <p class="text-muted small mb-3" id="changeRoleDesc"></p>
                        <select class="form-select" name="new_role" id="changeRoleSelect" required>
                            <option value="Administrateur">Administrateur</option>
                            <option value="Enseignant">Enseignant</option>
                            <option value="Etudiant">Étudiant</option>
                        </select>
                    </div>
                    <div class="modal-footer border-top p-4">
                        <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-premium px-4">Confirmer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>

        function copyPassword() {
            const text = document.getElementById('generatedPwd')?.textContent;
            if (text) {
                navigator.clipboard.writeText(text).then(() => {
                    alert('Mot de passe copié dans le presse-papiers !');
                });
            }
        }

        const searchInput = document.getElementById('tableSearch');
        const roleFilter  = document.getElementById('roleFilter');

        function filterTable() {
            const query = (searchInput.value || '').toLowerCase();
            const role  = (roleFilter.value || '').toLowerCase();
            document.querySelectorAll('#usersTableBody tr[data-search]').forEach(row => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesRole   = !role  || row.dataset.role.toLowerCase() === role;
                row.style.display   = (matchesSearch && matchesRole) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterTable);
        roleFilter.addEventListener('change', filterTable);

        function filterPersonList(inputId, listId) {
            const query = document.getElementById(inputId).value.toLowerCase();
            document.querySelectorAll(`#${listId} tr[data-search]`).forEach(row => {
                row.style.display = row.dataset.search.includes(query) ? '' : 'none';
            });
        }

        document.getElementById('searchEtudiant')?.addEventListener('input', function() {
            filterPersonList('searchEtudiant', 'etudiantsList');
        });
        document.getElementById('searchEnseignant')?.addEventListener('input', function() {
            filterPersonList('searchEnseignant', 'enseignantsList');
        });

        function selectPerson(row, type) {
            const id = row.dataset.id;

            document.querySelectorAll(`[data-type="${type}"]`).forEach(r => {
                r.classList.remove('selected');
                const icon = r.querySelector('.fa-circle-check');
                if (icon) icon.style.display = 'none';
            });

            row.classList.add('selected');
            const icon = row.querySelector('.fa-circle-check');
            if (icon) icon.style.display = 'inline';

            if (type === 'etudiant') {
                document.getElementById('selectedEtudiantId').value = id;
                document.getElementById('btnCreateEtudiant').disabled = false;
            } else {
                document.getElementById('selectedEnseignantId').value = id;
                document.getElementById('btnCreateEnseignant').disabled = false;
            }
        }

        function resetPassword(userId, login) {
            if (confirm(`Réinitialiser le mot de passe de « ${login} » ? Un nouveau mot de passe sera généré et affiché une seule fois.`)) {
                document.getElementById('resetPwdUserId').value = userId;
                document.getElementById('formResetPwd').submit();
            }
        }

        function changeRole(userId, login, currentRole) {
            document.getElementById('changeRoleUserId').value = userId;
            document.getElementById('changeRoleDesc').textContent = `Modifier le rôle du compte « ${login} » (actuellement : ${currentRole}).`;
            document.getElementById('changeRoleSelect').value = currentRole;
            new bootstrap.Modal(document.getElementById('changeRoleModal')).show();
        }

        window.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('action') === 'add') {
                new bootstrap.Modal(document.getElementById('createAccountModal')).show();
            }

            if (urlParams.get('history')) {
                document.querySelector('.card-glass')?.scrollIntoView({ behavior: 'smooth' });
            }
        });
    </script>
</body>
</html>