<?php
// Page d'inscription - Design moderne
if (session_status() !== PHP_SESSION_ACTIVE) 
    session_start();

require_once __DIR__ . '/../includes/bootstrap.php';

// NE PAS rediriger si déjà connecté

// Initialiser les variables
$errors = [];
$form_data = [
    'name' => '',
    'email' => '',
    'role' => '',
    'birthday' => ''
];

// Récupérer les erreurs de session
if (isset($_SESSION['reg_error'])) {
    $errors[] = $_SESSION['reg_error'];
    unset($_SESSION['reg_error']);
}

// Récupérer les anciennes données du formulaire
if (isset($_SESSION['old_name'])) {
    $form_data['name'] = $_SESSION['old_name'];
    unset($_SESSION['old_name']);
}
if (isset($_SESSION['old_email'])) {
    $form_data['email'] = $_SESSION['old_email'];
    unset($_SESSION['old_email']);
}
if (isset($_SESSION['old_role'])) {
    $form_data['role'] = $_SESSION['old_role'];
    unset($_SESSION['old_role']);
}
if (isset($_SESSION['old_birthday'])) {
    $form_data['birthday'] = $_SESSION['old_birthday'];
    unset($_SESSION['old_birthday']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S'inscrire - Marelle</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1A2B6D;
            --secondary: #FF8C58;
            --accent: #FF6B7E;
            --gradient-start: #FF8C58;
            --gradient-end: #FF6B7E;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, #2d4a9e 50%, var(--primary) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at 30% 70%, rgba(255, 140, 88, 0.15) 0%, transparent 50%),
                        radial-gradient(circle at 70% 30%, rgba(255, 107, 126, 0.15) 0%, transparent 50%);
            pointer-events: none;
            animation: backgroundMove 20s ease-in-out infinite;
        }

        @keyframes backgroundMove {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(-5%, -5%); }
        }

        .register-container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 30px 60px -12px rgba(26, 43, 109, 0.35);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            z-index: 1;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .register-header {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            padding: 35px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .register-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.5;
        }

        .register-header::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -50%;
            width: 200%;
            height: 100%;
            background: radial-gradient(ellipse at center, rgba(255,255,255,0.3) 0%, transparent 70%);
        }

        .register-header h1 {
            color: white;
            font-size: 30px;
            font-weight: 800;
            margin-bottom: 8px;
            position: relative;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .register-header p {
            color: rgba(255,255,255,0.9);
            font-size: 15px;
            position: relative;
            font-weight: 500;
        }

        .register-icon {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 15px 35px rgba(255, 107, 126, 0.35);
            position: relative;
            animation: iconPulse 2s ease-in-out infinite;
        }

        @keyframes iconPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .register-icon i {
            font-size: 36px;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .register-body {
            padding: 40px;
        }

        .error-message {
            background: linear-gradient(135deg, #fff5f5 0%, #ffe8e8 100%);
            border: 2px solid #ffcdd2;
            color: #c62828;
            padding: 16px 20px;
            border-radius: 14px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-8px); }
            40%, 80% { transform: translateX(8px); }
        }

        .error-message i {
            font-size: 22px;
            color: #e53935;
        }

        .error-message span {
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--primary);
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 16px 18px;
            border: 2.5px solid #e8e8e8;
            border-radius: 14px;
            font-size: 15px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #fafafa;
            color: #1A2B6D;
            font-weight: 500;
        }

        .form-group input::placeholder {
            color: #a0a0a0;
            font-weight: 400;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--secondary);
            background: white;
            box-shadow: 0 0 0 5px rgba(255, 140, 88, 0.15), 0 10px 30px rgba(255, 107, 126, 0.1);
            transform: translateY(-3px);
        }

        .form-group input.error,
        .form-group select.error {
            border-color: #ef4444;
            background: #fef2f2;
        }

        .form-group i.input-icon {
            position: absolute;
            right: 18px;
            top: 45px;
            color: #b0b0b0;
            transition: all 0.3s;
            pointer-events: none;
            font-size: 18px;
        }

        .form-group input:focus + i.input-icon {
            color: var(--secondary);
            transform: scale(1.1);
        }

        .password-strength {
            margin-top: 10px;
            height: 5px;
            background: #f0f0f0;
            border-radius: 3px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 3px;
        }

        .password-strength-bar.weak {
            width: 33%;
            background: linear-gradient(90deg, #ef4444, #f87171);
        }

        .password-strength-bar.medium {
            width: 66%;
            background: linear-gradient(90deg, #f59e0b, #fbbf24);
        }

        .password-strength-bar.strong {
            width: 100%;
            background: linear-gradient(90deg, var(--secondary), var(--accent));
        }

        .form-hint {
            font-size: 12px;
            color: #888;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .role-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 12px;
        }

        .role-option {
            position: relative;
        }

        .role-option input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .role-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 25px 20px;
            border: 3px solid #e8e8e8;
            border-radius: 18px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: center;
            background: #fafafa;
        }

        .role-card:hover {
            border-color: var(--secondary);
            background: linear-gradient(135deg, rgba(255, 140, 88, 0.08) 0%, rgba(255, 107, 126, 0.08) 100%);
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(255, 140, 88, 0.2);
        }

        .role-option input:checked + .role-card {
            border-color: var(--secondary);
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            color: white;
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(255, 107, 126, 0.4);
        }

        .role-card i {
            font-size: 40px;
            margin-bottom: 12px;
            color: var(--secondary);
            transition: all 0.3s;
        }

        .role-option input:checked + .role-card i {
            color: white;
            transform: scale(1.15);
        }

        .role-card span {
            font-weight: 700;
            font-size: 15px;
            color: var(--primary);
            transition: color 0.3s;
        }

        .role-option input:checked + .role-card span {
            color: white;
        }

        .submit-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            box-shadow: 0 8px 25px rgba(255, 107, 126, 0.4);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .submit-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 40px rgba(255, 107, 126, 0.5);
        }

        .submit-btn:active {
            transform: translateY(-2px);
        }

        .submit-btn i {
            font-size: 20px;
        }

        .login-link {
            text-align: center;
            margin-top: 28px;
            padding-top: 28px;
            border-top: 2px dashed #e8e8e8;
            color: #666;
            font-size: 14px;
            font-weight: 500;
        }

        .login-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s;
            position: relative;
        }

        .login-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary);
            transition: width 0.3s;
        }

        .login-link a:hover {
            color: var(--secondary);
        }

        .login-link a:hover::after {
            width: 100%;
        }

        .decorative-circle {
            position: absolute;
            border-radius: 50%;
            opacity: 0.6;
            z-index: 0;
        }

        .decorative-circle.c1 {
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, var(--secondary) 0%, transparent 70%);
            top: -100px;
            right: -100px;
            animation: float 8s ease-in-out infinite;
        }

        .decorative-circle.c2 {
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, var(--accent) 0%, transparent 70%);
            bottom: -50px;
            left: -50px;
            animation: float 6s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            50% { transform: translate(20px, -20px) rotate(10deg); }
        }

        @media (max-width: 480px) {
            .register-container {
                border-radius: 20px;
            }
            
            .register-header {
                padding: 28px 24px;
            }
            
            .register-body {
                padding: 28px 24px;
            }
            
            .register-header h1 {
                font-size: 26px;
            }
            
            .role-selector {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="decorative-circle c1"></div>
    <div class="decorative-circle c2"></div>
    
    <div class="register-container">
        <div class="register-header">
            <div class="register-icon">
                <img src="../assets/images/Logo1.jpeg" alt="Marelle" style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%;">
            </div>
            <h1>Créer un compte</h1>
            <p>Rejoignez la plateforme Marelle</p>
        </div>
        
        <div class="register-body">
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($errors[0]); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="../api/register_handler_v2.php" id="registerForm">
                <div class="form-group">
                    <label for="name">Nom complet</label>
                    <input 
                        id="name" 
                        name="name" 
                        type="text" 
                        required 
                        placeholder="ex: Jean Dupont" 
                        value="<?php echo htmlspecialchars($form_data['name']); ?>"
                        autocomplete="name"
                    >
                    <i class="fas fa-user input-icon"></i>
                </div>

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input 
                        id="email" 
                        name="email" 
                        type="email" 
                        required 
                        placeholder="votre@email.com" 
                        value="<?php echo htmlspecialchars($form_data['email']); ?>"
                        autocomplete="email"
                    >
                    <i class="fas fa-envelope input-icon"></i>
                </div>

                <div class="form-group">
                    <label for="birthday">Date de naissance</label>
                    <input 
                        id="birthday" 
                        name="birthday" 
                        type="date" 
                        placeholder="Sélectionnez votre date d'anniversaire"
                        value="<?php echo htmlspecialchars($form_data['birthday']); ?>"
                        autocomplete="bday"
                    >
                    <i class="fas fa-calendar input-icon"></i>
                    <div class="form-hint">
                        <i class="fas fa-info-circle"></i>
                        Cette information est facultative
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input 
                        id="password" 
                        name="password" 
                        type="password" 
                        required 
                        placeholder="••••••••" 
                        minlength="6"
                        autocomplete="new-password"
                        oninput="checkPasswordStrength(this.value)"
                    >
                    <i class="fas fa-lock input-icon"></i>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="form-hint">
                        <i class="fas fa-shield-alt"></i>
                        Minimum 6 caractères
                    </div>
                </div>

                <div class="form-group">
                    <label>Vous êtes</label>
                    <div class="role-selector">
                        <div class="role-option">
                            <input type="radio" id="roleStudent" name="role" value="student" <?php echo ($form_data['role'] === 'student') ? 'checked' : ''; ?> required>
                            <label class="role-card" for="roleStudent">
                                <i class="fas fa-user-graduate"></i>
                                <span>Étudiant</span>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" id="roleTeacher" name="role" value="teacher" <?php echo ($form_data['role'] === 'teacher') ? 'checked' : ''; ?>>
                            <label class="role-card" for="roleTeacher">
                                <i class="fas fa-chalkboard-teacher"></i>
                                <span>Enseignant</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-hint" style="margin-top: 12px; color: #888;">
                        <i class="fas fa-info-circle"></i>
                        L'accès administrateur est réservé. Veuillez contacter l'administrateur système.
                    </div>
                </div>

                <button class="submit-btn" type="submit">
                    <i class="fas fa-user-plus"></i>
                    Créer mon compte
                </button>

                <div class="login-link">
                    Vous avez déjà un compte ? <a href="../auth/login.php">Se connecter</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('strengthBar');
            strengthBar.className = 'password-strength-bar';
            
            if (password.length === 0) {
                return;
            }
            
            if (password.length < 6) {
                strengthBar.classList.add('weak');
            } else if (password.length >= 6 && password.length < 10) {
                strengthBar.classList.add('medium');
            } else {
                strengthBar.classList.add('strong');
            }
        }

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const btn = this.querySelector('.submit-btn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription en cours...';
            btn.style.opacity = '0.85';
        });
    </script>
</body>
</html>
