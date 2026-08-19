<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Récupérer les informations actuelles
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        
        if (empty($nom) || empty($prenom)) {
            $error = "Le nom et prénom sont obligatoires";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, telephone = ?, adresse = ? WHERE id = ?");
            if ($stmt->execute([$nom, $prenom, $telephone, $adresse, $user_id])) {
                $_SESSION['user_name'] = $prenom . ' ' . $nom;
                $success = "Informations mises à jour avec succès";
                // Recharger les données
                $user['nom'] = $nom;
                $user['prenom'] = $prenom;
                $user['telephone'] = $telephone;
                $user['adresse'] = $adresse;
            } else {
                $error = "Erreur lors de la mise à jour";
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (!password_verify($current_password, $user['password'])) {
            $error = "Mot de passe actuel incorrect";
        } elseif (strlen($new_password) < 6) {
            $error = "Le nouveau mot de passe doit contenir au moins 6 caractères";
        } elseif ($new_password !== $confirm_password) {
            $error = "Les nouveaux mots de passe ne correspondent pas";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user_id])) {
                $success = "Mot de passe modifié avec succès";
            } else {
                $error = "Erreur lors de la modification";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Mon profil - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        
        .navbar {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 12px 16px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        .navbar-brand { font-weight: 700; font-size: 1.2rem; color: white !important; }
        .navbar-brand i { margin-right: 8px; }
        .menu-toggle { background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; padding: 5px 10px; }
        .menu-toggle:hover { background: rgba(255,255,255,0.1); border-radius: 8px; }
        
        .btn-boutique {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            border-radius: 50px;
            padding: 6px 16px;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        .btn-boutique:hover { background: rgba(255,255,255,0.3); color: white; transform: translateY(-2px); }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #1e3a5f 0%, #0d1b2a 100%);
            z-index: 1050;
            transition: left 0.3s ease-in-out;
            box-shadow: 2px 0 15px rgba(0,0,0,0.2);
            overflow-y: auto;
        }
        .sidebar.open { left: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .sidebar-header h5 { color: white; margin: 0; font-weight: 600; }
        .sidebar-header p { color: rgba(255,255,255,0.7); font-size: 0.8rem; margin: 5px 0 0; }
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            margin: 4px 10px;
            border-radius: 12px;
        }
        .sidebar-link i { width: 28px; font-size: 1.1rem; margin-right: 12px; }
        .sidebar-link:hover { background: rgba(44,125,160,0.5); color: white; }
        .sidebar-link.active { background: linear-gradient(135deg, #2c7da0 0%, #1e3a5f 100%); color: white; }
        .sidebar-divider { height: 1px; background: rgba(255,255,255,0.1); margin: 10px 20px; }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1040;
            display: none;
        }
        .sidebar-overlay.show { display: block; }
        
        .main-content { margin-top: 70px; padding: 16px; }
        
        .card-custom {
            border: none;
            border-radius: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            background: white;
        }
        .card-custom .card-header {
            background: white;
            border-bottom: 1px solid #e0e0e0;
            padding: 16px 20px;
            font-weight: 600;
            border-radius: 20px 20px 0 0;
        }
        
        .info-card {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            border-radius: 20px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
        }
        
        .form-control:focus {
            border-color: #2c7da0;
            box-shadow: 0 0 0 3px rgba(44,125,160,0.1);
        }
        
        @media (min-width: 992px) {
            .menu-toggle { display: none; }
            .sidebar { left: 0 !important; width: 260px; }
            .main-content { margin-left: 260px; padding: 20px; }
            .sidebar-overlay { display: none !important; }
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="container-fluid">
        <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-shopping-basket"></i> Panier Ménagère</a>
        <div class="d-flex align-items-center gap-2">
            <a href="../client/catalogue.php" class="btn-boutique d-none d-md-inline-block">
                <i class="fas fa-store me-1"></i> Boutique
            </a>
            <div class="dropdown">
                <button class="btn btn-link text-white dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user-circle fa-lg"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text"><?= htmlspecialchars($_SESSION['user_name']) ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user-edit me-2"></i>Mon profil</a></li>
                    <li><a class="dropdown-item" href="../client/catalogue.php" target="_blank"><i class="fas fa-store me-2"></i>Voir la boutique</a></li>
                    <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-crown me-2"></i>Administration</h5>
        <p>Panier de la Ménagère</p>
    </div>
    <nav>
        <a href="dashboard.php" class="sidebar-link">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="../client/catalogue.php" target="_blank" class="sidebar-link">
            <i class="fas fa-store"></i> Voir la boutique
        </a>
        <div class="sidebar-divider"></div>
        <a href="produits.php" class="sidebar-link">
            <i class="fas fa-box"></i> Produits
        </a>
        <a href="stocks.php" class="sidebar-link">
            <i class="fas fa-warehouse"></i> Stocks
        </a>
        <a href="commandes.php" class="sidebar-link">
            <i class="fas fa-shopping-cart"></i> Commandes
        </a>
        <a href="livraisons.php" class="sidebar-link">
            <i class="fas fa-truck"></i> Livraisons
        </a>
        <a href="utilisateurs.php" class="sidebar-link">
            <i class="fas fa-users"></i> Utilisateurs
        </a>
        <div class="sidebar-divider"></div>
        <a href="profil.php" class="sidebar-link active">
            <i class="fas fa-user-circle"></i> Mon profil
        </a>
    </nav>
</div>

<!-- Main Content -->
<div class="main-content">
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <!-- Info administrateur -->
    <div class="info-card">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-25 rounded-circle p-3">
                <i class="fas fa-user-shield fa-2x"></i>
            </div>
            <div>
                <h4 class="mb-0"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h4>
                <p class="mb-0 opacity-75"><i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($user['email']) ?></p>
                <p class="mb-0 opacity-75"><i class="fas fa-tag me-1"></i> Administrateur</p>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Formulaire informations personnelles -->
        <div class="col-md-6">
            <div class="card-custom">
                <div class="card-header">
                    <i class="fas fa-user-edit me-2"></i> Informations personnelles
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($user['nom']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($user['prenom']) ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['email']) ?>" disabled readonly>
                            <small class="text-muted">L'email ne peut pas être modifié</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse</label>
                            <textarea name="adresse" class="form-control" rows="3"><?= htmlspecialchars($user['adresse'] ?? '') ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Enregistrer
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Formulaire changement mot de passe -->
        <div class="col-md-6">
            <div class="card-custom">
                <div class="card-header">
                    <i class="fas fa-key me-2"></i> Changer le mot de passe
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Mot de passe actuel</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                            <small class="text-muted">Minimum 6 caractères</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirmer le nouveau mot de passe</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-lock me-2"></i> Changer le mot de passe
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Accès rapides -->
    <div class="row">
        <div class="col-md-4">
            <a href="dashboard.php" class="text-decoration-none">
                <div class="card-custom text-center p-3">
                    <i class="fas fa-chart-line fa-2x text-primary mb-2"></i>
                    <h6 class="mb-0">Dashboard</h6>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="../client/catalogue.php" target="_blank" class="text-decoration-none">
                <div class="card-custom text-center p-3">
                    <i class="fas fa-store fa-2x text-success mb-2"></i>
                    <h6 class="mb-0">Voir la boutique</h6>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="../auth/logout.php" class="text-decoration-none" onclick="return confirm('Se déconnecter ?')">
                <div class="card-custom text-center p-3">
                    <i class="fas fa-sign-out-alt fa-2x text-danger mb-2"></i>
                    <h6 class="mb-0">Déconnexion</h6>
                </div>
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    function openSidebar() { sidebar.classList.add('open'); overlay.classList.add('show'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('show'); document.body.style.overflow = ''; }
    
    menuToggle.addEventListener('click', openSidebar);
    overlay.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar(); });
    if (window.innerWidth < 992) { document.querySelectorAll('.sidebar-link').forEach(link => link.addEventListener('click', closeSidebar)); }
</script>
</body>
</html>