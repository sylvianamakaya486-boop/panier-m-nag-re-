<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

// Récupérer les commandes du client
$stmt = $pdo->prepare("SELECT * FROM commandes WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$commandes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon espace - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Panier Ménagère</a>
        <div>
            <span class="text-white">Bonjour <?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="../auth/logout.php" class="btn btn-sm btn-danger ms-3">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h1>Mon tableau de bord</h1>
    
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5>Catalogue</h5>
                    <a href="catalogue.php" class="text-white">Voir les produits →</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5>Mes commandes</h5>
                    <a href="historique.php" class="text-white">Voir l'historique →</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-info mb-3">
                <div class="card-body">
                    <h5>Mon profil</h5>
                    <a href="profil.php" class="text-white">Modifier →</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mt-4">
        <div class="card-header">
            <h4>Mes dernières commandes</h4>
        </div>
        <div class="card-body">
            <?php if(count($commandes) > 0): ?>
                <table class="table table-bordered">
                    <thead>
                        <tr><th>N°</th><th>Date</th><th>Total</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($commandes as $c): ?>
                        <tr>
                            <td>#<?= $c['id'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                            <td><?= number_format($c['total'], 0) ?> FCFA</td>
                            <td><?= $c['statut'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune commande pour le moment.</p>
                <a href="catalogue.php" class="btn btn-primary">Commander maintenant</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>