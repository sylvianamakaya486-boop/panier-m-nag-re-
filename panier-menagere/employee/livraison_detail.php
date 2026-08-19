<?php
require_once '../config/db.php';

// Vérifier si employé connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

$livraison_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($livraison_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les détails de la livraison
$stmt = $pdo->prepare("
    SELECT l.*, c.id as commande_id, c.total, c.notes, c.created_at as commande_date,
           u.nom, u.prenom, u.email, u.telephone, u.adresse,
           a.adresse_ligne1, a.adresse_ligne2, a.ville, a.quartier
    FROM livraisons l
    JOIN commandes c ON l.commande_id = c.id
    JOIN users u ON c.user_id = u.id
    LEFT JOIN adresses a ON c.adresse_id = a.id
    WHERE l.id = ? AND l.employe_id = ?
");
$stmt->execute([$livraison_id, $_SESSION['user_id']]);
$livraison = $stmt->fetch();

if (!$livraison) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les produits de la commande
$stmt = $pdo->prepare("
    SELECT ci.*, p.nom, p.image
    FROM commande_items ci
    JOIN produits p ON ci.produit_id = p.id
    WHERE ci.commande_id = ?
");
$stmt->execute([$livraison['commande_id']]);
$items = $stmt->fetchAll();

$statut_text = [
    'assignee' => 'À livrer',
    'en_cours' => 'En cours de livraison',
    'terminee' => 'Livrée',
    'retard' => 'En retard'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail livraison #<?= $livraison_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .info-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            height: 100%;
        }
        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        .badge-assignee { background-color: #ffc107; color: #000; }
        .badge-en_cours { background-color: #007bff; color: #fff; }
        .badge-terminee { background-color: #28a745; color: #fff; }
        .product-image {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-truck"></i> Panier Ménagère - Livreur
        </a>
        <div>
            <span class="text-white"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="../auth/logout.php" class="btn btn-sm btn-danger ms-3">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-truck me-2"></i>Détail livraison #<?= $livraison_id ?></h1>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <div class="row">
        <!-- Statut et actions -->
        <div class="col-md-12 mb-4">
            <div class="info-card text-center">
                <h3>Statut : 
                    <span class="badge-status badge-<?= $livraison['statut'] ?>">
                        <?= $statut_text[$livraison['statut']] ?>
                    </span>
                </h3>
                <?php if($livraison['statut'] == 'assignee'): ?>
                    <a href="update_livraison.php?id=<?= $livraison_id ?>&action=start" class="btn btn-primary mt-2" onclick="return confirm('Démarrer cette livraison ?')">
                        <i class="fas fa-play me-2"></i>Démarrer la livraison
                    </a>
                <?php elseif($livraison['statut'] == 'en_cours'): ?>
                    <a href="update_livraison.php?id=<?= $livraison_id ?>&action=complete" class="btn btn-success mt-2" onclick="return confirm('Marquer comme livrée ?')">
                        <i class="fas fa-check me-2"></i>Marquer comme livrée
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Infos client -->
        <div class="col-md-6 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-user me-2"></i>Informations client</h5>
                <hr>
                <p><strong>Nom :</strong> <?= htmlspecialchars($livraison['prenom'] . ' ' . $livraison['nom']) ?></p>
                <p><strong>Téléphone :</strong> <?= htmlspecialchars($livraison['telephone'] ?? 'Non renseigné') ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($livraison['email']) ?></p>
            </div>
        </div>
        
        <!-- Adresse de livraison -->
        <div class="col-md-6 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-map-marker-alt me-2"></i>Adresse de livraison</h5>
                <hr>
                <p><?= nl2br(htmlspecialchars($livraison['adresse_ligne1'] ?? $livraison['adresse'])) ?></p>
                <?php if($livraison['adresse_ligne2']): ?>
                    <p><?= htmlspecialchars($livraison['adresse_ligne2']) ?></p>
                <?php endif; ?>
                <p><strong>Ville :</strong> <?= htmlspecialchars($livraison['ville'] ?? '-') ?></p>
                <p><strong>Quartier :</strong> <?= htmlspecialchars($livraison['quartier'] ?? '-') ?></p>
            </div>
        </div>
        
        <!-- Informations commande -->
        <div class="col-md-6 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-receipt me-2"></i>Informations commande</h5>
                <hr>
                <p><strong>Commande n° :</strong> #<?= $livraison['commande_id'] ?></p>
                <p><strong>Date commande :</strong> <?= date('d/m/Y H:i', strtotime($livraison['commande_date'])) ?></p>
                <p><strong>Montant total :</strong> <?= number_format($livraison['total'], 0) ?> FCFA</p>
                <?php if($livraison['notes']): ?>
                    <p><strong>Instructions :</strong><br><?= nl2br(htmlspecialchars($livraison['notes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Produits -->
        <div class="col-md-6 mb-4">
            <div class="info-card">
                <h5><i class="fas fa-box me-2"></i>Produits à livrer</h5>
                <hr>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Produit</th><th class="text-center">Qté</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if(!empty($item['image']) && file_exists('../uploads/produits/' . $item['image'])): ?>
                                            <img src="../uploads/produits/<?= $item['image'] ?>" class="product-image">
                                        <?php else: ?>
                                            <i class="fas fa-image text-muted"></i>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($item['nom']) ?>
                                    </div>
                                </td>
                                <td class="text-center">x<?= $item['quantite'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>