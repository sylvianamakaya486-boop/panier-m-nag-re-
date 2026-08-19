<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Ajouter un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $adresse = trim($_POST['adresse']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    
    if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs obligatoires";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Cet email existe déjà";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, telephone, adresse, password, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $hashed, $role])) {
                $success = "Utilisateur ajouté avec succès";
            } else {
                $error = "Erreur lors de l'ajout";
            }
        }
    }
}

// Modifier un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $id = (int)$_POST['id'];
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $adresse = trim($_POST['adresse']);
    $role = $_POST['role'];
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    $stmt = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ?, role = ?, actif = ? WHERE id = ?");
    if ($stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $role, $actif, $id])) {
        $success = "Utilisateur modifié";
    } else {
        $error = "Erreur lors de la modification";
    }
}

// Changer mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $id = (int)$_POST['id'];
    $new_password = $_POST['new_password'];
    
    if (strlen($new_password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed, $id])) {
            $success = "Mot de passe réinitialisé";
        } else {
            $error = "Erreur";
        }
    }
}

// Supprimer un utilisateur
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    if ($id == $_SESSION['user_id']) {
        $error = "Vous ne pouvez pas supprimer votre propre compte";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Utilisateur supprimé";
    }
}

// Filtres
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($role_filter)) {
    $sql .= " AND role = ?";
    $params[] = $role_filter;
}

if (!empty($search)) {
    $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Statistiques
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN role = 'client' THEN 1 ELSE 0 END) as clients,
        SUM(CASE WHEN role = 'employee' THEN 1 ELSE 0 END) as employees,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins
    FROM users
