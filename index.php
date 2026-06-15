<?php
session_start();
require_once __DIR__ . '/backend/config/db.php';
require_once __DIR__ . '/backend/includes/auth_helper.php';

if (!isAuthenticated()) {
    checkRememberMe();
}

if (isAuthenticated()) {
    $redirectPages = [
        'Administrateur' => 'frontend/views/admin/dashboard.php',
        'Enseignant'     => 'frontend/views/enseignant/home.php',
        'Etudiant'       => 'frontend/views/etudiant/home.php'
    ];
    $redirect = $redirectPages[$_SESSION['role']] ?? 'dashboard.php';
    header('Location: ' . $redirect);
    exit();
}

$error       = $_SESSION['login_error'] ?? '';
$login_value = $_SESSION['login_value'] ?? '';
$role_value  = $_SESSION['role_value']  ?? '';
$ip_blocked  = $_SESSION['ip_blocked']  ?? false;

unset($_SESSION['login_error'], $_SESSION['login_value'], $_SESSION['role_value'], $_SESSION['ip_blocked']);

$failedAttempts = 0;
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
try {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM logs_connexions
         WHERE adresse_ip = ? AND type_action = "failed_login"
         AND date_heure >= NOW() - INTERVAL 15 MINUTE'
    );
    $stmt->execute([$ip]);
    $failedAttempts = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

$showCaptcha = ($failedAttempts >= 2);

