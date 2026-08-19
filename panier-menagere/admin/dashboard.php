<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// ============================================
// STATISTIQUES
// ============================================

// Nombre total de commandes
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes");
$total_commandes = $stmt->fetch()['total'];

// Nombre de commandes aujourd'hui
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes WHERE DATE(created_at) = CURDATE()");
$commandes_aujourdhui = $stmt->fetch()['total'];

// Commandes en attente
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes WHERE statut = 'en_attente'");
$commandes_attente = $stmt->fetch()['total'];

// Commandes en livraison
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes WHERE statut = 'en_livraison'");
$commandes_livraison = $stmt->fetch()['total'];

// Commandes livrées
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes WHERE statut = 'livree'");
$commandes_livrees = $stmt->fetch()['total'];

// Commandes annulées
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes WHERE statut = 'annulee'");
$commandes_annulees = $stmt->fetch()['total'];

// Chiffre d'affaires total
$stmt = $pdo->query("SELECT SUM(total) as total FROM commandes WHERE statut = 'livree'");
$ca_total = $stmt->fetch()['total'] ?? 0;

// Chiffre d'affaires aujourd'hui
$stmt = $pdo->query("SELECT SUM(total) as total FROM commandes WHERE statut = 'livree' AND DATE(created_at) = CURDATE()");
$ca_aujourdhui = $stmt->fetch()['total'] ?? 0;

// Nombre total de clients
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
$total_clients = $stmt->fetch()['total'];

// Nombre total de produits
$stmt = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE actif = 1");
$total_produits = $stmt->fetch()['total'];

// Produits en stock bas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE stock <= stock_alerte AND actif = 1");
$produits_stock_bas = $stmt->fetch()['total'];

// Produits en rupture
$stmt = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE stock = 0 AND actif = 1");
$produits_rupture = $stmt->fetch()['total'];

// Nombre total de livreurs
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'employee'");
$total_livreurs = $stmt->fetch()['total'];

