<?php
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    
    if (empty($email)) {
        $error = "Veuillez entrer votre email";
    } else {
        // Vérifier si l'email existe
        $stmt = $pdo->prepare("SELECT id, nom, prenom FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Générer un token unique
            $token = bin2hex(random_bytes(32));
            $expire_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Supprimer les anciens tokens
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $stmt->execute([$email]);
            
            // Insérer le nouveau token
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expire_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token, $expire_at]);
            
            // Lien de réinitialisation
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token . "&email=" . urlencode($email);
            
            $success = "Un lien a été généré.<br>
                       <div class='alert alert-info mt-2' style='word-break: break-all; font-size: 12px;'>
                       <strong>Cliquez ici :</strong><br>
                       <a href='$reset_link' style='font-size: 11px; word-break: break-all; display: inline-block;'>$reset_link</a>
                       </div>";
        } else {
            $success = "vous recevrez un lien de réinitialisation.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - Panier de la Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .forgot-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 45px 40px;
            max-width: 450px;
            margin: auto;
        }
        .forgot-card h2 {
            color: #1e3a5f;
            text-align: center;
            margin-bottom: 20px;
        }
        .btn-reset {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            color: white;
            width: 100%;
            padding: 12px;
            border-radius: 50px;
            font-weight: bold;
            border: none;
        }
        .btn-reset:hover {
            transform: translateY(-2px);
        }
        /* Style pour le lien qui ne déborde pas */
        .word-break {
            word-break: break-all;
            overflow-wrap: break-word;
            font-size: 11px;
        }
        .alert-info a {
            font-size: 11px;
            word-break: break-all;
            display: inline-block;
            max-width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="forgot-card">
            <h2><i class="fas fa-key"></i> Mot de passe oublié</h2>
            <p class="text-muted text-center mb-4">Entrez votre email pour réinitialiser votre mot de passe</p>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
                <div class="text-center mt-3">
                    <a href="login.php">Retour à la connexion</a>
                </div>
            <?php else: ?>
                <?php if($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <button type="submit" class="btn btn-reset">
                        <i class="fas fa-paper-plane"></i> Envoyer le lien
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <a href="login.php">Retour à la connexion</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>