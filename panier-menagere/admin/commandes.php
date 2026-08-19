<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Assigner livraison
if (isset($_POST['assign_livraison'])) {
    $commande_id = (int)$_POST['commande_id'];
    $employe_id = (int)$_POST['employe_id'];
    
    if ($commande_id <= 0 || $employe_id <= 0) {
        $error = "Veuillez sélectionner un livreur";
    } else {
        try {
            // Désactiver temporairement les vérifications de clés étrangères
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Supprimer l'ancienne livraison si elle existe
            $delete = $pdo->prepare("DELETE FROM livraisons WHERE commande_id = ?");
            $delete->execute([$commande_id]);
            
            // Insérer la nouvelle livraison
            $insert = $pdo->prepare("INSERT INTO livraisons (commande_id, employe_id, statut) VALUES (?, ?, 'assignee')");
            $insert->execute([$commande_id, $employe_id]);
            
            // Réactiver les vérifications
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            // Mettre à jour le statut de la commande
            $update = $pdo->prepare("UPDATE commandes SET statut = 'confirmee', updated_at = NOW() WHERE id = ?");
            $update->execute([$commande_id]);
            
            $success = "Commande #$commande_id confirmée et livraison assignée !";
            
        } catch(PDOException $e) {
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            $error = "Erreur : " . $e->getMessage();
        }
    }
}

