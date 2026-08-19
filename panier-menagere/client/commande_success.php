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
$stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = ? AND user_id = ?");
$stmt->execute([$commande_id, $_SESSION['user_id']]);
$commande = $stmt->fetch();

if (!$commande) {
    header("Location: historique.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande confirmée - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

<div class="container mt-5">
    <div class="card text-center p-5" style="max-width: 600px; margin: 0 auto;">
        <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
        <h1 class="text-primary mb-3">Commande confirmée !</h1>
        <p class="lead">Merci pour votre commande, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></p>
        <p>Votre commande n°<strong>#<?= $commande_id ?></strong> a bien été enregistrée.</p>
        
        <div class="alert alert-info mt-3">
            <i class="fas fa-info-circle me-2"></i>
            Un administrateur va vérifier la disponibilité des produits et vous contacter pour la livraison.
        </div>
        
        <div class="mt-4">
            <a href="historique.php" class="btn btn-primary">
                <i class="fas fa-history me-2"></i>Voir mes commandes
            </a>
            <a href="catalogue.php" class="btn btn-outline-secondary ms-2">
                <i class="fas fa-store me-2"></i>Continuer mes achats
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>