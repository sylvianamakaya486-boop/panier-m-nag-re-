<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Traitement AJAX pour la modification rapide
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    if ($action === 'toggle_visible') {
        $stmt = $pdo->prepare("UPDATE produits SET actif = NOT actif WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        exit();
    }
    
    if ($action === 'update_stock') {
        $stock = (int)$_POST['stock'];
        $stmt = $pdo->prepare("UPDATE produits SET stock = ? WHERE id = ?");
        $stmt->execute([$stock, $id]);
        echo json_encode(['success' => true]);
        exit();
    }
    
    if ($action === 'update_prix') {
        $prix = (float)$_POST['prix'];
        $stmt = $pdo->prepare("UPDATE produits SET prix = ? WHERE id = ?");
        $stmt->execute([$prix, $id]);
        echo json_encode(['success' => true]);
        exit();
    }
    
    echo json_encode(['success' => false]);
    exit();
}

// Ajouter un produit
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $nom = trim($_POST['nom']);
    $description = trim($_POST['description']);
    $prix = (float)$_POST['prix'];
    $stock = (int)$_POST['stock'];
    $categorie_id = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
    $actif = isset($_POST['actif']) ? 1 : 0;
    $image = '';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/produits/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($ext, $allowed)) {
            $image = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $image);
        } else {
            $error = "Format d'image non autorisé";
        }
    }
    
    if (empty($error)) {
        $stmt = $pdo->prepare("INSERT INTO produits (nom, description, prix, stock, categorie_id, image, actif) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$nom, $description, $prix, $stock, $categorie_id, $image, $actif])) {
            $success = "Produit ajouté avec succès !";
        } else {
            $error = "Erreur lors de l'ajout";
        }
    }
}

// Modifier un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $id = (int)$_POST['id'];
    $nom = trim($_POST['nom']);
    $description = trim($_POST['description']);
    $prix = (float)$_POST['prix'];
    $stock = (int)$_POST['stock'];
    $categorie_id = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
    $actif = isset($_POST['actif']) ? 1 : 0;
    $image = $_POST['image_actuelle'] ?? '';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/produits/';
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($ext, $allowed)) {
            if (!empty($image) && file_exists($uploadDir . $image)) {
                unlink($uploadDir . $image);
            }
            $image = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $image);
        }
    }
    
    $stmt = $pdo->prepare("UPDATE produits SET nom = ?, description = ?, prix = ?, stock = ?, categorie_id = ?, image = ?, actif = ? WHERE id = ?");
    if ($stmt->execute([$nom, $description, $prix, $stock, $categorie_id, $image, $actif, $id])) {
        $success = "Produit modifié avec succès !";
    } else {
        $error = "Erreur lors de la modification";
    }
}

// Supprimer un produit
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM commande_items WHERE produit_id = ?");
    $stmt->execute([$id]);
    $used_in_orders = $stmt->fetchColumn() > 0;
    
    if ($used_in_orders) {
        $error = "Impossible de supprimer ce produit car il est dans des commandes.";
    } else {
        $stmt = $pdo->prepare("SELECT image FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        $produit = $stmt->fetch();
        
        if ($produit && !empty($produit['image'])) {
            $imagePath = '../uploads/produits/' . $produit['image'];
            if (file_exists($imagePath)) unlink($imagePath);
        }
        
        $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Produit supprimé !";
    }
}

// Pagination et recherche
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql_count = "SELECT COUNT(*) FROM produits p";
$sql = "SELECT p.*, c.nom as categorie_nom FROM produits p LEFT JOIN categories c ON p.categorie_id = c.id";

if (!empty($search)) {
    $sql_count .= " WHERE p.nom LIKE :search OR p.description LIKE :search";
    $sql .= " WHERE p.nom LIKE :search OR p.description LIKE :search";
    $sql .= " ORDER BY p.id DESC LIMIT :limit OFFSET :offset";
} else {
    $sql .= " ORDER BY p.id DESC LIMIT :limit OFFSET :offset";
}

$stmt_count = $pdo->prepare($sql_count);
if (!empty($search)) {
    $stmt_count->bindValue(':search', "%$search%");
}
$stmt_count->execute();
$total_produits = $stmt_count->fetchColumn();
$total_pages = ceil($total_produits / $limit);

