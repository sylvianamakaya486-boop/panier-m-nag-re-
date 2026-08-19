<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

// Récupérer les catégories
$categories = $pdo->query("SELECT * FROM categories WHERE actif = 1 ORDER BY nom")->fetchAll();

// Filtres
$categorie_id = isset($_GET['categorie']) ? (int)$_GET['categorie'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Requête produits
$sql = "SELECT p.*, c.nom as categorie_nom FROM produits p LEFT JOIN categories c ON p.categorie_id = c.id WHERE p.actif = 1";
$params = [];

if ($categorie_id) {
    $sql .= " AND p.categorie_id = ?";
    $params[] = $categorie_id;
}

if ($search) {
    $sql .= " AND (p.nom LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

// Ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $produit_id = (int)$_POST['produit_id'];
    $quantite = (int)$_POST['quantite'];
    
    $stmt = $pdo->prepare("SELECT nom, prix FROM produits WHERE id = ? AND actif = 1");
    $stmt->execute([$produit_id]);
    $produit = $stmt->fetch();
    
    if ($produit) {
        if (!isset($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
        
        if (isset($_SESSION['panier'][$produit_id])) {
            $_SESSION['panier'][$produit_id]['quantite'] += $quantite;
        } else {
            $_SESSION['panier'][$produit_id] = [
                'nom' => $produit['nom'],
                'prix' => $produit['prix'],
                'quantite' => $quantite
            ];
        }
        $_SESSION['flash_message'] = "Produit ajouté au panier !";
        $_SESSION['flash_type'] = "success";
    }
    header("Location: catalogue.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue - Panier Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .product-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .product-image {
            height: 180px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
        }
        .price {
            font-size: 1.3rem;
            font-weight: bold;
            color: #28a745;
        }
        .stock-badge {
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 20px;
        }
        .sidebar-category {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .category-link {
            display: block;
            padding: 8px 12px;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .category-link:hover, .category-link.active {
            background: #007bff;
            color: white;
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
    <!-- Message flash -->
    <?php if(isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show">
            <?= $_SESSION['flash_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>
    
    <div class="row">
        <!-- Sidebar catégories -->
        <div class="col-md-3">
            <div class="sidebar-category">
                <h5><i class="fas fa-filter me-2"></i>Catégories</h5>
                <hr>
                <a href="catalogue.php" class="category-link <?= !$categorie_id ? 'active' : '' ?>">
                    <i class="fas fa-th-large me-2"></i>Tous les produits
                </a>
                <?php foreach($categories as $cat): ?>
                    <a href="?categorie=<?= $cat['id'] ?>" class="category-link <?= $categorie_id == $cat['id'] ? 'active' : '' ?>">
                        <i class="fas fa-tag me-2"></i><?= htmlspecialchars($cat['nom']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="sidebar-category">
                <h5><i class="fas fa-info-circle me-2"></i>Infos livraison</h5>
                <hr>
                <p class="small text-muted">
                    <i class="fas fa-truck"></i> Livraison à domicile<br>
                    <i class="fas fa-clock"></i> Livraison rapide<br>
                    <i class="fas fa-credit-card"></i> Paiement à la livraison
                </p>
            </div>
        </div>
        
        <!-- Liste produits -->
        <div class="col-md-9">
            <!-- Barre recherche -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <?php if($categorie_id): ?>
                            <input type="hidden" name="categorie" value="<?= $categorie_id ?>">
                        <?php endif; ?>
                        <div class="col-10">
                            <input type="text" name="search" class="form-control" placeholder="Rechercher un produit..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>Nos produits</h4>
                <span class="badge bg-secondary"><?= count($produits) ?> produit(s)</span>
            </div>
            
            <?php if(count($produits) > 0): ?>
                <div class="row">
                    <?php foreach($produits as $p): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card product-card h-100">
                                <?php if(!empty($p['image']) && file_exists('../uploads/produits/' . $p['image'])): ?>
                                    <img src="../uploads/produits/<?= $p['image'] ?>" class="card-img-top product-image" alt="<?= htmlspecialchars($p['nom']) ?>">
                                <?php else: ?>
                                    <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-image fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($p['nom']) ?></h5>
                                    <p class="card-text small text-muted">
                                        <?= htmlspecialchars(substr($p['description'] ?? '', 0, 60)) ?>...
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="price"><?= number_format($p['prix'], 0) ?> FCFA</span>
                                        <?php if($p['stock'] > 0): ?>
                                            <span class="stock-badge bg-success text-white">En stock</span>
                                        <?php else: ?>
                                            <span class="stock-badge bg-danger text-white">Rupture</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-0 pb-3">
                                    <?php if($p['stock'] > 0): ?>
                                        <form method="POST" class="d-flex gap-2">
                                            <input type="hidden" name="produit_id" value="<?= $p['id'] ?>">
                                            <input type="number" name="quantite" value="1" min="1" max="<?= $p['stock'] ?>" class="form-control form-control-sm" style="width: 70px;">
                                            <button type="submit" name="add_to_cart" class="btn btn-sm btn-primary flex-grow-1">
                                                <i class="fas fa-cart-plus"></i> Ajouter
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary w-100" disabled>
                                            <i class="fas fa-times-circle"></i> Indisponible
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-2"></i>
                    <p>Aucun produit trouvé.</p>
                    <a href="catalogue.php" class="btn btn-primary">Voir tous les produits</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>