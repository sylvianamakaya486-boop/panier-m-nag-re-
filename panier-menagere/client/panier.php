<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

// Initialiser le panier
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update' && isset($_POST['quantites'])) {
        foreach ($_POST['quantites'] as $id => $qte) {
            if ($qte <= 0) {
                unset($_SESSION['panier'][$id]);
            } else {
                $_SESSION['panier'][$id]['quantite'] = (int)$qte;
            }
        }
        $_SESSION['flash_message'] = "Panier mis à jour";
        $_SESSION['flash_type'] = "success";
    }
    
    elseif ($action === 'remove' && isset($_POST['produit_id'])) {
        unset($_SESSION['panier'][(int)$_POST['produit_id']]);
        $_SESSION['flash_message'] = "Produit retiré du panier";
        $_SESSION['flash_type'] = "success";
    }
    
    elseif ($action === 'clear') {
        $_SESSION['panier'] = [];
        $_SESSION['flash_message'] = "Panier vidé";
        $_SESSION['flash_type'] = "success";
    }
    
    elseif ($action === 'checkout') {
        header("Location: validation.php");
        exit();
    }
    
    header("Location: panier.php");
    exit();
}

// Calcul du total
$total = 0;
foreach ($_SESSION['panier'] as $item) {
    $total += $item['prix'] * $item['quantite'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon panier - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .cart-item {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        .quantity-input {
            width: 70px;
            text-align: center;
        }
        .summary-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            position: sticky;
            top: 20px;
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
            <span class="text-white"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="../auth/logout.php" class="btn btn-sm btn-danger ms-3">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h1 class="mb-4"><i class="fas fa-shopping-cart me-2"></i>Mon panier</h1>
    
    <!-- Message flash -->
    <?php if(isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show">
            <?= $_SESSION['flash_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>
    
    <?php if(count($_SESSION['panier']) > 0): ?>
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update">
                            
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Produit</th>
                                        <th class="text-center">Prix unitaire</th>
                                        <th class="text-center">Quantité</th>
                                        <th class="text-center">Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($_SESSION['panier'] as $id => $item): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($item['nom']) ?></strong>
                                            </td>
                                            <td class="text-center"><?= number_format($item['prix'], 0) ?> FCFA</td>
                                            <td class="text-center">
                                                <input type="number" name="quantites[<?= $id ?>]" value="<?= $item['quantite'] ?>" min="1" max="99" class="form-control quantity-input d-inline-block">
                                            </td>
                                            <td class="text-center fw-bold"><?= number_format($item['prix'] * $item['quantite'], 0) ?> FCFA</td>
                                            <td class="text-center">
                                                <form method="POST" style="display:inline">
                                                    <input type="hidden" name="action" value="remove">
                                                    <input type="hidden" name="produit_id" value="<?= $id ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce produit ?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div class="d-flex justify-content-between mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-sync-alt me-2"></i>Mettre à jour
                                </button>
                                <form method="POST" onsubmit="return confirm('Vider tout le panier ?')">
                                    <input type="hidden" name="action" value="clear">
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="fas fa-trash-alt me-2"></i>Vider le panier
                                    </button>
                                </form>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="catalogue.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Continuer mes achats
                    </a>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="summary-card">
                    <h5>Récapitulatif</h5>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total articles :</span>
                        <strong><?= array_sum(array_column($_SESSION['panier'], 'quantite')) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Sous-total :</span>
                        <strong><?= number_format($total, 0) ?> FCFA</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Livraison :</span>
                        <strong class="text-success">Gratuite</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="h5">Total :</span>
                        <span class="h5 text-primary fw-bold"><?= number_format($total, 0) ?> FCFA</span>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="checkout">
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-check-circle me-2"></i>Valider ma commande
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card text-center p-5">
            <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
            <h4>Votre panier est vide</h4>
            <p class="text-muted">Découvrez nos produits et faites votre première commande !</p>
            <div>
                <a href="catalogue.php" class="btn btn-primary">
                    <i class="fas fa-store me-2"></i>Découvrir le catalogue
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>