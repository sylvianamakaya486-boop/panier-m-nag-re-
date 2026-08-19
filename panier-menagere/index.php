<?php
require_once 'config/db.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier de la Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .navbar {
            background-color: #2d3e50 !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .hero {
            background: linear-gradient(135deg, #2c7da0 0%, #61a5c2 100%);
            color: white;
            padding: 100px 0;
            text-align: center;
        }
        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .btn-cta {
            background-color: #ffc107;
            color: #2d3e50;
            font-weight: bold;
            padding: 12px 35px;
            border-radius: 50px;
            font-size: 1.1rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-cta:hover {
            background-color: #ffca2c;
            color: #2d3e50;
        }
        .products-section {
            padding: 80px 0;
        }
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        .section-title h2 {
            font-size: 2.2rem;
            color: #2d3e50;
        }
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 200px;
            background-color: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .product-image .no-image {
            font-size: 3rem;
            color: #adb5bd;
        }
        .product-info {
            padding: 20px;
        }
        .product-info h5 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #2d3e50;
        }
        .product-info .price {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c7da0;
            margin-bottom: 15px;
        }
        footer {
            background-color: #1a2a38;
            color: #adb5bd;
            padding: 50px 0 20px;
            margin-top: 50px;
        }
        .copyright {
            text-align: center;
            padding-top: 30px;
            margin-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-shopping-basket"></i> Panier Ménagère
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link btn-outline-light" href="auth/login.php">Connexion</a></li>
                <li class="nav-item"><a class="nav-link btn-warning" href="auth/register.php">Inscription</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1>Vos courses fraîches, livrées chez vous</h1>
        <p>Commandez en ligne vos produits du quotidien et recevez-les rapidement à domicile.</p>
        <a href="auth/login.php" class="btn-cta">Commander maintenant <i class="fas fa-arrow-right"></i></a>
    </div>
</section>

<!-- Products Section -->
<section class="products-section">
    <div class="container">
        <div class="section-title">
            <h2>Nos produits</h2>
            <p>Découvrez notre sélection de produits frais</p>
        </div>
        <div class="row g-4">
            <?php
            // Récupérer les 6 derniers produits actifs
            $stmt = $pdo->query("SELECT * FROM produits WHERE actif = 1 ORDER BY id DESC LIMIT 6");
            $produits = $stmt->fetchAll();
            
            if(count($produits) > 0):
                foreach($produits as $produit):
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="product-card">
                    <div class="product-image">
                        <?php 
                        $imagePath = 'uploads/produits/' . $produit['image'];
                        if(!empty($produit['image']) && file_exists($imagePath)): 
                        ?>
                            <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($produit['nom']) ?>">
                        <?php else: ?>
                            <i class="fas fa-image no-image"></i>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h5><?= htmlspecialchars($produit['nom']) ?></h5>
                        <div class="price"><?= number_format($produit['prix'], 0) ?> FCFA</div>
                        <a href="auth/register.php" class="btn btn-primary w-100">Commander</a>
                    </div>
                </div>
            </div>
            <?php 
                endforeach;
            else:
            ?>
            <div class="col-12 text-center">
                <p>Aucun produit disponible</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5><i class="fas fa-shopping-basket"></i> Panier Ménagère</h5>
                <p>Votre partenaire courses en ligne avec livraison à domicile.</p>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Liens rapides</h5>
                <ul class="list-unstyled">
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="cgu.php">Conditions générales</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Contact</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-phone"></i> +242 06 410 65 21</li>
                    <li><i class="fas fa-envelope"></i> sylvianamakaya486@gmail.com</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            <p>&copy; 2026 Panier de la Ménagère - Emma+ | Tous droits réservés</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>