")->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Gestion utilisateurs - Admin</title>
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
        
        .badge-role { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .badge-client { background-color: #17a2b8; color: #fff; }
        .badge-employee { background-color: #28a745; color: #fff; }
        .badge-admin { background-color: #dc3545; color: #fff; }
        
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
        <a href="livraisons.php" class="sidebar-link"><i class="fas fa-truck"></i> Livraisons</a>
        <a href="utilisateurs.php" class="sidebar-link active"><i class="fas fa-users"></i> Utilisateurs</a>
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
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><h5 class="mb-0"><i class="fas fa-users me-2"></i>Gestion des utilisateurs</h5></div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fas fa-plus me-2"></i>Ajouter</button>
        </div>
    </div>
    
    <!-- Filtres -->
    <div class="row g-2 mb-4">
        <div class="col-4 col-md-3"><a href="?role=" class="stat-filter <?= empty($role_filter)?'active':'' ?>"><div class="stat-number"><?= $stats['total'] ?></div><div class="stat-label">Total</div></a></div>
        <div class="col-4 col-md-3"><a href="?role=client" class="stat-filter <?= $role_filter=='client'?'active':'' ?>"><div class="stat-number text-info"><?= $stats['clients'] ?></div><div class="stat-label">Clients</div></a></div>
        <div class="col-4 col-md-3"><a href="?role=employee" class="stat-filter <?= $role_filter=='employee'?'active':'' ?>"><div class="stat-number text-success"><?= $stats['employees'] ?></div><div class="stat-label">Livreurs</div></a></div>
        <div class="col-4 col-md-3"><a href="?role=admin" class="stat-filter <?= $role_filter=='admin'?'active':'' ?>"><div class="stat-number text-danger"><?= $stats['admins'] ?></div><div class="stat-label">Admins</div></a></div>
    </div>
    
    <!-- Recherche -->
    <div class="card-custom"><div class="card-body"><form method="GET" class="row g-2"><?php if(!empty($role_filter)): ?><input type="hidden" name="role" value="<?= htmlspecialchars($role_filter) ?>"><?php endif; ?><div class="col-9 col-md-10"><input type="text" name="search" class="form-control" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>"></div><div class="col-3 col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button></div></form></div></div>
    
    <!-- Liste -->
    <div class="card-custom"><div class="card-body p-0"><div class="table-responsive"><table class="table table-custom mb-0"><thead><tr><th>ID</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Rôle</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
    <?php foreach($users as $u): ?>
    <tr>
        <td>#<?= $u['id'] ?></td>
        <td><strong><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></strong><br><small class="text-muted">Inscrit le <?= date('d/m/Y', strtotime($u['created_at'])) ?></small></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td><?= htmlspecialchars($u['telephone'] ?? '-') ?></td>
        <td><span class="badge-role badge-<?= $u['role'] ?>"><?= $u['role'] == 'client' ? 'Client' : ($u['role'] == 'employee' ? 'Livreur' : 'Admin') ?></span></td>
        <td><?= $u['actif'] ? '<span class="badge bg-success">Actif</span>' : '<span class="badge bg-danger">Inactif</span>' ?></td>
        <td>
            <div class="d-flex gap-1 flex-wrap">
                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $u['id'] ?>"><i class="fas fa-edit"></i></button>
                <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#passwordModal<?= $u['id'] ?>"><i class="fas fa-key"></i></button>
                <?php if($u['id'] != $_SESSION['user_id']): ?>
                <a href="?delete_id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer cet utilisateur ?')"><i class="fas fa-trash"></i></a>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    
    <!-- Modal Modification -->
    <div class="modal fade modal-custom" id="editModal<?= $u['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Modifier <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form method="POST"><input type="hidden" name="edit_user" value="1"><input type="hidden" name="id" value="<?= $u['id'] ?>">
        <div class="modal-body">
            <div class="row"><div class="col-6"><label>Nom</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($u['nom']) ?>" required></div><div class="col-6"><label>Prénom</label><input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($u['prenom']) ?>" required></div></div>
            <div class="mt-2"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>" required></div>
            <div class="mt-2"><label>Téléphone</label><input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($u['telephone'] ?? '') ?>"></div>
            <div class="mt-2"><label>Adresse</label><textarea name="adresse" class="form-control" rows="2"><?= htmlspecialchars($u['adresse'] ?? '') ?></textarea></div>
            <div class="row mt-2"><div class="col-6"><label>Rôle</label><select name="role" class="form-control"><option value="client" <?= $u['role']=='client'?'selected':'' ?>>Client</option><option value="employee" <?= $u['role']=='employee'?'selected':'' ?>>Livreur</option><option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Administrateur</option></select></div><div class="col-6"><div class="form-check mt-4"><input type="checkbox" name="actif" class="form-check-input" id="actif_<?= $u['id'] ?>" <?= $u['actif']?'checked':'' ?>><label class="form-check-label">Compte actif</label></div></div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div></form>
    </div></div></div>
    
    <!-- Modal Réinitialisation mot de passe -->
    <div class="modal fade modal-custom" id="passwordModal<?= $u['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Réinitialiser mot de passe - <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form method="POST"><input type="hidden" name="reset_password" value="1"><input type="hidden" name="id" value="<?= $u['id'] ?>">
        <div class="modal-body"><label>Nouveau mot de passe</label><input type="text" name="new_password" class="form-control" required minlength="6"><small class="text-muted">Minimum 6 caractères</small></div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-warning">Réinitialiser</button></div></form>
    </div></div></div>
    <?php endforeach; ?>
    <?php if(count($users)==0): ?><tr><td colspan="7" class="text-center py-4">Aucun utilisateur</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>

<!-- Modal Ajout -->
<div class="modal fade modal-custom" id="addModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Ajouter un utilisateur</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="add_user" value="1">
    <div class="modal-body">
        <div class="row"><div class="col-6"><label>Nom *</label><input type="text" name="nom" class="form-control" required></div><div class="col-6"><label>Prénom *</label><input type="text" name="prenom" class="form-control" required></div></div>
        <div class="mt-2"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="mt-2"><label>Téléphone</label><input type="text" name="telephone" class="form-control"></div>
        <div class="mt-2"><label>Adresse</label><textarea name="adresse" class="form-control" rows="2"></textarea></div>
        <div class="row mt-2"><div class="col-6"><label>Rôle</label><select name="role" class="form-control"><option value="client">Client</option><option value="employee">Livreur</option><option value="admin">Administrateur</option></select></div><div class="col-6"><label>Mot de passe *</label><input type="text" name="password" class="form-control" required minlength="6"></div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Ajouter</button></div></form>
</div></div></div>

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