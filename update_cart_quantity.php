<?php
session_start();
include 'connexion_pdo.php';

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: panier.php');
    exit();
}

// Récupérer les données du formulaire
$cart_item_id = isset($_POST['cart_item_id']) ? intval($_POST['cart_item_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

// Valider la quantité
if ($quantity < 1) {
    $quantity = 1;
}

// Déterminer l'identifiant utilisateur
if (isset($_SESSION['user_id'])) {
    $identifier = $_SESSION['user_id'];
} else {
    $identifier = $_SESSION['guest_id'] ?? null;
}

if ($identifier && $cart_item_id > 0) {
    try {
        // Commence une transaction
        $pdo->beginTransaction();
        
        // Vérifier que l'article appartient bien à l'utilisateur et récupérer les infos actuelles
        $check_stmt = $pdo->prepare('SELECT p.id, p.product_id, p.quantity as old_quantity, pr.stock 
                                     FROM panier p 
                                     JOIN products pr ON p.product_id = pr.id_products 
                                     WHERE p.id = ? AND p.user_id = ?');
        $check_stmt->execute([$cart_item_id, $identifier]);
        $cartItem = $check_stmt->fetch();
        
        if ($cartItem) {
            // Calculer la différence de quantité
            $diff = $quantity - $cartItem['old_quantity'];
            
            // Si on augmente la quantité, vérifier le stock disponible
            if ($diff > 0) {
                if ($cartItem['stock'] < $diff) {
                    $pdo->rollBack();
                    $_SESSION['cart_error'] = 'Stock insuffisant. Seulement ' . ($cartItem['stock'] + $cartItem['old_quantity']) . ' unité(s) disponible(s) au total.';
                    header('Location: panier.php');
                    exit();
                }
            }
            
            // Mettre à jour le stock dans la table products
            // Si diff > 0 : on diminue le stock (ajout au panier)
            // Si diff < 0 : on augmente le stock (retrait du panier)
            $updateStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id_products = ?');
            $updateStock->execute([$diff, $cartItem['product_id']]);
            
            // Mettre à jour la quantité dans le panier
            $update_stmt = $pdo->prepare('UPDATE panier SET quantity = ? WHERE id = ? AND user_id = ?');
            $update_stmt->execute([$quantity, $cart_item_id, $identifier]);
            
            // Valider la transaction
            $pdo->commit();
            $_SESSION['cart_message'] = 'Quantité mise à jour avec succès.';
        } else {
            $pdo->rollBack();
            $_SESSION['cart_message'] = 'Article non trouvé dans votre panier.';
        }
    } catch (PDOException $e) {
        // En cas d'erreur, annuler la transaction
        $pdo->rollBack();
        $_SESSION['cart_message'] = 'Erreur lors de la mise à jour : ' . $e->getMessage();
    }
} else {
    $_SESSION['cart_message'] = 'Données invalides.';
}

// Rediriger vers le panier
header('Location: panier.php');
exit();
?> 