// Dernières commandes
$stmt = $pdo->query("
    SELECT c.*, u.nom, u.prenom 
    FROM commandes c 
    JOIN users u ON c.user_id = u.id 
    ORDER BY c.created_at DESC 
    LIMIT 10
");
$dernieres_commandes = $stmt->fetchAll();

// Produits en stock bas
$stmt = $pdo->query("
    SELECT * FROM produits 
    WHERE stock <= stock_alerte AND actif = 1 
    ORDER BY stock ASC 
    LIMIT 5
");
$produits_alertes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Dashboard Admin - Panier de la Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* ========== NAVBAR ========== */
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
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.2rem;
            color: white !important;
        }
        
        .navbar-brand i {
            margin-right: 8px;
        }
        
        .menu-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 5px 10px;
        }
        
        .menu-toggle:hover {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
        }
        
        .btn-boutique {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            border-radius: 50px;
            padding: 6px 16px;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        
        .btn-boutique:hover {
            background: rgba(255,255,255,0.3);
            color: white;
            transform: translateY(-2px);
        }
        
        /* ========== SIDEBAR ========== */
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
        
        .sidebar.open {
            left: 0;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h5 {
            color: white;
            margin: 0;
            font-weight: 600;
        }
        
        .sidebar-header p {
            color: rgba(255,255,255,0.7);
            font-size: 0.8rem;
            margin: 5px 0 0;
        }
        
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
        
        .sidebar-link i {
            width: 28px;
            font-size: 1.1rem;
            margin-right: 12px;
        }
        
        .sidebar-link:hover {
            background: rgba(44,125,160,0.5);
            color: white;
        }
        
        .sidebar-link.active {
            background: linear-gradient(135deg, #2c7da0 0%, #1e3a5f 100%);
            color: white;
        }
        
        .sidebar-divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 10px 20px;
        }
        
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
        
        .sidebar-overlay.show {
            display: block;
        }
        
        /* ========== MAIN CONTENT ========== */
        .main-content {
            margin-top: 70px;
            padding: 16px;
            transition: all 0.3s;
        }
        
        /* ========== STAT CARDS ========== */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }
        
        .stat-title {
            color: #6c757d;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #1e3a5f;
        }
        
        /* ========== CARDS ========== */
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
        
        /* ========== STATUS BOX ========== */
        .status-box {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 12px;
            text-align: center;
            transition: all 0.3s;
        }
        
        .status-box:hover {
            transform: translateY(-2px);
        }
        
        .status-number {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .status-label {
            font-size: 0.7rem;
            color: #6c757d;
        }
        
        /* ========== BADGES ========== */
        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            display: inline-block;
        }
        .badge-en_attente { background-color: #ffc107; color: #000; }
        .badge-confirmee { background-color: #17a2b8; color: #fff; }
        .badge-en_livraison { background-color: #007bff; color: #fff; }
        .badge-livree { background-color: #28a745; color: #fff; }
        .badge-annulee { background-color: #dc3545; color: #fff; }
        
        /* ========== TABLE ========== */
        .table-responsive {
            border-radius: 16px;
            overflow-x: auto;
        }
        
        .table-custom {
            margin-bottom: 0;
            min-width: 500px;
        }
        
        .table-custom th {
            background-color: #f8f9fa;
            padding: 12px;
            font-size: 0.8rem;
        }
        
        .table-custom td {
            padding: 12px;
            vertical-align: middle;
            font-size: 0.85rem;
        }
        
        /* ========== RESPONSIVE ========== */
        @media (min-width: 992px) {
            .menu-toggle {
                display: none;
            }
            
            .sidebar {
                left: 0 !important;
                width: 260px;
            }
            
            .main-content {
                margin-left: 260px;
                padding: 20px;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
        }
        
        @media (max-width: 768px) {
            .stat-value {
                font-size: 1.2rem;
            }
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
        }
        
        body.sidebar-open {
            overflow: hidden;
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="container-fluid">
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-shopping-basket"></i> Panier Ménagère
        </a>
        <div class="d-flex align-items-center gap-2">
            <!-- Bouton Voir la boutique -->
            <a href="../client/catalogue.php" class="btn-boutique d-none d-md-inline-block">
                <i class="fas fa-store me-1"></i> Voir la boutique
            </a>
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
    </div>
</nav>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-crown me-2"></i>Administration</h5>
        <p>Panier de la Ménagère</p>
    </div>
    <nav>
        <a href="dashboard.php" class="sidebar-link active">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <!-- Lien boutique dans la sidebar -->
        <a href="../client/catalogue.php" target="_blank" class="sidebar-link">
            <i class="fas fa-store"></i> Voir la boutique
        </a>
        <div class="sidebar-divider"></div>
        <a href="produits.php" class="sidebar-link">
            <i class="fas fa-box"></i> Produits
        </a>
        <a href="stocks.php" class="sidebar-link">
            <i class="fas fa-warehouse"></i> Stocks
        </a>
        <a href="commandes.php" class="sidebar-link">
            <i class="fas fa-shopping-cart"></i> Commandes
        </a>
        <a href="livraisons.php" class="sidebar-link">
            <i class="fas fa-truck"></i> Livraisons
        </a>
        <a href="utilisateurs.php" class="sidebar-link">
            <i class="fas fa-users"></i> Utilisateurs
        </a>
        <a href="profil.php" class="sidebar-link">
            <i class="fas fa-user"></i> Mon profil
        </a>
    </nav>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Welcome Card avec lien boutique -->
    <div class="card-custom">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Bonjour, <?= htmlspecialchars($_SESSION['user_name']) ?> !</h4>
                <p class="text-muted mb-0">Bienvenue dans votre espace d'administration</p>
            </div>
            
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-title">Commandes</div>
                        <div class="stat-value"><?= $total_commandes ?></div>
                        <small class="text-muted">+<?= $commandes_aujourdhui ?> aujourd'hui</small>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-title">Chiffre d'affaires</div>
                        <div class="stat-value"><?= number_format($ca_total, 0) ?> FCFA</div>
                        <small class="text-muted">+<?= number_format($ca_aujourdhui, 0) ?> FCFA aujourd'hui</small>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-title">Clients</div>
                        <div class="stat-value"><?= $total_clients ?></div>
                        <small class="text-muted">inscrits</small>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-title">Produits</div>
                        <div class="stat-value"><?= $total_produits ?></div>
                        <small class="text-danger"><?= $produits_rupture ?> rupture</small>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- État des commandes -->
    <div class="card-custom">
        <div class="card-header">
            <i class="fas fa-chart-pie me-2"></i> État des commandes
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-4 col-md-2">
                    <div class="status-box">
                        <div class="status-number text-warning"><?= $commandes_attente ?></div>
                        <div class="status-label">En attente</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="status-box">
                        <div class="status-number text-info"><?= $commandes_livraison ?></div>
                        <div class="status-label">En livraison</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="status-box">
                        <div class="status-number text-success"><?= $commandes_livrees ?></div>
                        <div class="status-label">Livrées</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="status-box">
                        <div class="status-number text-danger"><?= $commandes_annulees ?></div>
                        <div class="status-label">Annulées</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="status-box">
                        <div class="status-number text-primary"><?= $total_livreurs ?></div>
                        <div class="status-label">Livreurs</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="status-box">
                        <div class="status-number text-secondary"><?= number_format($ca_total, 0) ?> FCFA</div>
                        <div class="status-label">CA Total</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Alertes Stock -->
    <?php if(count($produits_alertes) > 0): ?>
    <div class="card-custom">
        <div class="card-header bg-danger text-white">
            <i class="fas fa-exclamation-triangle me-2"></i> Stock critique
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr><th>Produit</th><th>Stock</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($produits_alertes as $p): ?>
                        <tr>
                            <td><small><?= htmlspecialchars(substr($p['nom'], 0, 30)) ?></small></td>
                            <td class="<?= $p['stock'] == 0 ? 'text-danger fw-bold' : 'text-warning' ?>"><?= $p['stock'] ?> restants</td>
                            <td><a href="produits.php" class="btn btn-sm btn-primary">Modifier</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Dernières commandes -->
    <div class="card-custom">
        <div class="card-header">
            <i class="fas fa-clock me-2"></i> Dernières commandes
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($dernieres_commandes as $c): ?>
                        <tr>
                            <td>#<?= $c['id'] ?></td>
                            <td><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                            <td><?= number_format($c['total'], 0) ?> FCFA</td>
                            <td><span class="badge-status badge-<?= $c['statut'] ?>">
                                <?php 
                                $statuts = [
                                    'en_attente' => 'Attente',
                                    'confirmee' => 'Confirmée',
                                    'en_livraison' => 'Livraison',
                                    'livree' => 'Livrée',
                                    'annulee' => 'Annulée'
                                ];
                                echo $statuts[$c['statut']] ?? $c['statut'];
                                ?>
                            </span>
                            </td>
                            <td><a href="commandes.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(count($dernieres_commandes) == 0): ?>
                        <tr><td colspan="6" class="text-center py-4">Aucune commande</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Menu burger
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    function openSidebar() {
        sidebar.classList.add('open');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }
    
    menuToggle.addEventListener('click', openSidebar);
    overlay.addEventListener('click', closeSidebar);
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });
    
    if (window.innerWidth < 992) {
        const sidebarLinks = document.querySelectorAll('.sidebar-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', closeSidebar);
        });
    }
</script>
</body>
</html>