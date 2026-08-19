<?php
require_once '../config/db.php';

$error = '';
$success = '';
$token_valid = false;
$email = '';

// Vérifier le token
$token = isset($_GET['token']) ? $_GET['token'] : (isset($_POST['token']) ? $_POST['token'] : '');
$email = isset($_GET['email']) ? $_GET['email'] : (isset($_POST['email']) ? $_POST['email'] : '');

if (!empty($token) && !empty($email)) {
    // Vérifier si le token est valide
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? AND used = 0 AND expire_at > NOW()");
    $stmt->execute([$email, $token]);
    $reset = $stmt->fetch();
    
    if ($reset) {
        $token_valid = true;
    } else {
        $error = "Lien invalide ou expiré. Veuillez refaire une demande.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($password)) {
        $error = "Veuillez entrer un mot de passe";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères";
    } elseif ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas";
    } else {
        // Hacher le nouveau mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Mettre à jour le mot de passe
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hashed_password, $email]);
        
        // Marquer le token comme utilisé
        $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE email = ? AND token = ?");
        $stmt->execute([$email, $token]);
        
        // Rediriger vers login avec message de succès
        header("Location: login.php?reset_success=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation - Panier de la Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .reset-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 45px 40px;
            max-width: 450px;
            margin: auto;
        }
        .reset-card h2 {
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
    </style>
</head>
<body>
    <div class="container">
        <div class="reset-card">
            <h2><i class="fas fa-lock"></i> Nouveau mot de passe</h2>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if($token_valid): ?>
                <p class="text-muted text-center mb-4">
                    Entrez votre nouveau mot de passe pour : <strong><?= htmlspecialchars($email) ?></strong>
                </p>
                
                <form method="POST" action="">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <small class="text-muted">Minimum 6 caractères</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-reset">
                        <i class="fas fa-save"></i> Réinitialiser
                    </button>
                </form>
            <?php elseif(empty($token) && empty($email)): ?>
                <div class="alert alert-warning">
                    <p>Aucun token fourni. Veuillez utiliser le lien reçu par email.</p>
                    <a href="forgot_password.php" class="btn btn-primary mt-2">Demander un nouveau lien</a>
                </div>
            <?php endif; ?>
            
            <div class="text-center mt-3">
                <a href="login.php">Retour à la connexion</a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>