// Changer le statut d'une commande
$statut_filter = isset($_GET['statut']) ? $_GET['statut'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Requête pour récupérer TOUTES les commandes
$sql = "SELECT c.*, u.nom, u.prenom, u.email, u.telephone 
        FROM commandes c 
        JOIN users u ON c.user_id = u.id 
        WHERE 1=1";

$params = [];

if (!empty($statut_filter)) { 
    $sql .= " AND c.statut = ?"; 
    $params[] = $statut_filter; 
}

if (!empty($search)) { 
    $sql .= " AND (c.id LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)"; 
    $params[] = "%$search%"; 
    $params[] = "%$search%"; 
    $params[] = "%$search%"; 
    $params[] = "%$search%"; 
}

$sql .= " ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$commandes = $stmt->fetchAll();

// DEBUG: Vérifier le nombre de commandes
// echo "<!-- Nombre de commandes: " . count($commandes) . " -->";

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total, 
        SUM(CASE WHEN statut='en_attente' THEN 1 ELSE 0 END) as en_attente, 
        SUM(CASE WHEN statut='confirmee' THEN 1 ELSE 0 END) as confirmee, 
        SUM(CASE WHEN statut='en_livraison' THEN 1 ELSE 0 END) as en_livraison, 
        SUM(CASE WHEN statut='livree' THEN 1 ELSE 0 END) as livree, 
        SUM(CASE WHEN statut='annulee' THEN 1 ELSE 0 END) as annulee 
    FROM commandes
")->fetch();

$livreurs = $pdo->query("SELECT id, nom, prenom FROM users WHERE role = 'employee' AND actif = 1")->fetchAll();

$statut_text = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'en_livraison' => 'En livraison',
    'livree' => 'Livrée',
    'annulee' => 'Annulée'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Gestion commandes - Admin</title>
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
        .table-custom { margin-bottom: 0; min-width: 650px; }
        .table-custom th { background-color: #f8f9fa; padding: 12px; font-size: 0.8rem; }
        .table-custom td { padding: 12px; vertical-align: middle; font-size: 0.85rem; }
        
        .badge-status { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .badge-en_attente { background-color: #ffc107; color: #000; }
        .badge-confirmee { background-color: #17a2b8; color: #fff; }
        .badge-en_livraison { background-color: #007bff; color: #fff; }
        .badge-livree { background-color: #28a745; color: #fff; }
        .badge-annulee { background-color: #dc3545; color: #fff; }
        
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
                <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user-edit me-2"></i>Mon profil</a></li>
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
        <a href="commandes.php" class="sidebar-link active"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="livraisons.php" class="sidebar-link"><i class="fas fa-truck"></i> Livraisons</a>
        <a href="utilisateurs.php" class="sidebar-link"><i class="fas fa-users"></i> Utilisateurs</a>
        <hr style="border-color: rgba(255,255,255,0.1); margin: 10px;">
        <a href="profil.php" class="sidebar-link"><i class="fas fa-user-circle"></i> Mon profil</a>
    </nav>
</div>

<div class="main-content">
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="card-custom">
        <div class="card-body"><h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Gestion des commandes</h5></div>
    </div>
    
    <!-- Filtres -->
    <div class="row g-2 mb-4">
        <div class="col-4 col-md-2"><a href="?statut=" class="stat-filter <?= empty($statut_filter)?'active':'' ?>"><div class="stat-number"><?= $stats['total'] ?></div><div class="stat-label">Toutes</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=en_attente" class="stat-filter <?= $statut_filter=='en_attente'?'active':'' ?>"><div class="stat-number text-warning"><?= $stats['en_attente'] ?></div><div class="stat-label">En attente</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=confirmee" class="stat-filter <?= $statut_filter=='confirmee'?'active':'' ?>"><div class="stat-number text-info"><?= $stats['confirmee'] ?></div><div class="stat-label">Confirmée</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=en_livraison" class="stat-filter <?= $statut_filter=='en_livraison'?'active':'' ?>"><div class="stat-number text-primary"><?= $stats['en_livraison'] ?></div><div class="stat-label">En livraison</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=livree" class="stat-filter <?= $statut_filter=='livree'?'active':'' ?>"><div class="stat-number text-success"><?= $stats['livree'] ?></div><div class="stat-label">Livrée</div></a></div>
        <div class="col-4 col-md-2"><a href="?statut=annulee" class="stat-filter <?= $statut_filter=='annulee'?'active':'' ?>"><div class="stat-number text-danger"><?= $stats['annulee'] ?></div><div class="stat-label">Annulée</div></a></div>
    </div>
    
    <!-- Recherche -->
    <div class="card-custom">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <?php if(!empty($statut_filter)): ?>
                    <input type="hidden" name="statut" value="<?= htmlspecialchars($statut_filter) ?>">
                <?php endif; ?>
                <div class="col-9 col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher par ID, nom, prénom..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-3 col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Liste des commandes -->
    <div class="card-custom">
        <div class="card-body p-0">
            <?php $modals = ''; ?>
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($commandes) > 0): ?>
                            <?php foreach($commandes as $index => $c): ?>
                            <tr>
                                <td><strong>#<?= $c['id'] ?></strong></td>
                                <td><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                                <td><?= number_format($c['total'], 0) ?> FCFA</td>
                                <td>
                                    <span class="badge-status badge-<?= $c['statut'] ?>">
                                        <?= $statut_text[$c['statut']] ?? $c['statut'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailModal<?= $c['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#statutModal<?= $c['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if($c['statut'] == 'en_attente'): ?>
                                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#assignModal<?= $c['id'] ?>">
                                                <i class="fas fa-truck"></i> Confirmer
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            
                            <?php ob_start(); ?>
                            <!-- Modal Détail -->
                            <div class="modal fade modal-custom" id="detailModal<?= $c['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Détail commande #<?= $c['id'] ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <?php 
                                            $items = $pdo->prepare("SELECT ci.*, p.nom FROM commande_items ci JOIN produits p ON ci.produit_id = p.id WHERE ci.commande_id = ?"); 
                                            $items->execute([$c['id']]); 
                                            $items = $items->fetchAll(); 
                                            $adresse = $pdo->prepare("SELECT * FROM adresses WHERE id = ?"); 
                                            $adresse->execute([$c['adresse_id']]); 
                                            $adresse = $adresse->fetch(); 
                                            ?>
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <div class="bg-light p-3 rounded">
                                                        <strong>Client</strong><br>
                                                        <?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?><br>
                                                        <?= htmlspecialchars($c['email']) ?><br>
                                                        <?= htmlspecialchars($c['telephone'] ?? '-') ?>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="bg-light p-3 rounded">
                                                        <strong>Adresse de livraison</strong><br>
                                                        <?= nl2br(htmlspecialchars($adresse['adresse_ligne1'] ?? 'Non renseignée')) ?><br>
                                                        <?= htmlspecialchars($adresse['ville'] ?? '') ?>
                                                        <?php if($adresse['quartier']): ?>
                                                            <br><?= htmlspecialchars($adresse['quartier']) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <h6>Produits commandés :</h6>
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr><th>Produit</th><th class="text-center">Qté</th><th class="text-center">Prix</th><th class="text-center">Total</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($items as $item): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($item['nom']) ?></td>
                                                        <td class="text-center">x<?= $item['quantite'] ?></td>
                                                        <td class="text-center"><?= number_format($item['prix_unitaire'],0) ?> FCFA</td>
                                                        <td class="text-center"><?= number_format($item['prix_unitaire']*$item['quantite'],0) ?> FCFA</td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                                <tfoot>
                                                    <tr class="table-light">
                                                        <th colspan="3" class="text-end">Total</th>
                                                        <th class="text-center"><?= number_format($c['total'],0) ?> FCFA</th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                            <?php if($c['notes']): ?>
                                                <div class="alert alert-info mt-2">
                                                    <strong>Instructions :</strong><br><?= nl2br(htmlspecialchars($c['notes'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php $modals .= ob_get_clean(); ?>
                            
                            <?php ob_start(); ?>
                            <!-- Modal Statut -->
                            <div class="modal fade modal-custom" id="statutModal<?= $c['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Changer le statut - Commande #<?= $c['id'] ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="change_statut" value="1">
                                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Statut actuel</label>
                                                    <div class="mb-2">
                                                        <span class="badge-status badge-<?= $c['statut'] ?>">
                                                            <?= $statut_text[$c['statut']] ?? $c['statut'] ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Nouveau statut</label>
                                                    <select name="statut" class="form-control" required>
                                                        <option value="en_attente" <?= $c['statut']=='en_attente'?'selected':'' ?>>En attente</option>
                                                        <option value="confirmee" <?= $c['statut']=='confirmee'?'selected':'' ?>>Confirmée</option>
                                                        <option value="en_livraison" <?= $c['statut']=='en_livraison'?'selected':'' ?>>En livraison</option>
                                                        <option value="livree" <?= $c['statut']=='livree'?'selected':'' ?>>Livrée</option>
                                                        <option value="annulee" <?= $c['statut']=='annulee'?'selected':'' ?>>Annulée</option>
                                                    </select>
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
                            <?php $modals .= ob_get_clean(); ?>
                            
                            <?php if($c['statut'] == 'en_attente'): ?>
                            <?php ob_start(); ?>
                            <!-- Modal Assigner livraison -->
                            <div class="modal fade modal-custom" id="assignModal<?= $c['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Confirmer la commande #<?= $c['id'] ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="assign_livraison" value="1">
                                            <input type="hidden" name="commande_id" value="<?= $c['id'] ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Choisir un livreur</label>
                                                    <select name="employe_id" class="form-control" required>
                                                        <option value="">-- Sélectionner un livreur --</option>
                                                        <?php foreach($livreurs as $l): ?>
                                                            <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['prenom'] . ' ' . $l['nom']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle me-2"></i>
                                                    La commande sera marquée "Confirmée" et le livreur sera notifié.
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                <button type="submit" class="btn btn-success">Confirmer la commande</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php $modals .= ob_get_clean(); ?>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                    <p>Aucune commande trouvée</p>
                                    <a href="commandes.php" class="btn btn-primary btn-sm">Voir toutes les commandes</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Affichage du nombre de commandes -->
    <div class="text-muted text-center mt-2 small">
        Total : <?= count($commandes) ?> commande(s)
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php echo $modals; ?>
<script>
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
        if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar(); 
    });
    
    if (window.innerWidth < 992) {
        document.querySelectorAll('.sidebar-link').forEach(link => link.addEventListener('click', closeSidebar));
    }
</script>
</body>
</html>