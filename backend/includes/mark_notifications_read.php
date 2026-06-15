<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/AbsenceManager.php';

header('Content-Type: application/json');

if (!isAuthenticated()) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit();
}

$userId = getCurrentUserId();
$manager = new AbsenceManager($pdo);
$res = $manager->markNotificationsRead($userId);

echo json_encode(['success' => $res]);
exit();
