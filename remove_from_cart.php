<?php
session_start();
include 'connexion_pdo.php';

// Vérifier si l'ID du produit est fourni
if (!isset($_POST['cart_item_id'])) {
    $_SESSION['cart_message'] = "Erreur : article non spécifié.";
    header('Location: panier.php');
    exit;
}

// Déterminer l'identifiant utilisateur (connecté ou invité)
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $user_id = $_SESSION['guest_id'] ?? null;
}

if (!$user_id) {
    $_SESSION['cart_message'] = "Erreur : utilisateur non identifié.";
    header('Location: panier.php');
    exit;
}

try {
    // Commence une transaction
    $pdo->beginTransaction();
    
    // Récupère les informations de l'article dans le panier avant de le supprimer
    $stmt = $pdo->prepare('SELECT product_id, quantity FROM panier WHERE id = ? AND user_id = ?');
    $stmt->execute([$_POST['cart_item_id'], $user_id]);
    $cartItem = $stmt->fetch();
    
    if (!$cartItem) {
        $pdo->rollBack();
        $_SESSION['cart_message'] = "Erreur : article non trouvé dans le panier.";
        header('Location: panier.php');
        exit;
    }
    
    // Restaure le stock dans la table products
    $updateStock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id_products = ?');
    $updateStock->execute([$cartItem['quantity'], $cartItem['product_id']]);
    
    // Supprimer l'article du panier
    $stmt = $pdo->prepare('DELETE FROM panier WHERE id = ? AND user_id = ?');
    $stmt->execute([$_POST['cart_item_id'], $user_id]);
    
    if ($stmt->rowCount() > 0) {
        // Valide la transaction
        $pdo->commit();
        $_SESSION['cart_message'] = "Article supprimé du panier avec succès.";
    } else {
        $pdo->rollBack();
        $_SESSION['cart_message'] = "Erreur : impossible de supprimer l'article.";
    }
} catch (PDOException $e) {
    // En cas d'erreur, annule la transaction
    $pdo->rollBack();
    $_SESSION['cart_message'] = "Erreur lors de la suppression : " . $e->getMessage();
}

// Rediriger vers le panier
header('Location: panier.php');
exit;
?> 