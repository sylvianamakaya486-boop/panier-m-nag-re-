<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

// Récupérer toutes les commandes du client
$stmt = $pdo->prepare("SELECT * FROM commandes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$commandes = $stmt->fetchAll();

// Récupérer les statistiques
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'livree' THEN 1 ELSE 0 END) as livrees,
        SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as annulees,
        SUM(total) as total_depense
    FROM commandes WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes commandes - Panier Ménagère</title>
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
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
        }
        .stat-label {
            color: #6c757d;
            font-size: 0.8rem;
        }
        .btn-action {
            padding: 5px 10px;
            font-size: 0.75rem;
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
            <a href="panier.php" class="btn btn-outline-light me-2 position-relative">
                <i class="fas fa-shopping-cart"></i> Panier
                <?php if(isset($_SESSION['panier']) && count($_SESSION['panier']) > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?= array_sum(array_column($_SESSION['panier'], 'quantite')) ?>
                    </span>
                <?php endif; ?>
            </a>
            <span class="text-white"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="../auth/logout.php" class="btn btn-sm btn-danger ms-3">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h1 class="mb-4"><i class="fas fa-history me-2"></i>Historique des commandes</h1>
    
    <!-- Message flash -->
    <?php if(isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show">
            <?= $_SESSION['flash_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>
    
    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number text-primary"><?= $stats['total'] ?? 0 ?></div>
                <div class="stat-label">Total commandes</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number text-success"><?= $stats['livrees'] ?? 0 ?></div>
                <div class="stat-label">Commandes livrées</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number text-warning"><?= $stats['en_attente'] ?? 0 ?></div>
                <div class="stat-label">En attente</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number text-info"><?= number_format($stats['total_depense'] ?? 0, 0) ?> FCFA</div>
                <div class="stat-label">Total dépensé</div>
            </div>
        </div>
    </div>
    
    <?php if(count($commandes) > 0): ?>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>N° commande</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($commandes as $c): ?>
                            <tr>
                                <td><strong>#<?= $c['id'] ?></strong></td>
                                <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                                <td><?= number_format($c['total'], 0) ?> FCFA</td>
                                <td>
                                    <?php
                                    $statut_text = [
                                        'en_attente' => 'En attente',
                                        'confirmee' => 'Confirmée',
                                        'en_livraison' => 'En livraison',
                                        'livree' => 'Livrée',
                                        'annulee' => 'Annulée'
                                    ];
                                    ?>
                                    <span class="badge-status badge-<?= $c['statut'] ?>">
                                        <?= $statut_text[$c['statut']] ?? $c['statut'] ?>
                                    </span>
                                 </td>
                                 <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a href="commande_detail.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary btn-action">
                                            <i class="fas fa-eye"></i> Détail
                                        </a>
                                        
                                        <?php if($c['statut'] == 'livree'): ?>
                                            <a href="repasser_commande.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-success btn-action" onclick="return confirm('Reproduire cette commande dans votre panier ?')">
                                                <i class="fas fa-copy"></i> Repasser
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if(in_array($c['statut'], ['en_attente', 'confirmee'])): ?>
                                            <a href="annuler_commande.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger btn-action" onclick="return confirm('Annuler cette commande ?')">
                                                <i class="fas fa-times"></i> Annuler
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                 </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card text-center p-5">
            <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
            <h4>Aucune commande</h4>
            <p class="text-muted">Vous n'avez pas encore passé de commande.</p>
            <a href="catalogue.php" class="btn btn-primary">
                <i class="fas fa-store me-2"></i>Commander maintenant
            </a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>