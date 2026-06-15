<?php

function isAuthenticated() {
    return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
}

function hasRole($role) {
    if (!isAuthenticated()) {
        return false;
    }
    
    $userRole = $_SESSION['role'] ?? null;
    
    if (is_array($role)) {
        return in_array($userRole, $role);
    }
    
    return $userRole === $role;
}

function getAppBaseUrl() {
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = realpath(dirname(__DIR__));

    if ($documentRoot && $appRoot && strpos($appRoot, $documentRoot) === 0) {
        $baseUrl = substr($appRoot, strlen($documentRoot));
        return $baseUrl === false ? '' : str_replace('\\', '/', $baseUrl);
    }

    return '';
}

function getLoginPageUrl() {
    $baseUrl = getAppBaseUrl();
    return ($baseUrl !== '' ? $baseUrl : '') . '/index.php';
}

function requireLogin() {
    if (!isAuthenticated()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . getLoginPageUrl());
        exit();
    }
}

function isLoggedIn() {
    requireLogin();
}

function requireRole($requiredRole) {
    requireLogin();
    
    if (!hasRole($requiredRole)) {
        http_response_code(403);
        die('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
    }
}

function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    return [
        'id'          => $_SESSION['user_id']     ?? null,
        'login'       => $_SESSION['login']       ?? null,
        'role'        => $_SESSION['role']        ?? null,
        'nom_complet' => $_SESSION['nom_complet'] ?? '',
        'email'       => $_SESSION['email']       ?? '',
    ];
}

function getCurrentUserLogin() {
    return $_SESSION['login'] ?? null;
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

function logout() {

    if (isset($_COOKIE['login_remember'])) {
        setcookie('login_remember', '', time() - 3600, '/');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();

    header('Location: ' . getLoginPageUrl());
    exit();
}

function isSessionExpired($timeout = 1800) {
    if (!isAuthenticated()) {
        return true;
    }
    
    $loginTime = $_SESSION['login_time'] ?? 0;
    $currentTime = time();
    
    if (($currentTime - $loginTime) > $timeout) {
        logout();
        return true;
    }
    

    $_SESSION['login_time'] = $currentTime;
    return false;
}

function getRedirectAfterLogin() {
    $redirect = $_SESSION['redirect_after_login'] ?? null;
    

    unset($_SESSION['redirect_after_login']);
    

    if ($redirect && strpos($redirect, '://') === false) {
        return $redirect;
    }
    
    return '/dashboard.php';
}

function trackPageVisit() {
    global $pdo;
    if (!isset($pdo) || !isAuthenticated()) {
        return;
    }
    
    $userId = getCurrentUserId();
    $page = $_SERVER['REQUEST_URI'] ?? '';
    $timestamp = date('Y-m-d H:i:s');
    
    $logId = $_SESSION['login_log_id'] ?? null;
    
    if (!$logId && $userId) {
        try {
            $stmt = $pdo->prepare('SELECT id FROM logs_connexions WHERE utilisateur_id = ? AND type_action = "login" ORDER BY date_heure DESC LIMIT 1');
            $stmt->execute([$userId]);
            $logId = $stmt->fetchColumn() ?: null;
            if ($logId) {
                $_SESSION['login_log_id'] = $logId;
            }
        } catch (Exception $e) {}
    }
    
    if ($logId) {
        try {
            $stmt = $pdo->prepare('SELECT pages_visitees FROM logs_connexions WHERE id = ?');
            $stmt->execute([$logId]);
            $current = $stmt->fetchColumn();
            
            $pages = [];
            if (!empty($current)) {
                $pages = json_decode($current, true) ?: [];
            }
            

            if (strpos($page, '.') === false || strpos($page, '.php') !== false) {
                $pages[] = [
                    'page' => $page,
                    'time' => $timestamp
                ];
                
                $stmtUpdate = $pdo->prepare('UPDATE logs_connexions SET pages_visitees = ? WHERE id = ?');
                $stmtUpdate->execute([json_encode($pages), $logId]);
            }
        } catch (Exception $e) {}
    }
}

function requireLoginWithTracking() {
    requireLogin();
    trackPageVisit();
}

function checkIPBlocking($ip) {
    global $pdo;
    if (!isset($pdo)) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare('
            SELECT COUNT(*) 
            FROM logs_connexions 
            WHERE adresse_ip = ? 
              AND type_action = "failed_login" 
              AND date_heure >= NOW() - INTERVAL 15 MINUTE
        ');
        $stmt->execute([$ip]);
        $failures = (int)$stmt->fetchColumn();
        return $failures >= 5;
    } catch (Exception $e) {
        return false;
    }
}

function checkRememberMe() {
    global $pdo;
    if (!isset($pdo) || isAuthenticated()) {
        return false;
    }
    
    $token = $_COOKIE['login_remember'] ?? null;
    if (!$token) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare('
            SELECT id, login, role, nom_complet, email 
            FROM utilisateurs 
            WHERE remember_token = ? AND enabled = 1 AND locked = 0
        ');
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['login'] = $user['login'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nom_complet'] = $user['nom_complet'] ?? '';
            $_SESSION['email'] = $user['email'] ?? '';
            $_SESSION['authenticated'] = true;
            $_SESSION['login_time'] = time();
            

            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $stmtLog = $pdo->prepare('
                INSERT INTO logs_connexions (utilisateur_id, login, role, adresse_ip, type_action, user_agent, statut, date_heure)
                VALUES (?, ?, ?, ?, "login", ?, "success", NOW())
            ');
            $stmtLog->execute([$user['id'], $user['login'], $user['role'], $ip, $userAgent]);
            $_SESSION['login_log_id'] = $pdo->lastInsertId();
            
            return true;
        }
    } catch (Exception $e) {
        error_log('Erreur remember me : ' . $e->getMessage());
    }
    
    return false;
}

function generateRememberToken($userId) {
    global $pdo;
    if (!isset($pdo)) {
        return;
    }
    
    try {
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare('UPDATE utilisateurs SET remember_token = ? WHERE id = ?');
        $stmt->execute([$token, $userId]);
        

        setcookie('login_remember', $token, time() + (86400 * 30), '/', '', false, true);
    } catch (Exception $e) {}
}

function generateCaptcha() {
    $num1 = rand(1, 9);
    $num2 = rand(1, 9);
    $_SESSION['captcha_result'] = $num1 + $num2;
    return "Résoudre : $num1 + $num2 = ?";
}

function verifyCaptcha($answer) {
    $expected = $_SESSION['captcha_result'] ?? null;
    unset($_SESSION['captcha_result']); 
    return $expected !== null && (int)$answer === (int)$expected;
}

?>
