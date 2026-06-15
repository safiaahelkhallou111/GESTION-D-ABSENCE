<?php

$passwordHash = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    
    if (empty($password)) {
        $message = '<div class="alert alert-danger">Veuillez entrer un mot de passe.</div>';
    } elseif (strlen($password) < 6) {
        $message = '<div class="alert alert-warning">Le mot de passe doit contenir au moins 6 caractères.</div>';
    } else {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $message = '<div class="alert alert-success">Mot de passe hashé avec succès!</div>';
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générateur de Hash de Mot de Passe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 500px;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        
        h1 {
            color: #667eea;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-control, .btn {
            border-radius: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .hash-output {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            word-break: break-all;
            font-family: 'Courier New', monospace;
            font-size: 12px;
        }
        
        .copy-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 10px;
            transition: all 0.3s ease;
        }
        
        .copy-btn:hover {
            background: #764ba2;
            transform: scale(1.05);
        }
        
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Générateur de Hash</h1>
        
        <div class="info-box">
            <strong>ℹ️ Utilisation:</strong> Cet outil génère un hash sécurisé pour les mots de passe en utilisant l'algorithme BCRYPT. Utilisez le hash généré dans votre base de données.
        </div>
        
        <?php echo $message; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="password" class="form-label">Mot de passe à hasher:</label>
                <input 
                    type="password" 
                    class="form-control" 
                    id="password" 
                    name="password" 
                    placeholder="Entrez le mot de passe"
                    required
                >
            </div>
            
            <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-lock"></i> Générer le hash
            </button>
        </form>
        
        <?php if ($passwordHash): ?>
            <div class="hash-output">
                <strong>Hash BCRYPT généré:</strong>
                <div style="margin-top: 10px; background: white; padding: 10px; border-radius: 5px;">
                    <?php echo htmlspecialchars($passwordHash); ?>
                </div>
                <button class="copy-btn" onclick="copyToClipboard('<?php echo addslashes($passwordHash); ?>')">
                    📋 Copier le hash
                </button>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
                <strong>📌 Instructions:</strong>
                <ul style="margin: 10px 0 0 0; padding-left: 20px; font-size: 12px;">
                    <li>Copiez le hash ci-dessus</li>
                    <li>Utilisez-le dans votre INSERT SQL pour créer l'utilisateur</li>
                    <li>Exemple: <code style="background: #f0f0f0; padding: 2px 5px;">INSERT INTO users (login, password, role) VALUES ('user', '<?php echo substr($passwordHash, 0, 20); ?>...', 'etudiant');</code></li>
                </ul>
            </div>
        <?php endif; ?>
        
        <hr style="margin: 30px 0;">
        
        <div style="text-align: center; font-size: 12px; color: #999;">
            <p>Exemple de mots de passe test:</p>
            <small>
                <strong>Admin:</strong> admin123<br>
                <strong>Enseignant:</strong> prof2026<br>
                <strong>Étudiant:</strong> etudiant123
            </small>
        </div>
    </div>
    
    <script>
        function copyToClipboard(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            
            alert('Hash copié dans le presse-papiers!');
        }
    </script>
</body>
</html>
