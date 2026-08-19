<?php
require_once '../config/db.php';

// Vérifier si employé connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

// Récupérer les livraisons en cours
$stmt = $pdo->prepare("
    SELECT l.*, c.id as commande_id, c.total, c.user_id, c.notes,
           u.nom, u.prenom, u.email, u.telephone, u.adresse
    FROM livraisons l
    JOIN commandes c ON l.commande_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE l.employe_id = ? AND l.statut IN ('assignee', 'en_cours')
    ORDER BY l.created_at ASC
");
$stmt->execute([$_SESSION['user_id']]);
$livraisons_en_cours = $stmt->fetchAll();

// Récupérer l'historique des livraisons terminées
$stmt = $pdo->prepare("
    SELECT l.*, c.id as commande_id, c.total,
           u.nom, u.prenom, u.adresse
    FROM livraisons l
    JOIN commandes c ON l.commande_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE l.employe_id = ? AND l.statut = 'terminee'
    ORDER BY l.date_livraison DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$livraisons_terminees = $stmt->fetchAll();

// Statistiques
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut IN ('assignee', 'en_cours') THEN 1 ELSE 0 END) as en_cours,
        SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
    FROM livraisons WHERE employe_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes livraisons - Livreur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }
        .delivery-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        .delivery-card:hover {
            transform: translateY(-3px);
        }
        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        .badge-assignee { background-color: #ffc107; color: #000; }
        .badge-en_cours { background-color: #007bff; color: #fff; }
        .badge-terminee { background-color: #28a745; color: #fff; }
        .btn-action {
            padding: 8px 15px;
            border-radius: 25px;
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
    <h1 class="mb-4"><i class="fas fa-truck me-2"></i>Mes livraisons</h1>
    
    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number text-primary"><?= $stats['total'] ?? 0 ?></div>
                <div class="stat-label">Total livraisons</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number text-warning"><?= $stats['en_cours'] ?? 0 ?></div>
                <div class="stat-label">En cours</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number text-success"><?= $stats['terminees'] ?? 0 ?></div>
                <div class="stat-label">Terminées</div>
            </div>
        </div>
    </div>
    
    <!-- Livraisons en cours -->
    <h3 class="mb-3"><i class="fas fa-clock me-2"></i>Livraisons en cours</h3>
    <?php if(count($livraisons_en_cours) > 0): ?>
        <div class="row">
            <?php foreach($livraisons_en_cours as $l): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card delivery-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title text-primary mb-0">Commande #<?= $l['commande_id'] ?></h5>
                                <span class="badge-status badge-<?= $l['statut'] ?>">
                                    <?= $l['statut'] == 'assignee' ? 'À livrer' : 'En cours' ?>
                                </span>
                            </div>
                            <hr>
                            <p class="mb-1">
                                <i class="fas fa-user me-2"></i>
                                <strong><?= htmlspecialchars($l['prenom'] . ' ' . $l['nom']) ?></strong>
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-phone me-2"></i>
                                <?= htmlspecialchars($l['telephone'] ?? 'Non renseigné') ?>
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-map-marker-alt me-2"></i>
                                <?= htmlspecialchars(substr($l['adresse'], 0, 50)) ?>...
                            </p>
                            <p class="mb-2">
                                <i class="fas fa-money-bill-wave me-2"></i>
                                <strong><?= number_format($l['total'], 0) ?> FCFA</strong>
                            </p>
                            <?php if($l['notes']): ?>
                                <div class="alert alert-info small p-2 mb-2">
                                    <i class="fas fa-info-circle me-1"></i>
                                    <?= htmlspecialchars(substr($l['notes'], 0, 60)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex gap-2 mt-3">
                                <?php if($l['statut'] == 'assignee'): ?>
                                    <a href="update_livraison.php?id=<?= $l['id'] ?>&action=start" class="btn btn-primary btn-sm btn-action w-100" onclick="return confirm('Démarrer cette livraison ?')">
                                        <i class="fas fa-play me-1"></i>Démarrer
                                    </a>
                                <?php else: ?>
                                    <a href="update_livraison.php?id=<?= $l['id'] ?>&action=complete" class="btn btn-success btn-sm btn-action w-100" onclick="return confirm('Marquer comme livrée ?')">
                                        <i class="fas fa-check me-1"></i>Livrée
                                    </a>
                                <?php endif; ?>
                                <a href="livraison_detail.php?id=<?= $l['id'] ?>" class="btn btn-outline-secondary btn-sm btn-action">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">
            <i class="fas fa-check-circle fa-2x mb-2"></i>
            <p>Aucune livraison en cours pour le moment.</p>
        </div>
    <?php endif; ?>
    
    <!-- Historique des livraisons -->
    <h3 class="mb-3 mt-4"><i class="fas fa-history me-2"></i>Historique des livraisons</h3>
    <?php if(count($livraisons_terminees) > 0): ?>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Commande</th>
                                <th>Client</th>
                                <th>Adresse</th>
                                <th>Total</th>
                                <th>Date livraison</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($livraisons_terminees as $l): ?>
                                <tr>
                                    <td>#<?= $l['commande_id'] ?></td>
                                    <td><?= htmlspecialchars($l['prenom'] . ' ' . $l['nom']) ?></td>
                                    <td><?= htmlspecialchars(substr($l['adresse'], 0, 30)) ?>...</td>
                                    <td><?= number_format($l['total'], 0) ?> FCFA</td>
                                    <td><?= date('d/m/Y H:i', strtotime($l['date_livraison'])) ?></td>
                                    <td><a href="livraison_detail.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-secondary text-center">
            <p>Aucune livraison terminée pour le moment.</p>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>