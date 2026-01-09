<?php
session_start();
include 'connexion_pdo.php';

// Fonction pour générer un identifiant unique pour les sessions temporaires
function generateGuestId() {
    return 'guest_' . uniqid() . '_' . time();
}

// Récupère les données du formulaire
if (!isset($_POST['product_id']) || !isset($_POST['quantity'])) {
    die("Données manquantes.");
}

$prod_id = (int)$_POST['product_id'];
$qty = (int)$_POST['quantity'];

// Vérification de la validité des données
if ($prod_id <= 0 || $qty <= 0) {
    die("Données invalides.");
}

// Détermine l'identifiant utilisateur
if (isset($_SESSION['user_id'])) {
    // Utilisateur connecté
    $identifier = $_SESSION['user_id'];
    $is_guest = false;
} else {
    // Utilisateur invité - créer ou utiliser session temporaire
    if (!isset($_SESSION['guest_id'])) {
        $_SESSION['guest_id'] = generateGuestId();
    }
    $identifier = $_SESSION['guest_id'];
    $is_guest = true;
}

try {
    // Commence une transaction pour assurer l'intégrité des données
    $pdo->beginTransaction();
    
    // Vérifie si le produit existe et récupère le stock disponible
    $stmt = $pdo->prepare('SELECT id_products, stock FROM products WHERE id_products = ?');
    $stmt->execute([$prod_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $pdo->rollBack();
        die("Produit non trouvé.");
    }
    
    // Vérifie si le stock est suffisant
    if ($product['stock'] < $qty) {
        $pdo->rollBack();
        $_SESSION['cart_error'] = "Stock insuffisant. Seulement " . $product['stock'] . " unité(s) disponible(s).";
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();
    }

    // Vérifie si le produit est déjà dans le panier
    $stmt = $pdo->prepare('SELECT quantity FROM panier WHERE product_id = ? AND user_id = ?');
    $stmt->execute([$prod_id, $identifier]);
    $row = $stmt->fetch();

    if ($row) {
        // Vérifie que la quantité totale ne dépasse pas le stock
        $totalQty = $row['quantity'] + $qty;
        if ($totalQty > $product['stock']) {
            $pdo->rollBack();
            $_SESSION['cart_error'] = "Stock insuffisant. Vous avez déjà " . $row['quantity'] . " unité(s) dans votre panier.";
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        // Mise à jour de la quantité existante
        $upd = $pdo->prepare('UPDATE panier SET quantity = ? WHERE product_id = ? AND user_id = ?');
        $upd->execute([$totalQty, $prod_id, $identifier]);
        $message = "Quantité mise à jour dans votre panier !";
    } else {
        // Insertion d'un nouveau produit
        $ins = $pdo->prepare('INSERT INTO panier (product_id, quantity, user_id) VALUES (?, ?, ?)');
        $ins->execute([$prod_id, $qty, $identifier]);
        $message = "Produit ajouté à votre panier !";
    }
    
    // Décrémente le stock dans la base de données
    $updateStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id_products = ?');
    $updateStock->execute([$qty, $prod_id]);
    
    // Valide la transaction
    $pdo->commit();

    // Redirection avec message de succès
    $_SESSION['cart_message'] = $message;
    header('Location: panier.php');
    exit();

} catch (PDOException $e) {
    // En cas d'erreur, annule la transaction
    $pdo->rollBack();
    die("Erreur lors de l'ajout au panier : " . $e->getMessage());
}
?>
