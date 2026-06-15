<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/AbsenceManager.php';

requireRole('Enseignant');
isSessionExpired();

$currentUser = getCurrentUser();
$error = '';
$success = '';

$teacherId = null;
try {
    $stmt = $pdo->prepare('SELECT id FROM enseignants WHERE utilisateur_id = ?');
    $stmt->execute([$currentUser['id']]);
    $teacher = $stmt->fetch();
    if ($teacher) {
        $teacherId = $teacher['id'];
    }
} catch (Exception $e) {}

$absenceManager = new AbsenceManager($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'respond_permission') {
    $permissionId = (int)($_POST['permission_id'] ?? 0);
    $status = $_POST['statut'] ?? '';
    $responseText = trim($_POST['reponse'] ?? '');

    if ($permissionId > 0 && in_array($status, ['approuvee', 'refusee']) && $teacherId) {
        if ($absenceManager->respondToPermissionRequest($permissionId, $status, $responseText, $teacherId)) {
            $success = "La réponse à la demande de permission a été enregistrée.";
        } else {
            $error = "Erreur lors de l'enregistrement de la réponse ou demande introuvable.";
        }
    } else {
        $error = "Paramètres invalides.";
    }
}

$requests = [];
if ($teacherId) {
    $requests = $absenceManager->getPermissionsForTeacher($teacherId);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes de Permission - Enseignant</title>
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
                <ul class="navbar-nav ms-auto gap-2 align-items-center">
                    <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-chalkboard"></i> Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="absence.php"><i class="fas fa-calendar-times"></i> Saisir Absences</a></li>
                    <li class="nav-item"><a class="nav-link active" href="demandes.php"><i class="fas fa-handshake"></i> Demandes</a></li>
                    <li class="nav-item"><a class="nav-link" href="list_students.php"><i class="fas fa-list"></i> Mes Étudiants</a></li>
                    <li class="nav-item"><a class="nav-link" href="statistics.php"><i class="fas fa-chart-bar"></i> Statistiques</a></li>
                    
                    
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
        <div class="mb-4">
            <h1 class="fw-800 text-primary mb-1">Demandes de Permission d'Absence</h1>
            <p class="text-muted mb-0">Visualisez et traitez les demandes d'autorisation d'absence formulées à l'avance par vos étudiants.</p>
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

        
        <div class="card-glass p-4 animate-fade-in-up">
            <div class="table-responsive">
                <table class="table table-custom table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Date Demande</th>
                            <th>Étudiant</th>
                            <th>Matière / Élément</th>
                            <th>Date Séance</th>
                            <th>Message</th>
                            <th>Statut</th>
                            <th>Réponse Enseignant</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-clipboard-check fs-2 mb-3 text-secondary d-block"></i>
                                    Aucune demande de permission reçue pour le moment.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td class="small text-muted fw-600"><?php echo date('d/m/Y H:i', strtotime($r['created_at'])); ?></td>
                                    <td>
                                        <div class="fw-600 text-dark"><?php echo htmlspecialchars($r['etudiant_prenom'] . ' ' . $r['etudiant_nom']); ?></div>
                                        <div class="text-muted small">MASSAR: <?php echo htmlspecialchars($r['massar_id']); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-600 text-dark"><?php echo htmlspecialchars($r['element_titre'] ?: 'Non spécifiée'); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($r['code_element'] ?? ''); ?></div>
                                    </td>
                                    <td class="fw-600"><?php echo date('d/m/Y', strtotime($r['date_seance'])); ?></td>
                                    <td class="small text-muted" style="max-width: 250px;"><?php echo htmlspecialchars($r['message']); ?></td>
                                    <td>
                                        <?php if ($r['statut'] === 'approuvee'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success px-3 py-1.5 rounded-pill"><i class="fas fa-check-circle me-1"></i> Approuvée</span>
                                        <?php elseif ($r['statut'] === 'refusee'): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1.5 rounded-pill"><i class="fas fa-times-circle me-1"></i> Refusée</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-1.5 rounded-pill"><i class="fas fa-clock me-1"></i> En attente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($r['reponse'] ?: '-'); ?></td>
                                    <td class="text-end">
                                        <?php if ($r['statut'] === 'en_attente'): ?>
                                            <button class="btn btn-sm btn-premium px-3 py-1.5 rounded-3" 
                                                    style="background: var(--prof-gradient);" 
                                                    onclick="openResponseModal(<?php echo $r['id']; ?>, '<?php echo htmlspecialchars($r['etudiant_prenom'] . ' ' . $r['etudiant_nom'], ENT_QUOTES); ?>', '<?php echo $r['date_seance']; ?>')">
                                                <i class="fas fa-reply me-1"></i> Répondre
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">Traité</span>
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

    
    <div class="modal fade" id="responseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom border-light p-4">
                    <h5 class="modal-title fw-700 text-dark">
                        <i class="fas fa-reply text-primary me-2"></i>
                        Répondre à la Demande
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="demandes.php">
                    <input type="hidden" name="action" value="respond_permission">
                    <input type="hidden" name="permission_id" id="modal_permission_id">
                    <div class="modal-body p-4">
                        <div class="mb-3 p-3 bg-light rounded-3">
                            <div class="small text-muted">Demande de :</div>
                            <div class="fw-bold text-dark" id="modal_student_name"></div>
                            <div class="small text-muted mt-2">Pour la séance du :</div>
                            <div class="fw-bold text-dark" id="modal_date_seance"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Décision <span class="text-danger">*</span></label>
                            <select name="statut" class="form-select" required>
                                <option value="approuvee">Approuver la demande (Autorisé)</option>
                                <option value="refusee">Refuser la demande (Non autorisé)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-600 text-dark">Message de réponse (optionnel)</label>
                            <textarea name="reponse" class="form-control" rows="3" placeholder="Ex: Permission accordée, bon rétablissement..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-light p-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-premium px-4" style="background: var(--prof-gradient);">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https:
    <script src="../assets/js/main.js"></script>
    <script>
        function openResponseModal(id, studentName, dateSeance) {
            document.getElementById('modal_permission_id').value = id;
            document.getElementById('modal_student_name').textContent = studentName;
            document.getElementById('modal_date_seance').textContent = new Date(dateSeance).toLocaleDateString('fr-FR');
            
            const myModal = new bootstrap.Modal(document.getElementById('responseModal'));
            myModal.show();
        }
    </script>
</body>
</html>