$captchaQuestion = '';
if ($showCaptcha) {
    $captchaQuestion = generateCaptcha();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Gestion des Absences</title>
    <meta name="description" content="Portail de connexion académique du système de gestion des absences. Accédez à votre espace administrateur, enseignant ou étudiant.">

    
    <link href="https:

    
    <link rel="stylesheet" href="https:

    
    <link href="https:

    
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .captcha-box {
            background: linear-gradient(135deg, #f0f4ff 0%, #e8f0fe 100%);
            border: 2px dashed #6c8ef5;
            border-radius: 12px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .captcha-question {
            font-weight: 700;
            font-size: 1.1rem;
            color: #3a5bd9;
            font-family: 'Courier New', monospace;
            letter-spacing: 1px;
            white-space: nowrap;
        }
        .captcha-input {
            max-width: 90px;
            text-align: center;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .ip-block-alert {
            background: linear-gradient(135deg, #ff4757, #c0392b);
            color: #fff;
            border: none;
            border-radius: 12px;
        }
        .ip-block-alert i { font-size: 1.5rem; }
        .attempt-warning {
            background: linear-gradient(135deg, #ffa502, #e67e22);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 0.85rem;
            padding: 8px 14px;
        }
    </style>
</head>
<body class="login-body-glass">
    <div class="login-card animate-fade-in-up">
        
        <div class="p-5 pb-4 text-center border-bottom border-light">
            <h1 class="login-title-gradient d-flex align-items-center justify-content-center gap-2 mb-2">
                <i class="fas fa-graduation-cap"></i>
                Gestion Absences
            </h1>
            <p class="text-muted small mb-0">Portail de Connexion Académique</p>
        </div>

        
        <div class="p-5 pt-4">

            <?php if ($ip_blocked): ?>
                
                <div class="alert ip-block-alert d-flex align-items-center gap-3 mb-4 animate-fade-in" id="errorMessage">
                    <i class="fas fa-shield-virus"></i>
                    <div>
                        <div class="fw-700 mb-1">Accès temporairement bloqué</div>
                        <div class="small opacity-90">Trop de tentatives depuis votre adresse IP. Veuillez réessayer dans 15 minutes.</div>
                    </div>
                </div>
            <?php elseif (!empty($error)): ?>
                
                <div class="alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in" id="errorMessage">
                    <i class="fas fa-exclamation-circle fs-5"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($showCaptcha && !$ip_blocked): ?>
                
                <div class="attempt-warning d-flex align-items-center gap-2 mb-3 animate-fade-in">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo $failedAttempts; ?> tentative(s) échouée(s). Votre IP sera bloquée après 5 tentatives.</span>
                </div>
            <?php endif; ?>

            <div id="successMessage" class="alert alert-success border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4" style="display:none !important;"></div>

            
            <form method="POST" action="login.php" id="loginForm" novalidate>

                
                <div class="mb-3">
                    <label for="login" class="form-label fw-600 text-dark">
                        <i class="fas fa-user-circle me-1 text-primary"></i> Identifiant / Login
                    </label>
                    <input
                        type="text"
                        class="form-control"
                        id="login"
                        name="login"
                        placeholder="Ex: admin, prof, student1"
                        value="<?php echo htmlspecialchars($login_value); ?>"
                        <?php if ($ip_blocked) echo 'disabled'; ?>
                        required
                    >
                </div>

                
                <div class="mb-3">
                    <label for="password" class="form-label fw-600 text-dark">
                        <i class="fas fa-lock me-1 text-primary"></i> Mot de passe
                    </label>
                    <div class="input-group">
                        <input
                            type="password"
                            class="form-control border-end-0"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            <?php if ($ip_blocked) echo 'disabled'; ?>
                            required
                        >
                        <button
                            type="button"
                            class="btn btn-outline-secondary border-start-0"
                            id="togglePassword"
                            tabindex="-1"
                            title="Afficher/masquer le mot de passe"
                        >
                            <i class="fas fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                
                <div class="mb-4">
                    <label for="role" class="form-label fw-600 text-dark">
                        <i class="fas fa-user-tag me-1 text-primary"></i> Espace de connexion
                    </label>
                    <select class="form-select" id="role" name="role" <?php if ($ip_blocked) echo 'disabled'; ?> required>
                        <option value="">-- Sélectionnez votre espace --</option>
                        <option value="admin"      <?php echo ($role_value === 'admin')      ? 'selected' : ''; ?>>Espace Administrateur</option>
                        <option value="enseignant" <?php echo ($role_value === 'enseignant') ? 'selected' : ''; ?>>Espace Enseignant</option>
                        <option value="etudiant"   <?php echo ($role_value === 'etudiant')   ? 'selected' : ''; ?>>Espace Étudiant</option>
                    </select>
                </div>

                <?php if ($showCaptcha && !$ip_blocked): ?>
                
                <div class="mb-4">
                    <label class="form-label fw-600 text-dark">
                        <i class="fas fa-robot me-1 text-primary"></i> Vérification CAPTCHA
                    </label>
                    <div class="captcha-box">
                        <div class="captcha-question"><?php echo htmlspecialchars($captchaQuestion); ?></div>
                        <input
                            type="number"
                            class="form-control captcha-input"
                            id="captcha_answer"
                            name="captcha_answer"
                            placeholder="?"
                            min="0"
                            max="99"
                            required
                        >
                    </div>
                </div>
                <?php else: ?>
                
                <input type="hidden" name="captcha_answer" value="">
                <?php endif; ?>

                
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" style="cursor:pointer;" <?php if ($ip_blocked) echo 'disabled'; ?>>
                    <label class="form-check-label text-muted small" for="remember" style="cursor:pointer;">
                        Se souvenir de moi sur cet appareil (30 jours)
                    </label>
                </div>

                
                <button
                    type="submit"
                    class="btn btn-premium w-100 py-3 d-flex align-items-center justify-content-center gap-2"
                    style="background: var(--admin-gradient);"
                    id="submitBtn"
                    <?php if ($ip_blocked) echo 'disabled'; ?>
                >
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>

            
            <div class="text-center mt-5">
                <p class="text-muted" style="font-size: 0.8rem; margin-bottom: 0;">
                    &copy; 2026 Système de Gestion des Absences. Tous droits réservés.
                </p>
            </div>
        </div>
    </div>

    
    <script src="https:
    <script src="assets/js/main.js"></script>

    <script>

        const toggleBtn  = document.getElementById('togglePassword');
        const pwdInput   = document.getElementById('password');
        const pwdIcon    = document.getElementById('togglePasswordIcon');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                const isHidden = pwdInput.type === 'password';
                pwdInput.type  = isHidden ? 'text' : 'password';
                pwdIcon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        }

        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const login    = document.getElementById('login').value.trim();
            const password = document.getElementById('password').value.trim();
            const role     = document.getElementById('role').value.trim();
            const captcha  = document.getElementById('captcha_answer');

            if (!login || !password || !role) {
                e.preventDefault();
                showError('Veuillez remplir tous les champs.');
                return false;
            }
            if (login.length < 3) {
                e.preventDefault();
                showError('Le login doit contenir au moins 3 caractères.');
                return false;
            }
            if (password.length < 6) {
                e.preventDefault();
                showError('Le mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
            if (captcha && captcha.required && !captcha.value.trim()) {
                e.preventDefault();
                showError('Veuillez résoudre le CAPTCHA.');
                return false;
            }

            const btn = document.getElementById('submitBtn');
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Connexion en cours…';
            btn.disabled = true;
        });

        function showError(message) {
            let errorDiv = document.getElementById('errorMessage');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.id = 'errorMessage';
                errorDiv.className = 'alert alert-danger border-0 shadow-sm rounded-3 py-3 px-3 d-flex align-items-center gap-2 mb-4 animate-fade-in';
                const form = document.getElementById('loginForm');
                form.parentNode.insertBefore(errorDiv, form);
            }
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle fs-5"></i> <div>${message}</div>`;
            errorDiv.style.display = 'flex';
        }

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('success')) {
            const successDiv = document.getElementById('successMessage');
            successDiv.innerHTML = '<i class="fas fa-check-circle fs-5"></i> <div>Mot de passe réinitialisé avec succès. Connectez-vous.</div>';
            successDiv.style.cssText = 'display: flex !important;';
        }
    </script>
</body>
</html>