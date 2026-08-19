<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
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

// Récupérer les adresses
$stmt = $pdo->prepare("SELECT * FROM adresses WHERE user_id = ? ORDER BY est_principale DESC, created_at DESC");
$stmt->execute([$user_id]);
$adresses = $stmt->fetchAll();

// Traitement modification profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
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
            $success = "Informations mises à jour";
            $user['nom'] = $nom;
            $user['prenom'] = $prenom;
            $user['telephone'] = $telephone;
            $user['adresse'] = $adresse;
        } else {
            $error = "Erreur lors de la mise à jour";
        }
    }
}

// Traitement changement mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!password_verify($current_password, $user['password'])) {
        $error = "Mot de passe actuel incorrect";
    } elseif (strlen($new_password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères";
    } elseif ($new_password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed, $user_id])) {
            $success = "Mot de passe modifié";
        } else {
            $error = "Erreur";
        }
    }
}

// Traitement ajout adresse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_address'])) {
    $adresse_ligne1 = trim($_POST['adresse_ligne1']);
    $adresse_ligne2 = trim($_POST['adresse_ligne2'] ?? '');
    $ville = trim($_POST['ville']);
    $quartier = trim($_POST['quartier']);
    $est_principale = isset($_POST['est_principale']) ? 1 : 0;
    
    if (empty($adresse_ligne1) || empty($ville)) {
        $error = "L'adresse et la ville sont obligatoires";
    } else {
        $stmt = $pdo->prepare("INSERT INTO adresses (user_id, adresse_ligne1, adresse_ligne2, ville, quartier, est_principale) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $adresse_ligne1, $adresse_ligne2, $ville, $quartier, $est_principale])) {
            if ($est_principale) {
                $stmt = $pdo->prepare("UPDATE adresses SET est_principale = 0 WHERE user_id = ? AND id != ?");
                $stmt->execute([$user_id, $pdo->lastInsertId()]);
            }
            $success = "Adresse ajoutée";
            // Recharger les adresses
            $stmt = $pdo->prepare("SELECT * FROM adresses WHERE user_id = ? ORDER BY est_principale DESC, created_at DESC");
            $stmt->execute([$user_id]);
            $adresses = $stmt->fetchAll();
        } else {
            $error = "Erreur";
        }
    }
}