$stmt = $pdo->prepare($sql);
if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$produits = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Gestion produits - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        
        .navbar {
            background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 12px 16px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        .navbar-brand { font-weight: 700; font-size: 1.2rem; color: white !important; }
        .navbar-brand i { margin-right: 8px; }
        .menu-toggle { background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; padding: 5px 10px; }
        .menu-toggle:hover { background: rgba(255,255,255,0.1); border-radius: 8px; }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #1e3a5f 0%, #0d1b2a 100%);
            z-index: 1050;
            transition: left 0.3s ease-in-out;
            box-shadow: 2px 0 15px rgba(0,0,0,0.2);
            overflow-y: auto;
        }
        .sidebar.open { left: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .sidebar-header h5 { color: white; margin: 0; font-weight: 600; }
        .sidebar-header p { color: rgba(255,255,255,0.7); font-size: 0.8rem; margin: 5px 0 0; }
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            margin: 4px 10px;
            border-radius: 12px;
        }
        .sidebar-link i { width: 28px; font-size: 1.1rem; margin-right: 12px; }
        .sidebar-link:hover { background: rgba(44,125,160,0.5); color: white; }
        .sidebar-link.active { background: linear-gradient(135deg, #2c7da0 0%, #1e3a5f 100%); color: white; }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1040;
            display: none;
        }
        .sidebar-overlay.show { display: block; }
        
        .main-content { margin-top: 70px; padding: 16px; }
        
        .card-custom {
            border: none;
            border-radius: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            background: white;
        }
        .card-custom .card-header {
            background: white;
            border-bottom: 1px solid #e0e0e0;
            padding: 16px 20px;
            font-weight: 600;
            border-radius: 20px 20px 0 0;
        }
        
        .table-responsive { border-radius: 16px; overflow-x: auto; }
        .table-custom { margin-bottom: 0; min-width: 600px; }
        .table-custom th { background-color: #f8f9fa; padding: 12px; font-size: 0.8rem; }
        .table-custom td { padding: 12px; vertical-align: middle; font-size: 0.85rem; }
        
        .product-image { width: 45px; height: 45px; object-fit: cover; border-radius: 10px; }
        .badge-visible { background-color: #28a745; color: white; padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; }
        .badge-hidden { background-color: #dc3545; color: white; padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 22px;
        }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 22px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }
        input:checked + .slider { background-color: #28a745; }
        input:checked + .slider:before { transform: translateX(22px); }
        
        .stock-input { width: 70px; display: inline-block; font-size: 0.8rem; }
        .prix-input { width: 90px; display: inline-block; font-size: 0.8rem; }
        
        .modal-custom .modal-content { border-radius: 20px; }
        .modal-custom .modal-header { background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%); color: white; border-radius: 20px 20px 0 0; }
        
        @media (min-width: 992px) {
            .menu-toggle { display: none; }
            .sidebar { left: 0 !important; width: 260px; }
            .main-content { margin-left: 260px; padding: 20px; }
            .sidebar-overlay { display: none !important; }
        }
        
        @media (max-width: 768px) {
            .stock-input, .prix-input { width: 60px; font-size: 0.7rem; }
            .btn-sm-custom { padding: 4px 8px; font-size: 0.7rem; }
        }
        
        body.sidebar-open { overflow: hidden; }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="container-fluid">
        <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-shopping-basket"></i> Panier Ménagère</a>
        <div class="dropdown">
            <button class="btn btn-link text-white dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="fas fa-user-circle fa-lg"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text"><?= htmlspecialchars($_SESSION['user_name']) ?></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-crown me-2"></i>Administration</h5>
        <p>Panier de la Ménagère</p>
    </div>
    <nav>
        <a href="dashboard.php" class="sidebar-link"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link active"><i class="fas fa-box"></i> Produits</a>
        <a href="stocks.php" class="sidebar-link"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="livraisons.php" class="sidebar-link"><i class="fas fa-truck"></i> Livraisons</a>
        <a href="utilisateurs.php" class="sidebar-link"><i class="fas fa-users"></i> Utilisateurs</a>
    </nav>
</div>

<div class="main-content">
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="card-custom">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0"><i class="fas fa-box me-2"></i>Gestion des produits</h5>
                <p class="text-muted small mb-0">Gérez votre catalogue</p>
            </div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus me-2"></i>Ajouter
            </button>
        </div>
    </div>
    
    <div class="card-custom">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-8 col-md-9">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-4 col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card-custom">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr><th>Image</th><th>Nom</th><th>Prix</th><th>Stock</th><th>Visible</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($produits as $p): ?>
                        <tr id="row-<?= $p['id'] ?>">
                            <td>
                                <?php if(!empty($p['image']) && file_exists('../uploads/produits/' . $p['image'])): ?>
                                    <img src="../uploads/produits/<?= $p['image'] ?>" class="product-image">
                                <?php else: ?>
                                    <i class="fas fa-image fa-2x text-muted"></i>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= htmlspecialchars(substr($p['nom'], 0, 25)) ?></strong></td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <input type="number" id="prix-<?= $p['id'] ?>" value="<?= $p['prix'] ?>" class="form-control prix-input">
                                    <button class="btn btn-outline-primary" onclick="updatePrix(<?= $p['id'] ?>)"><i class="fas fa-save"></i></button>
                                </div>
                            </td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <input type="number" id="stock-<?= $p['id'] ?>" value="<?= $p['stock'] ?>" class="form-control stock-input">
                                    <button class="btn btn-outline-primary" onclick="updateStock(<?= $p['id'] ?>)"><i class="fas fa-save"></i></button>
                                </div>
                            </td>
                            <td class="text-center">
                                <label class="switch">
                                    <input type="checkbox" onchange="toggleVisible(<?= $p['id'] ?>)" <?= $p['actif'] ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $p['id'] ?>"><i class="fas fa-edit"></i></button>
                                    <?php if($p['stock'] == 0): ?>
                                    <a href="?delete_id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Modal Modification -->
                        <div class="modal fade modal-custom" id="editModal<?= $p['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header"><h5 class="modal-title">Modifier <?= htmlspecialchars($p['nom']) ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="edit_product" value="1">
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="image_actuelle" value="<?= $p['image'] ?>">
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <div class="mb-2"><label>Nom</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($p['nom']) ?>" required></div>
                                                    <div class="mb-2"><label>Description</label><textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($p['description'] ?? '') ?></textarea></div>
                                                    <div class="row">
                                                        <div class="col-6"><label>Prix (FCFA)</label><input type="number" name="prix" class="form-control" value="<?= $p['prix'] ?>" required></div>
                                                        <div class="col-6"><label>Stock</label><input type="number" name="stock" class="form-control" value="<?= $p['stock'] ?>" required></div>
                                                    </div>
                                                    <div class="mb-2"><label>Catégorie</label><select name="categorie_id" class="form-control">
                                                        <option value="">-- Aucune --</option>
                                                        <?php foreach($categories as $cat): ?>
                                                            <option value="<?= $cat['id'] ?>" <?= $p['categorie_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nom']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select></div>
                                                    <div class="form-check"><input type="checkbox" name="actif" class="form-check-input" id="actif_edit_<?= $p['id'] ?>" <?= $p['actif'] ? 'checked' : '' ?>><label class="form-check-label">Visible sur le site</label></div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="text-center">
                                                        <?php if(!empty($p['image']) && file_exists('../uploads/produits/' . $p['image'])): ?>
                                                            <img src="../uploads/produits/<?= $p['image'] ?>" class="img-fluid rounded mb-2" style="max-height: 120px;">
                                                        <?php else: ?>
                                                            <i class="fas fa-image fa-3x text-muted mb-2"></i>
                                                        <?php endif; ?>
                                                        <input type="file" name="image" class="form-control" accept="image/*">
                                                        <small class="text-muted">Laissez vide pour garder l'image</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if(count($produits) == 0): ?><tr><td colspan="6" class="text-center py-4">Aucun produit trouvé</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php if($total_pages > 1): ?>
    <div class="card-custom"><div class="card-body"><ul class="pagination justify-content-center mb-0 flex-wrap"><?php for($i=1;$i<=$total_pages;$i++): ?><li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a></li><?php endfor; ?></ul></div></div>
    <?php endif; ?>
</div>

<!-- Modal Ajout -->
<div class="modal fade modal-custom" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-plus me-2"></i>Ajouter un produit</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="add_product" value="1">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-2"><label>Nom *</label><input type="text" name="nom" class="form-control" required></div>
                            <div class="mb-2"><label>Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                            <div class="row"><div class="col-6"><label>Prix (FCFA) *</label><input type="number" name="prix" class="form-control" step="100" required></div><div class="col-6"><label>Stock *</label><input type="number" name="stock" class="form-control" value="0" required></div></div>
                            <div class="mb-2"><label>Catégorie</label><select name="categorie_id" class="form-control"><option value="">-- Aucune --</option><?php foreach($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nom']) ?></option><?php endforeach; ?></select></div>
                            <div class="form-check"><input type="checkbox" name="actif" class="form-check-input" id="actif_add" checked><label class="form-check-label">Visible sur le site</label></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <i class="fas fa-image fa-3x text-muted mb-2"></i>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <small class="text-muted">JPG, PNG, GIF</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Ajouter</button></div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const menuToggle = document.getElementById('menuToggle'), sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebarOverlay');
    function openSidebar() { sidebar.classList.add('open'); overlay.classList.add('show'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('show'); document.body.style.overflow = ''; }
    menuToggle.addEventListener('click', openSidebar);
    overlay.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar(); });
    if (window.innerWidth < 992) document.querySelectorAll('.sidebar-link').forEach(link => link.addEventListener('click', closeSidebar));
    
    function updateStock(id) { let stock = document.getElementById('stock-'+id).value; fetch(window.location.href, {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:'action=update_stock&id='+id+'&stock='+stock}).then(r=>r.json()).then(d=>{if(d.success)showToast('Stock mis à jour');else showToast('Erreur','danger');}); }
    function updatePrix(id) { let prix = document.getElementById('prix-'+id).value; fetch(window.location.href, {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:'action=update_prix&id='+id+'&prix='+prix}).then(r=>r.json()).then(d=>{if(d.success)showToast('Prix mis à jour');else showToast('Erreur','danger');}); }
    function toggleVisible(id) { fetch(window.location.href, {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:'action=toggle_visible&id='+id}).then(r=>r.json()); }
    function showToast(msg,type='success'){let t=document.createElement('div');t.className='alert alert-'+type+' alert-dismissible fade show position-fixed top-0 end-0 m-3';t.style.zIndex='9999';t.innerHTML=msg+'<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';document.body.appendChild(t);setTimeout(()=>t.remove(),3000);}
</script>
</body>
</html>