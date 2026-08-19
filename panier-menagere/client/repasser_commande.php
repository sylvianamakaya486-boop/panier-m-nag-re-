<?php
require_once '../config/db.php';

// Vérifier si client connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit();
}

$commande_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($commande_id <= 0) {
    $_SESSION['flash_message'] = "Commande invalide";
    $_SESSION['flash_type'] = "danger";
    header("Location: historique.php");
    exit();
}

// Vérifier que la commande appartient au client
$stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = ? AND user_id = ?");
$stmt->execute([$commande_id, $_SESSION['user_id']]);
$commande = $stmt->fetch();

if (!$commande) {
    $_SESSION['flash_message'] = "Commande non trouvée";
    $_SESSION['flash_type'] = "danger";
    header("Location: historique.php");
    exit();
}

// Vérifier que la commande est livrée (seules les commandes livrées peuvent être repassées)
if ($commande['statut'] !== 'livree') {
    $_SESSION['flash_message'] = "Seules les commandes livrées peuvent être repassées";
    $_SESSION['flash_type'] = "warning";
    header("Location: historique.php");
    exit();
}

// Récupérer les produits de la commande
$stmt = $pdo->prepare("
    SELECT ci.*, p.nom, p.prix as prix_actuel, p.stock, p.actif
    FROM commande_items ci
    JOIN produits p ON ci.produit_id = p.id
    WHERE ci.commande_id = ?
");
$stmt->execute([$commande_id]);
$anciens_produits = $stmt->fetchAll();

// Initialiser le panier s'il n'existe pas
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$produits_ajoutes = 0;
$produits_indisponibles = [];

foreach ($anciens_produits as $produit) {
    // Vérifier si le produit existe toujours et est actif
    if ($produit['actif'] != 1) {
        $produits_indisponibles[] = [
            'nom' => $produit['nom'],
            'demande' => $produit['quantite'],
            'disponible' => 0,
            'raison' => 'Produit désactivé'
        ];
        continue;
    }
    
    // Vérifier la quantité disponible
    $quantite_demandee = $produit['quantite'];
    $quantite_disponible = $produit['stock'];
    
    if ($quantite_disponible >= $quantite_demandee) {
        // Ajouter au panier avec le prix actuel
        if (isset($_SESSION['panier'][$produit['produit_id']])) {
            $_SESSION['panier'][$produit['produit_id']]['quantite'] += $quantite_demandee;
        } else {
            $_SESSION['panier'][$produit['produit_id']] = [
                'nom' => $produit['nom'],
                'prix' => $produit['prix_actuel'],
                'quantite' => $quantite_demandee
            ];
        }
        $produits_ajoutes++;
    } elseif ($quantite_disponible > 0) {
        // Ajouter la quantité disponible seulement
        if (isset($_SESSION['panier'][$produit['produit_id']])) {
            $_SESSION['panier'][$produit['produit_id']]['quantite'] += $quantite_disponible;
        } else {
            $_SESSION['panier'][$produit['produit_id']] = [
                'nom' => $produit['nom'],
                'prix' => $produit['prix_actuel'],
                'quantite' => $quantite_disponible
            ];
        }
        $produits_indisponibles[] = [
            'nom' => $produit['nom'],
            'demande' => $quantite_demandee,
            'disponible' => $quantite_disponible,
            'raison' => 'Stock insuffisant'
        ];
    } else {
        $produits_indisponibles[] = [
            'nom' => $produit['nom'],
            'demande' => $quantite_demandee,
            'disponible' => 0,
            'raison' => 'Rupture de stock'
        ];
    }
}

// Message de confirmation
if ($produits_ajoutes > 0) {
    $_SESSION['flash_message'] = "Commande n°#$commande_id reproduite ! $produits_ajoutes produit(s) ajouté(s) au panier.";
    $_SESSION['flash_type'] = "success";
    
    if (!empty($produits_indisponibles)) {
        $message_indispo = "Attention :\n";
        foreach ($produits_indisponibles as $indispo) {
            if ($indispo['disponible'] > 0) {
                $message_indispo .= "- {$indispo['nom']} : {$indispo['disponible']}/{$indispo['demande']} disponible(s) ({$indispo['raison']})\n";
            } else {
                $message_indispo .= "- {$indispo['nom']} : indisponible ({$indispo['raison']})\n";
            }
        }
        $_SESSION['flash_message'] .= " " . $message_indispo;
    }
} else {
    $_SESSION['flash_message'] = "Impossible de reproduire la commande. Aucun produit n'est disponible.";
    $_SESSION['flash_type'] = "danger";
}

// Rediriger vers le panier
header("Location: panier.php");
exit();
?>