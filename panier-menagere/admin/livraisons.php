<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Mise à jour du statut de livraison
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_livraison'])) {
    $id = (int)$_POST['id'];
    $statut = $_POST['statut'];
    $date_livraison = !empty($_POST['date_livraison']) ? $_POST['date_livraison'] : null;
    
    $stmt = $pdo->prepare("UPDATE livraisons SET statut = ?, date_livraison = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$statut, $date_livraison, $id]);
    
    // Si livraison terminée, mettre à jour la commande
    if ($statut == 'terminee') {
        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree', updated_at = NOW() WHERE id = (SELECT commande_id FROM livraisons WHERE id = ?)");
        $stmt->execute([$id]);
    }
    
    $success = "Statut de livraison mis à jour";
}

// Filtres
$statut_filter = isset($_GET['statut']) ? $_GET['statut'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Requête
$sql = "
    SELECT l.*, c.id as commande_id, c.total, 
           u.nom as client_nom, u.prenom as client_prenom, u.telephone,
           e.nom as livreur_nom, e.prenom as livreur_prenom
    FROM livraisons l
    JOIN commandes c ON l.commande_id = c.id
    JOIN users u ON c.user_id = u.id
    JOIN users e ON l.employe_id = e.id
    WHERE 1=1
";
$params = [];

if (!empty($statut_filter)) {
    $sql .= " AND l.statut = ?";
    $params[] = $statut_filter;
}

if (!empty($search)) {
    $sql .= " AND (c.id LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR e.nom LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$livraisons = $stmt->fetchAll();

// Statistiques
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'assignee' THEN 1 ELSE 0 END) as assignee,
        SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
        SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminee,
        SUM(CASE WHEN statut = 'retard' THEN 1 ELSE 0 END) as retard
    FROM livraisons
")->fetch();

// Liste des livreurs
$livreurs = $pdo->query("SELECT id, nom, prenom FROM users WHERE role = 'employee' AND actif = 1")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Gestion des livraisons - Admin</title>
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
        
        .stat-filter {
            background: white;
            border-radius: 16px;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .stat-filter.active { border: 2px solid #2c7da0; background: #e8f4f8; }
        .stat-number { font-size: 1.3rem; font-weight: bold; }
        .stat-label { font-size: 0.7rem; color: #6c757d; }
        
        .table-responsive { border-radius: 16px; overflow-x: auto; }
        .table-custom { margin-bottom: 0; min-width: 700px; }
        .table-custom th { background-color: #f8f9fa; padding: 12px; font-size: 0.8rem; }
        .table-custom td { padding: 12px; vertical-align: middle; font-size: 0.85rem; }
        
        .badge-livraison { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .badge-assignee { background-color: #ffc107; color: #000; }
        .badge-en_cours { background-color: #007bff; color: #fff; }
        .badge-terminee { background-color: #28a745; color: #fff; }
        .badge-retard { background-color: #dc3545; color: #fff; }
        
        .modal-custom .modal-content { border-radius: 20px; }
        .modal-custom .modal-header { background: linear-gradient(135deg, #1e3a5f 0%, #2c7da0 100%); color: white; border-radius: 20px 20px 0 0; }
        
        @media (min-width: 992px) {
            .menu-toggle { display: none; }
            .sidebar { left: 0 !important; width: 260px; }
            .main-content { margin-left: 260px; padding: 20px; }
            .sidebar-overlay { display: none !important; }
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
        <a href="stocks.php" class="sidebar-link"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="livraisons.php" class="sidebar-link active"><i class="fas fa-truck"></i> Livraisons</a>
        <a href="utilisateurs.php" class="sidebar-link"><i class="fas fa-users"></i> Utilisateurs</a>
    </nav>
</div>

<div class="main-content">
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="card-custom">
        <div class="card-body"><h5 class="mb-0"><i class="fas fa-truck me-2"></i>Gestion des livraisons</h5></div>
    </div>
    
    <!-- Filtres -->
    <div class="row g-2 mb-4">
        <div class="col-4 col-md-2"><a href="?statut=" class="stat-filter <?= empty($statut_filter)?'active':'' ?>"><div class="stat-number"><?= $stats['total'] ?></div><div class="stat-label">Toutes</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=assignee" class="stat-filter <?= $statut_filter=='assignee'?'active':'' ?>"><div class="stat-number text-warning"><?= $stats['assignee'] ?></div><div class="stat-label">Assignées</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=en_cours" class="stat-filter <?= $statut_filter=='en_cours'?'active':'' ?>"><div class="stat-number text-primary"><?= $stats['en_cours'] ?></div><div class="stat-label">En cours</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=terminee" class="stat-filter <?= $statut_filter=='terminee'?'active':'' ?>"><div class="stat-number text-success"><?= $stats['terminee'] ?></div><div class="stat-label">Terminées</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=retard" class="stat-filter <?= $statut_filter=='retard'?'active':'' ?>"><div class="stat-number text-danger"><?= $stats['retard'] ?></div><div class="stat-label">Retard</div></a></div>
    </div>
    
    <!-- Recherche -->
    <div class="card-custom"><div class="card-body"><form method="GET" class="row g-2"><?php if(!empty($statut_filter)): ?><input type="hidden" name="statut" value="<?= htmlspecialchars($statut_filter) ?>"><?php endif; ?><div class="col-9 col-md-10"><input type="text" name="search" class="form-control" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>"></div><div class="col-3 col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button></div></form></div></div>
    
    <!-- Liste -->
    <div class="card-custom"><div class="card-body p-0"><div class="table-responsive"><table class="table table-custom mb-0"><thead><tr><th>Commande</th><th>Client</th><th>Livreur</th><th>Total</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
    <?php foreach($livraisons as $l): ?>
    <tr>
        <td><strong>#<?= $l['commande_id'] ?></strong></td>
        <td><?= htmlspecialchars($l['client_prenom'] . ' ' . $l['client_nom']) ?><br><small><?= htmlspecialchars($l['telephone'] ?? '-') ?></small></td>
        <td><?= htmlspecialchars($l['livreur_prenom'] . ' ' . $l['livreur_nom']) ?></td>
        <td><?= number_format($l['total'], 0) ?> FCFA</td>
        <td><span class="badge-livraison badge-<?= $l['statut'] ?>"><?= ['assignee'=>'Assignée','en_cours'=>'En cours','terminee'=>'Terminée','retard'=>'Retard'][$l['statut']] ?></span></td>
        <td><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $l['id'] ?>"><i class="fas fa-edit"></i> Modifier</button></td>
    </tr>
    
    <!-- Modal Modification -->
    <div class="modal fade modal-custom" id="editModal<?= $l['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Modifier livraison #<?= $l['commande_id'] ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form method="POST"><input type="hidden" name="update_livraison" value="1"><input type="hidden" name="id" value="<?= $l['id'] ?>">
        <div class="modal-body">
            <div class="mb-3"><label>Statut</label><select name="statut" class="form-control" required><option value="assignee" <?= $l['statut']=='assignee'?'selected':'' ?>>Assignée</option><option value="en_cours" <?= $l['statut']=='en_cours'?'selected':'' ?>>En cours</option><option value="terminee" <?= $l['statut']=='terminee'?'selected':'' ?>>Terminée</option><option value="retard" <?= $l['statut']=='retard'?'selected':'' ?>>Retard</option></select></div>
            <div class="mb-3"><label>Date de livraison</label><input type="datetime-local" name="date_livraison" class="form-control" value="<?= $l['date_livraison'] ? date('Y-m-d\TH:i', strtotime($l['date_livraison'])) : '' ?>"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div></form>
    </div></div></div>
    <?php endforeach; ?>
    <?php if(count($livraisons)==0): ?><tr><td colspan="6" class="text-center py-4">Aucune livraison</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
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
</script>
</body>
</html>