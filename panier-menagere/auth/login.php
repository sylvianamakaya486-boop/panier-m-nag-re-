<?php
require_once '../config/db.php';

// Si déjà connecté, rediriger
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
    } elseif ($_SESSION['user_role'] === 'employee') {
        header("Location: ../employee/dashboard.php");
    } else {
        header("Location: ../client/dashboard.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND actif = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Vérifier si le mot de passe est déjà haché
            $password_valid = false;
            
            // Méthode 1: Vérifier avec password_verify (mot de passe haché)
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            }
            // Méthode 2: Comparaison directe (mot de passe en clair dans BDD)
            elseif ($password === $user['password']) {
                $password_valid = true;
                // Mettre à jour avec un mot de passe haché
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$hashed, $user['id']]);
            }
            
            if ($password_valid) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                // Redirection selon le rôle
                if ($user['role'] === 'admin') {
                    header("Location: ../admin/dashboard.php");
                } elseif ($user['role'] === 'employee') {
                    header("Location: ../employee/dashboard.php");
                } else {
                    header("Location: ../client/dashboard.php");
                }
                exit();
            } else {
                $error = "Email ou mot de passe incorrect";
            }
        } else {
            $error = "Email ou mot de passe incorrect";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Panier de la Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 45px 40px;
            max-width: 450px;
            margin: auto;
        }
        .login-card h2 {
            color: #1e3a5f;
            text-align: center;
            margin-bottom: 30px;
        }
        .btn-login {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            color: white;
            width: 100%;
            padding: 12px;
            border-radius: 50px;
            font-weight: bold;
            border: none;
        }
        .btn-login:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-card">
            <h2><i class="fas fa-shopping-basket"></i> Connexion</h2>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                
                <div class="text-end mb-3">
                     <a href="forgot_password.php">Mot de passe oublié ?</a>
                </div>
                <button type="submit" class="btn btn-login">Se connecter</button>
            </form>
            
            <div class="text-center mt-3">
                <a href="register.php">Pas encore de compte ? S'inscrire</a>
                <br>
                <a href="../index.php">Retour à l'accueil</a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>