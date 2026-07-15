<?php
// Page Mot de passe oublié
session_start();

require_once __DIR__ . '/../includes/bootstrap.php';

// NE PAS rediriger si déjà connecté - permettre à l'utilisateur de rester sur cette page
// if (Auth::check()) {
//     header('Location: ' . Auth::getDashboardUrl());
//     exit();
// }

$errors = [];
$success = [];

// Récupérer les messages de la session
if (isset($_SESSION['fp_errors'])) {
    $errors = $_SESSION['fp_errors'];
    unset($_SESSION['fp_errors']);
}

if (isset($_SESSION['fp_success'])) {
    $success = $_SESSION['fp_success'];
    unset($_SESSION['fp_success']);
}

// Traiter le formulaire de demande de réinitialisation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_reset') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $errors[] = "L'adresse email est requise";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide";
    } else {
        // Appeler la fonction de réinitialisation
        require_once __DIR__ . '/../includes/db.php';
        Auth::init($pdo);
        
        $result = Auth::forgotPassword($email);
        
        if ($result['success']) {
            $success[] = $result['message'];
            
            // En mode développement, afficher le token
            if (isset($result['token'])) {
                $_SESSION['dev_token'] = $result['token'];
                $_SESSION['dev_email'] = $result['email'];
            }
        }
    }
}

// Traiter le formulaire de nouveau mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $email = trim($_POST['email'] ?? '');
    $token = $_POST['token'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($email) || empty($token) || empty($new_password) || empty($confirm_password)) {
        $errors[] = "Tous les champs sont requis";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    } elseif (strlen($new_password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    } else {
        require_once __DIR__ . '/../includes/db.php';
        Auth::init($pdo);
        
        $result = Auth::resetPassword($email, $token, $new_password);
        
        if ($result['success']) {
            $success[] = $result['message'];
            $_SESSION['password_reset_success'] = true;
            header('Location: ../auth/login.php?success=password_reset');
            exit();
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Déterminer si on est en mode "demande" ou "réinitialisation"
$show_reset_form = isset($_GET['reset']) && isset($_GET['email']) && isset($_GET['token']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - Marelle</title>
    <link rel="stylesheet" href="../css/auth.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .auth-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 440px;
            padding: 40px;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 32px;
        }
        
        .auth-header img {
            width: 60px;
            height: 60px;
            margin-bottom: 16px;
        }
        
        .auth-header h1 {
            font-size: 24px;
            color: #1a1a2e;
            margin-bottom: 8px;
        }
        
        .auth-header p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group input.error {
            border-color: #e74c3c;
        }
        
        .btn-primary {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #e74c3c;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
            border-left: 4px solid #27ae60;
        }
        
        .alert-info {
            background: #eef;
            color: #33c;
            border-left: 4px solid #667eea;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #eee;
        }
        
        .auth-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-footer a:hover {
            text-decoration: underline;
        }
        
        .password-strength {
            height: 4px;
            background: #eee;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s;
        }
        
        .strength-weak { width: 33%; background: #e74c3c; }
        .strength-medium { width: 66%; background: #f39c12; }
        .strength-strong { width: 100%; background: #27ae60; }
        
        .dev-info {
            background: #fff3cd;
            color: #856404;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border-left: 4px solid #ffc107;
        }
        
        .dev-info code {
            background: rgba(0,0,0,0.1);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <img src="../assets/images/gon.jpeg" alt="Logo">
                <?php if (!$show_reset_form): ?>
                    <h1>Mot de passe oublié</h1>
                    <p>Entrez votre adresse email pour réinitialiser votre mot de passe</p>
                <?php else: ?>
                    <h1>Nouveau mot de passe</h1>
                    <p>Entrez votre nouveau mot de passe</p>
                <?php endif; ?>
            </div>
            
            <!-- Messages d'erreur -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Messages de succès -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php foreach ($success as $msg): ?>
                        <p><?php echo htmlspecialchars($msg); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Mode développement: afficher le token -->
            <?php if (isset($_SESSION['dev_token'])): ?>
                <div class="dev-info">
                    <strong>Mode Développement:</strong><br>
                    Token de réinitialisation: <code><?php echo htmlspecialchars($_SESSION['dev_token']); ?></code><br>
                    <a href="?reset=1&email=<?php echo urlencode($_SESSION['dev_email']); ?>&token=<?php echo urlencode($_SESSION['dev_token']); ?>">Cliquez ici pour définir le nouveau mot de passe</a>
                    <?php unset($_SESSION['dev_token'], $_SESSION['dev_email']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$show_reset_form): ?>
                <!-- Formulaire de demande de réinitialisation -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="request_reset">
                    <input type="hidden" name="csrf_token" value="<?php echo Auth::csrfToken(); ?>">
                    
                    <div class="form-group">
                        <label for="email">Adresse email</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="votre@email.com"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required
                        >
                    </div>
                    
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-paper-plane"></i> Envoyer le lien
                    </button>
                </form>
            <?php else: ?>
                <!-- Formulaire de nouveau mot de passe -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="csrf_token" value="<?php echo Auth::csrfToken(); ?>">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($_GET['email']); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                    
                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe</label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="••••••••"
                            minlength="8"
                            required
                        >
                        <div class="password-strength">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="••••••••"
                            minlength="8"
                            required
                        >
                    </div>
                    
                    <button type="submit" class="btn-primary">
                        <i fa-lock"></i> Réinitialiser le mot de passe
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="auth-footer">
                <a href="../auth/login.php">
                    <i class="fas fa-arrow-left"></i> Retour à la connexion
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // Indicateur de force du mot de passe
        const passwordInput = document.getElementById('new_password');
        const strengthBar = document.getElementById('strengthBar');
        
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length >= 8) strength++;
                if (password.length >= 12) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                strengthBar.className = 'password-strength-bar';
                
                if (strength <= 2) {
                    strengthBar.classList.add('strength-weak');
                } else if (strength <= 3) {
                    strengthBar.classList.add('strength-medium');
                } else {
                    strengthBar.classList.add('strength-strong');
                }
            });
        }
    </script>
</body>
</html>
