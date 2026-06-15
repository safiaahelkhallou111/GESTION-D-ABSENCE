<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/AbsenceManager.php';
$notifManager = new AbsenceManager($pdo);
$userId = $_SESSION['user_id'] ?? null;
$notifications = $userId ? $notifManager->getUnreadNotifications($userId) : [];
$unreadCount = count($notifications);
?>
<li class="nav-item dropdown dropdown-notifications me-2">
    <a class="nav-link dropdown-toggle position-relative bg-white bg-opacity-10 rounded px-3" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell"></i>
        <?php if ($unreadCount > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 0.65rem; transform: translate(-30%, -30%) !important;">
                <?php echo $unreadCount; ?>
            </span>
        <?php endif; ?>
    </a>
    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2 py-2" aria-labelledby="notifDropdown" style="width: 320px; max-height: 400px; overflow-y: auto; z-index: 1050;">
        <li class="px-3 py-2 border-bottom border-light d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark">Notifications</span>
            <?php if ($unreadCount > 0): ?>
                <a href="#" class="text-decoration-none small text-primary" onclick="markAllNotificationsRead(event)">Tout marquer comme lu</a>
            <?php endif; ?>
        </li>
        <div id="notifications-list">
            <?php if (empty($notifications)): ?>
                <li class="px-3 py-4 text-center text-muted small">
                    <i class="fas fa-bell-slash d-block fs-3 mb-2 text-secondary"></i>
                    Aucune nouvelle notification
                </li>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                    <li class="border-bottom border-light">
                        <a href="<?php echo htmlspecialchars(getAppBaseUrl() . '/' . getCurrentUserRole() . '/' . ($notif['lien'] ?: '#')); ?>" class="dropdown-item px-3 py-3 text-wrap d-flex gap-2 align-items-start" style="white-space: normal;">
                            <div class="mt-1">
                                <?php if ($notif['type'] === 'permission'): ?>
                                    <span class="badge bg-info-subtle text-info rounded-circle p-2" style="background-color: #e0f2fe; color: #0369a1;"><i class="fas fa-handshake"></i></span>
                                <?php elseif ($notif['type'] === 'reclamation'): ?>
                                    <span class="badge bg-warning-subtle text-warning rounded-circle p-2" style="background-color: #fef3c7; color: #b45309;"><i class="fas fa-exclamation-triangle"></i></span>
                                <?php elseif ($notif['type'] === 'avertissement'): ?>
                                    <span class="badge bg-danger-subtle text-danger rounded-circle p-2" style="background-color: #fee2e2; color: #b91c1c;"><i class="fas fa-exclamation-circle"></i></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary rounded-circle p-2" style="background-color: #f3f4f6; color: #4b5563;"><i class="fas fa-info-circle"></i></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.85rem;"><?php echo htmlspecialchars($notif['titre']); ?></div>
                                <div class="text-muted small" style="font-size: 0.75rem;"><?php echo htmlspecialchars($notif['message']); ?></div>
                                <div class="text-muted text-end mt-1" style="font-size: 0.65rem;"><?php echo date('d/m H:i', strtotime($notif['created_at'])); ?></div>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </ul>
</li>

<script>
function markAllNotificationsRead(event) {
    event.preventDefault();
    event.stopPropagation();
    
    fetch('<?php echo getAppBaseUrl(); ?>/includes/mark_notifications_read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const bellBadge = document.querySelector('#notifDropdown .badge');
            if (bellBadge) bellBadge.remove();
            
            const list = document.getElementById('notifications-list');
            list.innerHTML = `
                <li class="px-3 py-4 text-center text-muted small">
                    <i class="fas fa-bell-slash d-block fs-3 mb-2 text-secondary"></i>
                    Aucune nouvelle notification
                </li>
            `;
            
            const markReadBtn = document.querySelector('.dropdown-notifications .text-primary');
            if (markReadBtn) markReadBtn.remove();
        }
    })
    .catch(err => console.error(err));
}
</script>
