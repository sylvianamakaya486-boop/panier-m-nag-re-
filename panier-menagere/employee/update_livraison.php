<?php
require_once '../config/db.php';

// Vérifier si employé connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

$livraison_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($livraison_id <= 0 || !in_array($action, ['start', 'complete'])) {
    $_SESSION['flash_message'] = "Action invalide";
    $_SESSION['flash_type'] = "danger";
    header("Location: dashboard.php");
    exit();
}

// Vérifier que la livraison appartient au livreur
$stmt = $pdo->prepare("SELECT l.*, c.id as commande_id FROM livraisons l JOIN commandes c ON l.commande_id = c.id WHERE l.id = ? AND l.employe_id = ?");
$stmt->execute([$livraison_id, $_SESSION['user_id']]);
$livraison = $stmt->fetch();

if (!$livraison) {
    $_SESSION['flash_message'] = "Livraison non trouvée";
    $_SESSION['flash_type'] = "danger";
    header("Location: dashboard.php");
    exit();
}

try {
    $pdo->beginTransaction();
    
    if ($action == 'start') {
        // Démarrer la livraison
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'en_cours', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$livraison_id]);
        
        // Mettre à jour le statut de la commande
        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_livraison', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$livraison['commande_id']]);
        
        $_SESSION['flash_message'] = "Livraison démarrée !";
        $_SESSION['flash_type'] = "success";
        
    } elseif ($action == 'complete') {
        // Terminer la livraison
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'terminee', date_livraison = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$livraison_id]);
        
        // Mettre à jour le statut de la commande
        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$livraison['commande_id']]);
        
        $_SESSION['flash_message'] = "Livraison terminée avec succès !";
        $_SESSION['flash_type'] = "success";
    }
    
    $pdo->commit();
    
} catch(Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = "Erreur lors de la mise à jour";
    $_SESSION['flash_type'] = "danger";
}

header("Location: dashboard.php");
exit();
?>