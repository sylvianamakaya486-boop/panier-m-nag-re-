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

// Vérifier que la commande peut être annulée
$statuts_annulables = ['en_attente', 'confirmee'];
if (!in_array($commande['statut'], $statuts_annulables)) {
    $_SESSION['flash_message'] = "Cette commande ne peut plus être annulée (statut: " . $commande['statut'] . ")";
    $_SESSION['flash_type'] = "warning";
    header("Location: historique.php");
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Récupérer les produits de la commande pour remettre en stock
    $stmt = $pdo->prepare("SELECT produit_id, quantite FROM commande_items WHERE commande_id = ?");
    $stmt->execute([$commande_id]);
    $items = $stmt->fetchAll();
    
    // Remettre les quantités en stock
    $stmt_update = $pdo->prepare("UPDATE produits SET stock = stock + ? WHERE id = ?");
    foreach ($items as $item) {
        $stmt_update->execute([$item['quantite'], $item['produit_id']]);
    }
    
    // Mettre à jour le statut de la commande
    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'annulee', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$commande_id]);
    
    // Annuler la livraison si elle existe
    $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'terminee', notes_livreur = 'Commande annulée par le client' WHERE commande_id = ? AND statut IN ('assignee', 'en_cours')");
    $stmt->execute([$commande_id]);
    
    $pdo->commit();
    
    $_SESSION['flash_message'] = "Commande n°#$commande_id annulée avec succès. Les produits ont été remis en stock.";
    $_SESSION['flash_type'] = "success";
    
} catch(Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = "Erreur lors de l'annulation de la commande";
    $_SESSION['flash_type'] = "danger";
}

header("Location: historique.php");
exit();
?>