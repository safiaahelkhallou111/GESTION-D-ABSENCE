<?php
session_start();
require_once __DIR__ . '/backend/config/db.php';
require_once __DIR__ . '/backend/includes/auth_helper.php';

$error = '';
$login = '';
$role = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$login    = trim($_POST['login']    ?? '');
$password = trim($_POST['password'] ?? '');
$role     = trim($_POST['role']     ?? '');
$remember = isset($_POST['remember']);
$captchaAnswer = trim($_POST['captcha_answer'] ?? '');
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$roleMap = [
    'admin'      => 'Administrateur',
    'enseignant' => 'Enseignant',
    'etudiant'   => 'Etudiant'
];
$dbRole = $roleMap[$role] ?? $role;

if (checkIPBlocking($ip)) {
    $_SESSION['login_error'] = 'Trop de tentatives depuis votre adresse IP. Veuillez réessayer dans 15 minutes.';
    $_SESSION['login_value'] = $login;
    $_SESSION['role_value']  = $role;
    $_SESSION['ip_blocked']  = true;
    header('Location: index.php?error=1');
    exit();
}

if (empty($login) || empty($password) || empty($role)) {
    $error = 'Veuillez remplir tous les champs.';
} elseif (strlen($login) < 3) {
    $error = 'Le login doit contenir au moins 3 caractères.';
} elseif (strlen($password) < 6) {
    $error = 'Le mot de passe doit contenir au moins 6 caractères.';
}

if (empty($error) && isset($_SESSION['captcha_result'])) {
    if (!verifyCaptcha($captchaAnswer)) {
        $error = 'Réponse au CAPTCHA incorrecte. Veuillez réessayer.';
    }
}

if (empty($error)) {
    try {
        $stmt = $pdo->prepare(
            'SELECT id, login, password, role, enabled, locked, nom_complet, email, tentatives_connexion
             FROM utilisateurs
             WHERE login = ? AND role = ?'
        );
        $stmt->execute([$login, $dbRole]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Identifiant ou rôle incorrect.';
            logAttempt($pdo, $login, $dbRole, 'failed', null, 'Utilisateur non trouvé');

        } elseif ($user['locked'] == 1) {
            $error = 'Votre compte a été verrouillé après plusieurs tentatives. Contactez l\'administrateur.';
            logAttempt($pdo, $login, $dbRole, 'locked', $user['id'], 'Compte verrouillé');

        } elseif ($user['enabled'] == 0) {
            $error = 'Votre compte n\'est pas activé. Contactez l\'administrateur.';
            logAttempt($pdo, $login, $dbRole, 'disabled', $user['id'], 'Compte désactivé');

        } elseif (!password_verify($password, $user['password'])) {

            $attempts = (int)$user['tentatives_connexion'] + 1;
            $lockNow  = ($attempts >= 5);

            $pdo->prepare(
                'UPDATE utilisateurs SET tentatives_connexion = ?, locked = ? WHERE id = ?'
            )->execute([$attempts, $lockNow ? 1 : 0, $user['id']]);

            if ($lockNow) {
                $error = 'Trop de tentatives échouées. Votre compte a été verrouillé. Contactez l\'administrateur.';
                logAttempt($pdo, $login, $dbRole, 'locked', $user['id'], 'Compte verrouillé après 5 tentatives');
            } else {
                $remaining = 5 - $attempts;
                $error = "Mot de passe incorrect. ($remaining tentative(s) restante(s) avant verrouillage)";
                logAttempt($pdo, $login, $dbRole, 'failed', $user['id'], 'Mot de passe incorrect');
            }
        } else {

            $pdo->prepare(
                'UPDATE utilisateurs SET tentatives_connexion = 0, derniere_connexion = NOW() WHERE id = ?'
            )->execute([$user['id']]);

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['login']      = $user['login'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['nom_complet']= $user['nom_complet'] ?? '';
            $_SESSION['email']      = $user['email'] ?? '';
            $_SESSION['authenticated'] = true;
            $_SESSION['login_time'] = time();

            if ($remember) {
                generateRememberToken($user['id']);
            }

            $logId = logAttemptWithId($pdo, $login, $dbRole, 'success', $user['id']);
            if ($logId) {
                $_SESSION['login_log_id'] = $logId;
            }

            $redirectPages = [
                'Administrateur' => 'admin/dashboard.php',
                'Enseignant'     => 'enseignant/home.php',
                'Etudiant'       => 'etudiant/home.php'
            ];
            $redirect = $redirectPages[$user['role']] ?? 'dashboard.php';
            header('Location: ' . $redirect);
            exit();
        }

    } catch (PDOException $e) {
        $error = 'Erreur lors de la vérification. Veuillez réessayer.';
        error_log('Erreur PDO dans login.php: ' . $e->getMessage());
    }
}

$_SESSION['login_error'] = $error;
$_SESSION['login_value'] = $login;
$_SESSION['role_value']  = $role;
header('Location: index.php?error=1');
exit();

function logAttemptWithId($pdo, $login, $role, $status, $userId = null, $errorMessage = null) {
    try {
        $ip        = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        $typeAction = 'login';
        $statut     = 'success';

        if ($status === 'failed')   { $typeAction = 'failed_login'; $statut = 'failed'; }
        elseif ($status === 'locked')  { $typeAction = 'locked';       $statut = 'locked'; }
        elseif ($status === 'disabled') { $typeAction = 'disabled';     $statut = 'failed'; }

        $stmt = $pdo->prepare(
            'INSERT INTO logs_connexions
             (utilisateur_id, login, role, adresse_ip, type_action, user_agent, statut, message_erreur, date_heure)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$userId ?: null, $login, $role, $ip, $typeAction, $userAgent, $statut, $errorMessage]);
        return $status === 'success' ? (int)$pdo->lastInsertId() : null;
    } catch (Exception $e) {
        error_log('Erreur lors de l\'enregistrement du log: ' . $e->getMessage());
        return null;
    }
}

function logAttempt($pdo, $login, $role, $status, $userId = null, $errorMessage = null) {
    logAttemptWithId($pdo, $login, $role, $status, $userId, $errorMessage);
}