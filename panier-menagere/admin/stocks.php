<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Mise à jour du stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $id = (int)$_POST['id'];
    $stock = (int)$_POST['stock'];
    $stock_alerte = (int)$_POST['stock_alerte'];
    
    $stmt = $pdo->prepare("UPDATE produits SET stock = ?, stock_alerte = ? WHERE id = ?");
    if ($stmt->execute([$stock, $stock_alerte, $id])) {
        $success = "Stock mis à jour avec succès !";
    } else {
        $error = "Erreur lors de la mise à jour";
    }
}

// Mise à jour rapide via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    $id = (int)$_POST['id'];
    $stock = (int)$_POST['stock'];
    $stmt = $pdo->prepare("UPDATE produits SET stock = ? WHERE id = ?");
    $stmt->execute([$stock, $id]);
    echo json_encode(['success' => true]);
    exit();
}

// Filtres
$filtre = isset($_GET['filtre']) ? $_GET['filtre'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Requête produits
$sql = "SELECT p.*, c.nom as categorie_nom FROM produits p LEFT JOIN categories c ON p.categorie_id = c.id WHERE 1=1";
$params = [];

if ($filtre === 'rupture') {
    $sql .= " AND p.stock = 0";
} elseif ($filtre === 'stock_bas') {
    $sql .= " AND p.stock <= p.stock_alerte AND p.stock > 0";
} elseif ($filtre === 'stock_suffisant') {
    $sql .= " AND p.stock > p.stock_alerte";
}

if (!empty($search)) {
    $sql .= " AND (p.nom LIKE ? OR c.nom LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY (p.stock <= p.stock_alerte) DESC, p.stock ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

// Statistiques
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as rupture,
        SUM(CASE WHEN stock <= stock_alerte AND stock > 0 THEN 1 ELSE 0 END) as stock_bas,
        SUM(CASE WHEN stock > stock_alerte THEN 1 ELSE 0 END) as stock_suffisant
    FROM produits WHERE actif = 1
")->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Gestion des stocks - Admin</title>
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
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 16px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .stat-card.active { border: 2px solid #2c7da0; background: #e8f4f8; }
        .stat-number { font-size: 1.8rem; font-weight: bold; }
        .stat-label { font-size: 0.75rem; color: #6c757d; }
        
        .table-responsive { border-radius: 16px; overflow-x: auto; }
        .table-custom { margin-bottom: 0; min-width: 600px; }
        .table-custom th { background-color: #f8f9fa; padding: 12px; font-size: 0.8rem; }
        .table-custom td { padding: 12px; vertical-align: middle; font-size: 0.85rem; }
        
        .stock-input { width: 80px; display: inline-block; }
        .stock-rupture { background-color: #f8d7da; }
        .stock-bas { background-color: #fff3cd; }
        
        .product-image { width: 40px; height: 40px; object-fit: cover; border-radius: 8px; }
        
        @media (min-width: 992px) {
            .menu-toggle { display: none; }
            .sidebar { left: 0 !important; width: 260px; }
            .main-content { margin-left: 260px; padding: 20px; }
            .sidebar-overlay { display: none !important; }
        }
        
        @media (max-width: 768px) {
            .stat-number { font-size: 1.2rem; }
            .stock-input { width: 65px; font-size: 0.75rem; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container-fluid">
        <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-shopping-basket"></i> Panier Ménagère</a>
        <div class="dropdown">
            <button class="btn btn-link text-white dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="fas fa-user-circle fa-lg"></i></button>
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
    <div class="sidebar-header"><h5><i class="fas fa-crown me-2"></i>Administration</h5><p>Panier de la Ménagère</p></div>
    <nav>
        <a href="dashboard.php" class="sidebar-link"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link"><i class="fas fa-box"></i> Produits</a>
        <a href="stocks.php" class="sidebar-link active"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="livraisons.php" class="sidebar-link"><i class="fas fa-truck"></i> Livraisons</a>
        <a href="utilisateurs.php" class="sidebar-link"><i class="fas fa-users"></i> Utilisateurs</a>
    </nav>
</div>

<div class="main-content">
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="card-custom">
        <div class="card-body"><h5 class="mb-0"><i class="fas fa-warehouse me-2"></i>Gestion des stocks</h5></div>
    </div>
    
    <!-- Filtres statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-4 col-md-3">
            <a href="?filtre=all" class="stat-card <?= $filtre=='all'?'active':'' ?>">
                <div class="stat-number text-primary"><?= $stats['total'] ?></div>
                <div class="stat-label">Total produits</div>
            </a>
        </div>
        <div class="col-4 col-md-3">
            <a href="?filtre=rupture" class="stat-card <?= $filtre=='rupture'?'active':'' ?>">
                <div class="stat-number text-danger"><?= $stats['rupture'] ?></div>
                <div class="stat-label">En rupture</div>
            </a>
        </div>
        <div class="col-4 col-md-3">
            <a href="?filtre=stock_bas" class="stat-card <?= $filtre=='stock_bas'?'active':'' ?>">
                <div class="stat-number text-warning"><?= $stats['stock_bas'] ?></div>
                <div class="stat-label">Stock bas</div>
            </a>
        </div>
        <div class="col-4 col-md-3">
            <a href="?filtre=stock_suffisant" class="stat-card <?= $filtre=='stock_suffisant'?'active':'' ?>">
                <div class="stat-number text-success"><?= $stats['stock_suffisant'] ?></div>
                <div class="stat-label">Stock OK</div>
            </a>
        </div>
    </div>
    
    <!-- Recherche -->
    <div class="card-custom">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <?php if($filtre != 'all'): ?>
                    <input type="hidden" name="filtre" value="<?= htmlspecialchars($filtre) ?>">
                <?php endif; ?>
                <div class="col-9 col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher un produit..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-3 col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Liste des produits -->
    <div class="card-custom">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th>Stock</th>
                            <th>Alerte</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($produits as $p): 
                            $rowClass = '';
                            $statusClass = '';
                            $statusText = '';
                            if($p['stock'] == 0) {
                                $rowClass = 'stock-rupture';
                                $statusClass = 'danger';
                                $statusText = 'Rupture';
                            } elseif($p['stock'] <= $p['stock_alerte']) {
                                $rowClass = 'stock-bas';
                                $statusClass = 'warning';
                                $statusText = 'Stock bas';
                            } else {
                                $statusClass = 'success';
                                $statusText = 'OK';
                            }
                        ?>
                        <tr class="<?= $rowClass ?>" id="row-<?= $p['id'] ?>">
                            <td>
                                <?php if(!empty($p['image']) && file_exists('../uploads/produits/' . $p['image'])): ?>
                                    <img src="../uploads/produits/<?= $p['image'] ?>" class="product-image">
                                <?php else: ?>
                                    <i class="fas fa-image fa-2x text-muted"></i>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($p['nom']) ?></strong>
                                <br><small class="text-muted"><?= htmlspecialchars(substr($p['description'] ?? '', 0, 40)) ?></small>
                            </td>
                            <td><?= htmlspecialchars($p['categorie_nom'] ?? '-') ?></td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <input type="number" id="stock-<?= $p['id'] ?>" value="<?= $p['stock'] ?>" class="form-control stock-input" min="0">
                                    <button class="btn btn-outline-primary" onclick="updateStock(<?= $p['id'] ?>)"><i class="fas fa-save"></i></button>
                                </div>
                            </td>
                            <td><?= $p['stock_alerte'] ?></td>
                            <td>
                                <span class="badge bg-<?= $statusClass ?>"><?= $statusText ?></span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $p['id'] ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Modal Modification -->
                        <div class="modal fade modal-custom" id="editModal<?= $p['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Modifier stock - <?= htmlspecialchars($p['nom']) ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <input type="hidden" name="update_stock" value="1">
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Stock actuel</label>
                                                <input type="number" name="stock" class="form-control" value="<?= $p['stock'] ?>" min="0" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Seuil d'alerte</label>
                                                <input type="number" name="stock_alerte" class="form-control" value="<?= $p['stock_alerte'] ?>" min="0" required>
                                                <small class="text-muted">Alerte quand stock ≤ ce seuil</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if(count($produits) == 0): ?>
                        <tr><td colspan="7" class="text-center py-4">Aucun produit trouvé</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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
    
    function updateStock(id) {
        let stock = document.getElementById('stock-' + id).value;
        fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: 'id=' + id + '&stock=' + stock
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
</script>
</body>
</html>