<?php
require_once '../config/db.php';

// Vérifier si admin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Vérifier que c'est une requête AJAX POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide']);
    exit();
}

// Récupérer les données
$commande_id = isset($_POST['commande_id']) ? (int)$_POST['commande_id'] : 0;
$nouveau_statut = isset($_POST['statut']) ? $_POST['statut'] : '';

// Statuts valides
$statuts_valides = ['en_attente', 'confirmee', 'en_livraison', 'livree', 'annulee'];

if ($commande_id <= 0 || empty($nouveau_statut) || !in_array($nouveau_statut, $statuts_valides)) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Récupérer l'ancien statut
    $stmt = $pdo->prepare("SELECT statut FROM commandes WHERE id = ?");
    $stmt->execute([$commande_id]);
    $ancien_statut = $stmt->fetchColumn();
    
    if (!$ancien_statut) {
        throw new Exception("Commande non trouvée");
    }
    
    // Mettre à jour le statut de la commande
    $stmt = $pdo->prepare("UPDATE commandes SET statut = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$nouveau_statut, $commande_id]);
    
    // Gestion spéciale selon le nouveau statut
    if ($nouveau_statut === 'annulee' && $ancien_statut !== 'annulee') {
        // Remettre les produits en stock
        $stmt = $pdo->prepare("
            SELECT produit_id, quantite 
            FROM commande_items 
            WHERE commande_id = ?
        ");
        $stmt->execute([$commande_id]);
        $items = $stmt->fetchAll();
        
        $stmt_update = $pdo->prepare("UPDATE produits SET stock = stock + ? WHERE id = ?");
        foreach ($items as $item) {
            $stmt_update->execute([$item['quantite'], $item['produit_id']]);
        }
        
        // Annuler la livraison si elle existe
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'terminee', notes_livreur = 'Commande annulée par l'administrateur' WHERE commande_id = ? AND statut IN ('assignee', 'en_cours')");
        $stmt->execute([$commande_id]);
        
    } elseif ($nouveau_statut === 'confirmee' && $ancien_statut === 'en_attente') {
        // Déduire les stocks
        $stmt = $pdo->prepare("
            SELECT produit_id, quantite 
            FROM commande_items 
            WHERE commande_id = ?
        ");
        $stmt->execute([$commande_id]);
        $items = $stmt->fetchAll();
        
        $stmt_update = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
        foreach ($items as $item) {
            $stmt_update->execute([$item['quantite'], $item['produit_id']]);
        }
        
    } elseif ($nouveau_statut === 'livree') {
        // Si livrée, mettre à jour la date de livraison
        $stmt = $pdo->prepare("UPDATE livraisons SET date_livraison = NOW(), statut = 'terminee' WHERE commande_id = ?");
        $stmt->execute([$commande_id]);
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Statut mis à jour avec succès']);
    
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>