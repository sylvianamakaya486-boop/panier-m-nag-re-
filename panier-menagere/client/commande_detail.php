<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

$commande_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($commande_id <= 0) {
    header("Location: historique.php");
    exit();
}

// Récupérer la commande
$stmt = $pdo->prepare("
    SELECT c.*, a.adresse_ligne1, a.adresse_ligne2, a.ville, a.quartier 
    FROM commandes c
    LEFT JOIN adresses a ON c.adresse_id = a.id
    WHERE c.id = ? AND c.user_id = ?
");
$stmt->execute([$commande_id, $_SESSION['user_id']]);
$commande = $stmt->fetch();

if (!$commande) {
    header("Location: historique.php");
    exit();
}

// Récupérer les produits de la commande
$stmt = $pdo->prepare("
    SELECT ci.*, p.nom, p.image 
    FROM commande_items ci
    JOIN produits p ON ci.produit_id = p.id
    WHERE ci.commande_id = ?
");
$stmt->execute([$commande_id]);
$items = $stmt->fetchAll();

// Récupérer la livraison si elle existe
$stmt = $pdo->prepare("
    SELECT l.*, u.nom, u.prenom, u.telephone 
    FROM livraisons l
    LEFT JOIN users u ON l.employe_id = u.id
    WHERE l.commande_id = ?
");
$stmt->execute([$commande_id]);
$livraison = $stmt->fetch();

$statut_text = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'en_livraison' => 'En livraison',
    'livree' => 'Livrée',
    'annulee' => 'Annulée'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail commande #<?= $commande_id ?> - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            display: inline-block;
        }
        .badge-en_attente { background-color: #ffc107; color: #000; }
        .badge-confirmee { background-color: #17a2b8; color: #fff; }
        .badge-en_livraison { background-color: #007bff; color: #fff; }
        .badge-livree { background-color: #28a745; color: #fff; }
        .badge-annulee { background-color: #dc3545; color: #fff; }
        
        .info-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            height: 100%;
        }
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-receipt me-2"></i>Détail commande #<?= $commande_id ?></h1>
        <a href="historique.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <div class="row">
        <!-- Informations commande -->
        <div class="col-md-6 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-info-circle me-2"></i>Informations commande</h5>
                <hr>
                <table class="table table-sm table-borderless">
                    <tr>
                        <th width="40%">Date de commande :</th>
                        <td><?= date('d/m/Y à H:i', strtotime($commande['created_at'])) ?></td>
                    </tr>
                    <tr>
                        <th>Statut :</th>
                        <td><span class="badge-status badge-<?= $commande['statut'] ?>"><?= $statut_text[$commande['statut']] ?></span></td>
                    </tr>
                    <tr>
                        <th>Total :</th>
                        <td class="h5 text-primary fw-bold"><?= number_format($commande['total'], 0) ?> FCFA</td>
                    </tr>
                    <?php if($commande['notes']): ?>
                    <tr>
                        <th>Instructions :</th>
                        <td><?= nl2br(htmlspecialchars($commande['notes'])) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        
        <!-- Adresse de livraison -->
        <div class="col-md-6 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-map-marker-alt me-2"></i>Adresse de livraison</h5>
                <hr>
                <p class="mb-1"><strong><?= htmlspecialchars($commande['ville'] ?? 'Non renseignée') ?></strong></p>
                <p class="text-muted"><?= nl2br(htmlspecialchars($commande['adresse_ligne1'] ?? '')) ?></p>
                <?php if($commande['quartier']): ?>
                    <p class="mb-0">Quartier : <?= htmlspecialchars($commande['quartier']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Suivi livraison -->
        <?php if($livraison): ?>
        <div class="col-md-12 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-truck me-2"></i>Suivi de livraison</h5>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Livreur :</strong> <?= htmlspecialchars($livraison['prenom'] . ' ' . $livraison['nom']) ?></p>
                        <p><strong>Téléphone :</strong> <?= htmlspecialchars($livraison['telephone'] ?? 'Non renseigné') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Statut :</strong> 
                            <?php
                            $livraison_statut = [
                                'assignee' => 'Assignée',
                                'en_cours' => 'En cours',
                                'terminee' => 'Terminée',
                                'retard' => 'En retard'
                            ];
                            echo $livraison_statut[$livraison['statut']] ?? $livraison['statut'];
                            ?>
                        </p>
                        <?php if($livraison['date_livraison']): ?>
                            <p><strong>Date livraison :</strong> <?= date('d/m/Y H:i', strtotime($livraison['date_livraison'])) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Produits commandés -->
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-box me-2"></i>Produits commandés</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produit</th>
                                    <th class="text-center">Quantité</th>
                                    <th class="text-center">Prix unitaire</th>
                                    <th class="text-center">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if(!empty($item['image']) && file_exists('../uploads/produits/' . $item['image'])): ?>
                                                <img src="../uploads/produits/<?= $item['image'] ?>" class="product-image">
                                            <?php else: ?>
                                                <i class="fas fa-image fa-2x text-muted"></i>
                                            <?php endif; ?>
                                            <strong><?= htmlspecialchars($item['nom']) ?></strong>
                                        </div>
                                    </td>
                                    <td class="text-center">x <?= $item['quantite'] ?></td>
                                    <td class="text-center"><?= number_format($item['prix_unitaire'], 0) ?> FCFA</td>
                                    <td class="text-center fw-bold"><?= number_format($item['prix_unitaire'] * $item['quantite'], 0) ?> FCFA</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">Total :</td>
                                    <td class="text-center fw-bold text-primary"><?= number_format($commande['total'], 0) ?> FCFA</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="col-md-12 mt-4 text-center">
            <?php if($commande['statut'] == 'livree'): ?>
                <a href="repasser_commande.php?id=<?= $commande_id ?>" class="btn btn-success" onclick="return confirm('Reproduire cette commande dans votre panier ?')">
                    <i class="fas fa-copy me-2"></i>Repasser cette commande
                </a>
            <?php elseif(in_array($commande['statut'], ['en_attente', 'confirmee'])): ?>
                <a href="annuler_commande.php?id=<?= $commande_id ?>" class="btn btn-danger" onclick="return confirm('Annuler cette commande ?')">
                    <i class="fas fa-times me-2"></i>Annuler cette commande
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>