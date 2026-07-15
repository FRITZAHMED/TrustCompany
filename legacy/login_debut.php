<?php
// récupérer une erreur provenant du backend si présente
$erreur = isset($_GET['error']) ? 'Email ou mot de passe incorrect' : '';

// charger les identifiants par défaut (fichier optionnel)
if (file_exists(__DIR__ . '/../api/config.php')) {
    require __DIR__ . '/../api/config.php';
}

$default_email = $default_email ?? '';
$default_password = $default_password ?? '';
?>



<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion | TicketSys</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS -->
    <link rel="stylesheet" href="/css/auth.css">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <style>
        @import url(./variable.css);

:root {
    --primary: var(--red-orange-color-wheel);
    --primary-light: hsl(15, 100%, 65%);
    --secondary: var(--ultramarine-blue);
    --dark: var(--oxford-blue);
    --dark-light: hsl(229, 84%, 18%);
    --text: var(--white);
    --text-secondary: var(--light-gray);
    --accent: var(--blue-crayola);
    --border-color: hsl(229, 30%, 25%);
    --success: hsl(120, 100%, 50%);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    height: 100vh;
    background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 50%, hsl(229, 84%, 20%) 100%);
    font-family: "Jost", "Arial", sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    color: var(--text);
    position: relative;
    overflow: hidden;
}

body::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 20% 50%, rgba(255, 107, 30, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(33, 150, 243, 0.1) 0%, transparent 50%);
    pointer-events: none;
}

/* Container */
.auth-container {
    animation: fadeIn 1s ease;
}

/* Card */
.auth-card {
    background-color: var(--dark-light);
    padding: 40px;
    width: 100%;
    max-width: 380px;
    border-radius: 15px;
    border: 2px solid var(--border-color);
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8),
                0 0 40px rgba(255, 107, 30, 0.1);
    animation: slideUp 0.8s ease;
    position: relative;
    z-index: 10;
    backdrop-filter: blur(10px);
}

.top img {
    width: 50%;
    height: 10vh;
    border-radius: 4px;
    padding: 10px;
}
.auth-card h2 {
    text-align: center;
    margin-bottom: 30px;
    color: var(--text);
    font-size: 28px;
    font-weight: 700;
    letter-spacing: 0.5px;
}

.auth-card h2 span {
    color: var(--primary);
    display: block;
    margin-top: 5px;
    font-size: 24px;
}

/* Inputs */
.input-group {
    position: relative;
    margin-bottom: 20px;
}

.input-group i {
    position: absolute;
    top: 50%;
    left: 14px;
    transform: translateY(-50%);
    color: var(--primary);
}

.input-group input {
    width: 100%;
    padding: 14px 14px 14px 45px;
    background-color: var(--dark);
    border: 2px solid var(--border-color);
    border-radius: 10px;
    color: var(--text);
    outline: none;
    transition: 0.3s ease;
    font-size: 14px;
}

.input-group input::placeholder {
    color: var(--text-secondary);
}

.input-group input:hover {
    border-color: var(--primary-light);
}

.input-group input:focus {
    border-color: var(--primary);
    background-color: hsl(229, 84%, 22%);
    box-shadow: 0 0 20px rgba(255, 107, 30, 0.3);
}

.input-group select {
    width: 100%;
    padding: 14px 14px 14px 45px;
    background-color: var(--dark);
    border: 2px solid var(--border-color);
    border-radius: 10px;
    color: var(--text);
    outline: none;
    transition: 0.3s ease;
    cursor: pointer;
    font-size: 14px;
}

.input-group select option {
    background-color: var(--dark);
    color: var(--text);
}

.input-group select:hover {
    border-color: var(--primary-light);
}

.input-group select:focus {
    border-color: var(--primary);
    background-color: hsl(229, 84%, 22%);
    box-shadow: 0 0 20px rgba(255, 107, 30, 0.3);
}

/* Button */
button {
    width: 100%;
    padding: 14px 20px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
    color: var(--white);
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    letter-spacing: 0.5px;
    box-shadow: 0 10px 25px rgba(255, 107, 30, 0.3);
}

button::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.2);
    transition: left 0.3s ease;
}

button:hover::before {
    left: 100%;
}

button:hover {
    background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
    transform: translateY(-2px);
    box-shadow: 0 15px 35px rgba(255, 107, 30, 0.4);
}

button:active {
    transform: translateY(0);
    box-shadow: 0 5px 15px rgba(255, 107, 30, 0.3);
}

/* Switch */
.switch {
    text-align: center;
    margin-top: 25px;
    font-size: 14px;
    color: var(--text-secondary);
}

.switch a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 700;
    transition: 0.3s ease;
    position: relative;
}

.switch a::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0;
    height: 2px;
    background: var(--primary);
    transition: width 0.3s ease;
}

.switch a:hover::after {
    width: 100%;
}

.switch a:hover {
    color: var(--primary-light);
}

/* Error */
.error {
    background-color: rgba(220, 53, 69, 0.15);
    color: hsl(0, 100%, 60%);
    padding: 14px 16px;
    border-radius: 10px;
    border-left: 4px solid hsl(0, 100%, 50%);
    text-align: center;
    margin-bottom: 15px;
    font-size: 14px;
    font-weight: 500;
    animation: slideDown 0.3s ease;
}

/* Success */
.success {
    background-color: rgba(76, 175, 80, 0.15);
    color: var(--success);
    padding: 14px 16px;
    border-radius: 10px;
    border-left: 4px solid var(--success);
    text-align: center;
    margin-bottom: 15px;
    font-size: 14px;
    font-weight: 500;
    animation: slideDown 0.3s ease;
}

/* Animations */
@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes pulse {
    0%, 100% {
        box-shadow: 0 0 20px rgba(255, 107, 30, 0.3);
    }
    50% {
        box-shadow: 0 0 40px rgba(255, 107, 30, 0.5);
    }
}
    </style>

<div class="auth-container">
    <form class="auth-card" action="../legacy/users.php" method="post">
        <h2 class="top"><img src="assets/images/logo.png" alt="Marelle"></h2>
        <?php if (!empty($erreur)): ?>
        <div class="error"><?php echo htmlspecialchars($erreur); ?></div>
        <?php endif; ?>
        <div class="input-group">
            <i class="bi bi-envelope"></i>
            <input type="email" name="email" placeholder="Email" required value="<?php echo htmlspecialchars($default_email); ?>">
        </div>

        <div class="input-group">
            <i class="bi bi-lock"></i>
            <input type="password" name="password" placeholder="password" required value="<?php echo htmlspecialchars($default_password); ?>">
        </div>
        <button type="submit"name="connexion">Se connecter</button>

    
    </form>
</div>

</body>
</html>