// Traitement suppression adresse
if (isset($_GET['delete_address'])) {
    $adresse_id = (int)$_GET['delete_address'];
    $stmt = $pdo->prepare("SELECT est_principale FROM adresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$adresse_id, $user_id]);
    $addr = $stmt->fetch();
    
    if ($addr && !$addr['est_principale']) {
        $stmt = $pdo->prepare("DELETE FROM adresses WHERE id = ?");
        $stmt->execute([$adresse_id]);
        $success = "Adresse supprimée";
        // Recharger les adresses
        $stmt = $pdo->prepare("SELECT * FROM adresses WHERE user_id = ? ORDER BY est_principale DESC, created_at DESC");
        $stmt->execute([$user_id]);
        $adresses = $stmt->fetchAll();
    } else {
        $error = "Vous ne pouvez pas supprimer l'adresse principale";
    }
}

// Traitement définir adresse principale
if (isset($_GET['set_default'])) {
    $adresse_id = (int)$_GET['set_default'];
    $stmt = $pdo->prepare("SELECT id FROM adresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$adresse_id, $user_id]);
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE adresses SET est_principale = 0 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stmt = $pdo->prepare("UPDATE adresses SET est_principale = 1 WHERE id = ?");
        $stmt->execute([$adresse_id]);
        $success = "Adresse principale mise à jour";
        // Recharger les adresses
        $stmt = $pdo->prepare("SELECT * FROM adresses WHERE user_id = ? ORDER BY est_principale DESC, created_at DESC");
        $stmt->execute([$user_id]);
        $adresses = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            overflow: hidden;
        }
        .profile-card .card-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            font-weight: bold;
        }
        .profile-card .card-body {
            padding: 20px;
        }
        .address-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .address-card:hover {
            border-color: #007bff;
            background: #f8f9fa;
        }
        .address-card.principal {
            border-color: #28a745;
            background: #e8f5e9;
        }
        .btn-icon {
            padding: 5px 10px;
            margin: 2px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-shopping-basket"></i> Panier Ménagère
        </a>
        <div>
            <a href="panier.php" class="btn btn-outline-light me-2">
                <i class="fas fa-shopping-cart"></i> Panier
            </a>
            <span class="text-white"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="../auth/logout.php" class="btn btn-sm btn-danger ms-3">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h1 class="mb-4"><i class="fas fa-user-circle me-2"></i>Mon profil</h1>
    
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Informations personnelles -->
        <div class="col-md-6">
            <div class="profile-card">
                <div class="card-header">
                    <i class="fas fa-user me-2"></i>Informations personnelles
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
                            <label class="form-label">Adresse par défaut</label>
                            <textarea name="adresse" class="form-control" rows="2"><?= htmlspecialchars($user['adresse'] ?? '') ?></textarea>
                            <small class="text-muted">Cette adresse sera utilisée par défaut pour vos commandes</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Enregistrer
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Changement mot de passe -->
            <div class="profile-card">
                <div class="card-header">
                    <i class="fas fa-key me-2"></i>Changer le mot de passe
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
                            <input type="password" name="new_password" class="form-control" required>
                            <small class="text-muted">Minimum 6 caractères</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirmer le mot de passe</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-lock me-2"></i>Changer le mot de passe
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Adresses de livraison -->
        <div class="col-md-6">
            <div class="profile-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-map-marker-alt me-2"></i>Mes adresses de livraison</span>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                        <i class="fas fa-plus me-1"></i>Ajouter
                    </button>
                </div>
                <div class="card-body">
                    <?php if(count($adresses) > 0): ?>
                        <?php foreach($adresses as $a): ?>
                            <div class="address-card <?= $a['est_principale'] ? 'principal' : '' ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong><?= htmlspecialchars($a['ville']) ?></strong>
                                        <?php if($a['est_principale']): ?>
                                            <span class="badge bg-success ms-2">Principale</span>
                                        <?php endif; ?>
                                        <p class="mb-1 mt-2 small"><?= nl2br(htmlspecialchars($a['adresse_ligne1'])) ?></p>
                                        <?php if($a['adresse_ligne2']): ?>
                                            <p class="mb-1 small"><?= htmlspecialchars($a['adresse_ligne2']) ?></p>
                                        <?php endif; ?>
                                        <p class="mb-0 small text-muted">Quartier: <?= htmlspecialchars($a['quartier'] ?: '-') ?></p>
                                    </div>
                                    <div>
                                        <?php if(!$a['est_principale']): ?>
                                            <a href="?set_default=<?= $a['id'] ?>" class="btn btn-sm btn-outline-success btn-icon" title="Définir comme principale">
                                                <i class="fas fa-star"></i>
                                            </a>
                                            <a href="?delete_address=<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger btn-icon" onclick="return confirm('Supprimer cette adresse ?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-map-marker-alt fa-3x text-muted mb-3"></i>
                            <p>Aucune adresse enregistrée</p>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                                Ajouter ma première adresse
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout adresse -->
<div class="modal fade" id="addAddressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Ajouter une adresse</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="add_address" value="1">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Adresse *</label>
                        <input type="text" name="adresse_ligne1" class="form-control" required placeholder="Numéro et rue">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Complément</label>
                        <input type="text" name="adresse_ligne2" class="form-control" placeholder="Appartement, étage...">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ville *</label>
                            <input type="text" name="ville" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Quartier</label>
                            <input type="text" name="quartier" class="form-control">
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="est_principale" name="est_principale">
                        <label class="form-check-label" for="est_principale">
                            Définir comme adresse principale
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>