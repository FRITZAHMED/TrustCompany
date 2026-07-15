<?php
// Page de visualisation d'un cours PDF
require_once __DIR__ . '/../includes/bootstrap.php';

Auth::init($pdo);

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pdf_path = isset($_GET['file']) ? $_GET['file'] : '';
$course_title = isset($_GET['title']) ? $_GET['title'] : 'Cours PDF';

// Nettoyer le chemin
$pdf_path = htmlspecialchars($pdf_path);

// Vérifier que le fichier existe
if (empty($pdf_path) || !file_exists($pdf_path)) {
    die('Fichier PDF non trouvé.');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course_title); ?> - Marelle</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #1A2B6D;
            min-height: 100vh;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #1A2B6D 0%, #2d4a9e 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
        }
        .logo {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
        }
        .header-title {
            font-size: 20px;
            font-weight: 600;
        }
        .header-actions {
            display: flex;
            gap: 15px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #FF8C58, #FF6B7E);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,107,126,0.4);
        }
        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        .btn-outline:hover {
            background: white;
            color: #1A2B6D;
        }
        
        /* PDF Container */
        .pdf-container {
            width: 100%;
            height: calc(100vh - 72px);
            background: #525659;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            overflow: auto;
            padding: 0;
        }
        .pdf-viewer {
            width: 100%;
            height: 100%;
            background: white;
            box-shadow: none;
            border-radius: 0;
            overflow: hidden;
        }
        .pdf-viewer iframe, 
        .pdf-viewer object, 
        .pdf-viewer embed {
            width: 100%;
            height: 100%;
            border: none;
        }
        
        /* Error state */
        .error-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: calc(100vh - 72px);
            color: white;
            text-align: center;
            padding: 40px;
        }
        .error-container i {
            font-size: 60px;
            margin-bottom: 20px;
            color: #FF6B7E;
        }
        .error-container h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .error-container p {
            opacity: 0.8;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <img src="../assets/images/Logo1.jpeg" alt="Marelle" class="logo">
            <span class="header-title"><?php echo htmlspecialchars($course_title); ?></span>
        </div>
        <div class="header-actions">
            <a href="<?php echo htmlspecialchars($pdf_path); ?>" download class="btn btn-outline">
                <i class="fas fa-download"></i> Télécharger
            </a>
            <a href="javascript:window.close()" class="btn btn-primary">
                <i class="fas fa-times"></i> Fermer
            </a>
        </div>
    </header>

    <!-- PDF Viewer -->
    <div class="pdf-container">
        <div class="pdf-viewer">
            <embed src="<?php echo htmlspecialchars($pdf_path); ?>" 
                   type="application/pdf"
                   title="<?php echo htmlspecialchars($course_title); ?>"
                   width="100%" 
                   height="100%" 
                   internalinstanceid="0" />
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
