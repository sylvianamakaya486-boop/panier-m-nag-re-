<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

// Vérifier que le panier n'est pas vide
if (empty($_SESSION['panier'])) {
    header("Location: panier.php");
    exit();
}

// Récupérer les adresses du client
$stmt = $pdo->prepare("SELECT * FROM adresses WHERE user_id = ? ORDER BY est_principale DESC");
$stmt->execute([$_SESSION['user_id']]);
$adresses = $stmt->fetchAll();

// Récupérer l'adresse par défaut du profil
$stmt = $pdo->prepare("SELECT adresse FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$error = '';

// Traitement de la commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adresse_id = (int)$_POST['adresse_id'];
    $notes = trim($_POST['notes'] ?? '');
    $total = 0;
    
    foreach ($_SESSION['panier'] as $item) {
        $total += $item['prix'] * $item['quantite'];
    }
    
    if ($adresse_id <= 0) {
        $error = "Veuillez sélectionner une adresse de livraison";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Créer la commande
            $stmt = $pdo->prepare("INSERT INTO commandes (user_id, adresse_id, total, notes, statut) VALUES (?, ?, ?, ?, 'en_attente')");
            $stmt->execute([$_SESSION['user_id'], $adresse_id, $total, $notes]);
            $commande_id = $pdo->lastInsertId();
            
            // Ajouter les produits
            $stmt = $pdo->prepare("INSERT INTO commande_items (commande_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
            foreach ($_SESSION['panier'] as $produit_id => $item) {
                $stmt->execute([$commande_id, $produit_id, $item['quantite'], $item['prix']]);
            }
            
            $pdo->commit();
            
            // Vider le panier
            $_SESSION['panier'] = [];
            
            $_SESSION['flash_message'] = "Commande validée avec succès !";
            $_SESSION['flash_type'] = "success";
            header("Location: commande_success.php?id=" . $commande_id);
            exit();
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de la validation de la commande";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation commande - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .summary-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            position: sticky;
            top: 20px;
        }
        .address-card {
            border: 2px solid #dee2e6;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .address-card:hover {
            border-color: #007bff;
            background: #f8f9fa;
        }
        .address-card.selected {
            border-color: #28a745;
            background: #e8f5e9;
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
    <h1 class="mb-4"><i class="fas fa-check-circle me-2"></i>Validation de commande</h1>
    
    <?php if($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Adresse de livraison</h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="orderForm">
                        <?php if(count($adresses) > 0): ?>
                            <?php foreach($adresses as $a): ?>
                                <div class="address-card <?= $a['est_principale'] ? 'selected' : '' ?>" onclick="selectAddress(<?= $a['id'] ?>)">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="adresse_id" id="addr_<?= $a['id'] ?>" value="<?= $a['id'] ?>" <?= $a['est_principale'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="addr_<?= $a['id'] ?>">
                                            <strong><?= htmlspecialchars($a['ville']) ?></strong> - <?= htmlspecialchars($a['quartier']) ?>
                                            <?php if($a['est_principale']): ?>
                                                <span class="badge bg-success ms-2">Principale</span>
                                            <?php endif; ?>
                                        </label>
                                        <p class="mb-0 text-muted small mt-1"><?= nl2br(htmlspecialchars($a['adresse_ligne1'])) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <?php if(!empty($user['adresse'])): ?>
                            <div class="alert alert-info mt-2">
                                <i class="fas fa-info-circle me-2"></i>
                                Adresse depuis votre profil : <strong><?= htmlspecialchars($user['adresse']) ?></strong>
                                <br><small>Pour ajouter/modifier vos adresses, allez dans <a href="profil.php">Mon profil</a></small>
                            </div>
                        <?php endif; ?>
                        
                        <a href="profil.php" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fas fa-plus me-1"></i>Ajouter une adresse
                        </a>
                        
                        <div class="mt-4">
                            <label class="form-label">Instructions (optionnel)</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Instructions de livraison, sonnette, étage..."></textarea>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-5">
            <div class="summary-card">
                <h5>Récapitulatif de la commande</h5>
                <hr>
                <?php 
                $total = 0;
                foreach($_SESSION['panier'] as $item): 
                    $total += $item['prix'] * $item['quantite'];
                ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?= htmlspecialchars($item['nom']) ?> x <?= $item['quantite'] ?></span>
                        <span><?= number_format($item['prix'] * $item['quantite'], 0) ?> FCFA</span>
                    </div>
                <?php endforeach; ?>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <strong>Sous-total :</strong>
                    <strong><?= number_format($total, 0) ?> FCFA</strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Livraison :</span>
                    <span class="text-success">Gratuite</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <span class="h5">Total :</span>
                    <span class="h5 text-primary fw-bold"><?= number_format($total, 0) ?> FCFA</span>
                </div>
                
                <button type="submit" form="orderForm" class="btn btn-success w-100 py-2">
                    <i class="fas fa-check-circle me-2"></i>Confirmer la commande
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function selectAddress(id) {
        document.getElementById('addr_' + id).checked = true;
        // Retirer la classe selected de toutes les cartes
        document.querySelectorAll('.address-card').forEach(card => {
            card.classList.remove('selected');
        });
        // Ajouter la classe selected à la carte cliquée
        event.currentTarget.classList.add('selected');
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>